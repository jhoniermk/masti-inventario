/**
 * MASTI – Plugin de Campos de Plantilla
 * Integración con ONLYOFFICE Plugin API v9.x
 */
(function () {
    'use strict';

    // Guard: plugins.js debe haber creado window.Asc.plugin antes de este script.
    // Si no lo hizo (404 u otro fallo silencioso), lo creamos aquí para evitar crash.
    console.log('[MASTI] plugin.js cargado – window.Asc:', typeof window.Asc);
    if (!window.Asc)        window.Asc        = {};
    if (!window.Asc.plugin) window.Asc.plugin = {};

    // ── Estado interno ────────────────────────────────────────────────
    var state = {
        templateId   : null,
        baseUrl      : '/masti-inventario/',
        fields       : [],          // campos configurados en DB
        pendingText  : '',          // texto seleccionado pendiente de configurar
        pendingId    : null,        // InternalId del CC recién creado
        mode         : 'list',      // 'list' | 'form' | 'loading'
        editingField : null         // campo que se está editando (null = nuevo)
    };

    // Colores predefinidos
    var COLORS = [
        { hex: '#16A34A', name: 'Verde',    desc: 'Identificación (placas, seriales)' },
        { hex: '#059669', name: 'Verde',   desc: 'Datos de equipos (marca, modelo)' },
        { hex: '#D97706', name: 'Amarillo',desc: 'Fechas y datos administrativos' },
        { hex: '#EC4899', name: 'Rosa',    desc: 'Diagnósticos y procedimientos' },
        { hex: '#7C3AED', name: 'Morado',  desc: 'Responsables y cargos' }
    ];

    // ── Inicialización del plugin ────────────────────────────────────
    window.Asc.plugin.init = function () {
        // Intentar leer templateId desde localStorage (mismo origen: localhost:80)
        // y desde cookies (compartidas entre puertos en localhost)
        state.templateId = localStorage.getItem('masti_template_id') || getCookie('masti_template_id');
        state.baseUrl    = localStorage.getItem('masti_base_url')    || getCookie('masti_base_url') || '/masti-inventario/';

        // Si aún no tenemos templateId, extraerlo del key del documento (masti_tpl_{id}_...)
        if (!state.templateId) {
            var docKey = window.Asc.plugin.info ? (window.Asc.plugin.info.documentKey || '') : '';
            var km = docKey.match(/^masti_tpl_(\d+)_/);
            if (km) state.templateId = km[1];
        }

        // Cargar campos existentes
        loadFields();
        renderUI();

        // Canal cookie: la página externa puede poner masti_trigger_convert=1
        // para disparar la conversión del texto seleccionado actualmente.
        // También acepta masti_auto_submit=1 para rellenar y enviar el formulario
        // sin necesidad de interacción directa (el iframe del plugin bloquea los eventos de teclado del exterior).
        setInterval(function () {
            if (getCookie('masti_trigger_convert') === '1') {
                document.cookie = 'masti_trigger_convert=0; path=/; SameSite=Lax';
                mastiPlugin.onConvertClick();
            }
            if (getCookie('masti_auto_submit') === '1') {
                document.cookie = 'masti_auto_submit=0; path=/; SameSite=Lax';
                var rawLabel = getCookie('masti_field_label') || '';
                var rawType  = getCookie('masti_field_type')  || 'text';
                var rawColor = getCookie('masti_field_color') || '#16A34A';
                if (rawLabel && document.getElementById('f-label')) {
                    document.getElementById('f-label').value = rawLabel;
                    mastiPlugin.autoKey();
                    var typeEl  = document.getElementById('f-type');
                    var colorEl = document.getElementById('f-color');
                    if (typeEl)  typeEl.value  = rawType;
                    if (colorEl) colorEl.value = rawColor;
                    mastiPlugin.submitForm();
                }
            }
        }, 300);
    };

    // ── Eventos del editor ───────────────────────────────────────────

    // Cursor dentro de un content control
    window.Asc.plugin.attachEvent('onContentControl', function (obj) {
        if (!obj || !obj.Tag) return;
        highlightFieldInList(obj.Tag);
    });

    // ── API MASTI ────────────────────────────────────────────────────

    function loadFields() {
        if (!state.templateId) return;
        fetch(state.baseUrl + 'api/plantillas/obtener_campos.php?template_id=' + encodeURIComponent(state.templateId))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.ok) {
                    state.fields = data.fields;
                    renderFieldList();
                    notifyParent('fields_loaded', { count: data.fields.length });
                }
            })
            .catch(function () {});
    }

    function saveField(payload) {
        payload.template_id = state.templateId;
        fetch(state.baseUrl + 'api/plantillas/guardar_campo.php', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify(payload)
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.ok) {
                loadFields();
                showList();
                showMsg('Campo "' + payload.label + '" guardado correctamente.', 'ok');
                notifyParent('field_saved', payload);
            } else {
                showMsg('Error: ' + (data.error || 'No se pudo guardar.'), 'error');
            }
        })
        .catch(function () {
            showMsg('Error de conexión con MASTI.', 'error');
        });
    }

    function deleteField(fieldId, fieldKey) {
        if (!confirm('¿Eliminar el campo "' + fieldKey + '"? Esta acción no se puede deshacer.')) return;
        fetch(state.baseUrl + 'api/plantillas/eliminar_campo.php', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify({ field_id: fieldId })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.ok) {
                loadFields();
                showMsg('Campo eliminado.', 'ok');
                notifyParent('field_deleted', { field_id: fieldId });
            } else {
                showMsg('Error: ' + (data.error || 'No se pudo eliminar.'), 'error');
            }
        })
        .catch(function () {});
    }

    // ── Inserción de Content Control ─────────────────────────────────

    function insertContentControl(fieldKey, label, onDone) {
        // Añade un content control inline alrededor de la selección actual
        window.Asc.plugin.executeMethod('AddContentControl', [1], function (obj) {
            if (!obj) {
                showMsg('No se pudo insertar el control. Asegúrate de que hay texto seleccionado.', 'error');
                return;
            }
            var internalId = (obj.InternalId !== undefined) ? obj.InternalId : (obj.Id || '');
            state.pendingId = internalId;

            // Asignar tag (field_key) y título visible
            window.Asc.plugin.executeMethod('SetContentControlProperties', [{
                InternalId : String(internalId),
                Tag        : fieldKey,
                Title      : label
            }], function () {
                if (typeof onDone === 'function') onDone(internalId);
            });
        });
    }

    // ── Notificación al padre ─────────────────────────────────────────

    function notifyParent(type, data) {
        try {
            window.parent.parent.postMessage({ source: 'masti_plugin', type: type, data: data }, '*');
        } catch (e) {}
    }

    // ── Render UI ─────────────────────────────────────────────────────

    function renderUI() {
        var el = document.getElementById('plugin-root');
        if (!el) return;
        el.innerHTML = buildHTML();
        attachHandlers();
    }

    function buildHTML() {
        var noTemplate = !state.templateId;
        return noTemplate
            ? '<div class="no-tmpl"><span class="ico">⚠</span><p>Abre este editor desde <strong>MASTI → Plantillas</strong> para vincular una plantilla.</p></div>'
            : buildListView();
    }

    function buildListView() {
        var html = '<div id="view-list">';

        // Botón principal
        html += '<button id="btn-convert" class="btn-masti btn-masti-primary" onclick="mastiPlugin.onConvertClick()">' +
                '<span class="ico">✦</span> Convertir en campo</button>';

        // Lista de campos
        html += '<div class="section-title">Campos configurados <span id="field-count">(' + state.fields.length + ')</span></div>';
        html += '<div id="field-list">';
        html += renderFieldListHTML();
        html += '</div>';
        html += '</div>';

        // Formulario (oculto inicialmente)
        html += buildFormHTML();

        return html;
    }

    function renderFieldListHTML() {
        if (state.fields.length === 0) {
            return '<div class="empty-state"><span class="ico">📄</span><p>No hay campos configurados.<br>Selecciona texto y usa<br>"Convertir en campo".</p></div>';
        }
        return state.fields.map(function (f) {
            return '<div class="field-item" id="fi-' + f.field_key + '">' +
                   '<div class="field-color-dot" style="background:' + escHtml(f.color) + '"></div>' +
                   '<div class="field-info">' +
                   '<div class="field-label">' + escHtml(f.label) + '</div>' +
                   '<div class="field-meta">' + escHtml(f.field_key) + ' · ' + typeLabel(f.field_type) + '</div>' +
                   '</div>' +
                   '<div class="field-actions">' +
                   '<button class="btn-icon" title="Ir al campo" onclick="mastiPlugin.goToField(\'' + escHtml(f.field_key) + '\')">◎</button>' +
                   '<button class="btn-icon btn-del" title="Eliminar" onclick="mastiPlugin.deleteField(' + f.id + ',\'' + escHtml(f.field_key) + '\')">✕</button>' +
                   '</div></div>';
        }).join('');
    }

    function buildFormHTML() {
        var colorsHtml = COLORS.map(function (c) {
            return '<span class="color-chip" data-color="' + c.hex + '" style="background:' + c.hex + '" ' +
                   'title="' + c.name + ': ' + c.desc + '" onclick="mastiPlugin.selectColor(\'' + c.hex + '\')"></span>';
        }).join('');

        return '<div id="view-form" style="display:none">' +
            '<div class="form-header"><strong id="form-title">Configurar campo</strong>' +
            '<button class="btn-icon" onclick="mastiPlugin.cancelForm()">✕</button></div>' +
            '<div class="selected-text-preview" id="preview-text"></div>' +
            '<div class="field-group">' +
            '<label>Nombre del campo *</label>' +
            '<input type="text" id="f-label" class="masti-input" placeholder="Ej: Número de placa" oninput="mastiPlugin.autoKey()">' +
            '</div>' +
            '<div class="field-group">' +
            '<label>Identificador *</label>' +
            '<input type="text" id="f-key" class="masti-input" placeholder="numero_placa">' +
            '<small class="hint">Solo letras, números y guión bajo.</small>' +
            '</div>' +
            '<div class="field-group">' +
            '<label>Color</label>' +
            '<div class="color-row">' + colorsHtml + '</div>' +
            '<input type="hidden" id="f-color" value="#16A34A">' +
            '<div id="color-label" class="color-label">Azul – Identificación</div>' +
            '</div>' +
            '<div class="field-group">' +
            '<label>Tipo de dato</label>' +
            '<select id="f-type" class="masti-input">' +
            '<option value="text">Texto corto</option>' +
            '<option value="textarea">Texto largo</option>' +
            '<option value="number">Número</option>' +
            '<option value="date">Fecha</option>' +
            '<option value="select">Lista desplegable</option>' +
            '</select>' +
            '</div>' +
            '<div class="field-group field-group-inline">' +
            '<label><input type="checkbox" id="f-required"> Obligatorio</label>' +
            '</div>' +
            '<div class="field-group">' +
            '<label>Valor predeterminado</label>' +
            '<input type="text" id="f-default" class="masti-input" placeholder="Opcional">' +
            '</div>' +
            '<div class="field-group">' +
            '<label>Regla de validación (regex)</label>' +
            '<input type="text" id="f-validation" class="masti-input" placeholder="Ej: ^[0-9]{5}$">' +
            '</div>' +
            '<div class="form-actions">' +
            '<button class="btn-masti btn-masti-primary" onclick="mastiPlugin.submitForm()">💾 Guardar campo</button>' +
            '<button class="btn-masti btn-masti-sec" onclick="mastiPlugin.cancelForm()">Cancelar</button>' +
            '</div>' +
            '</div>';
    }

    function renderFieldList() {
        var el = document.getElementById('field-list');
        if (el) el.innerHTML = renderFieldListHTML();
        var cnt = document.getElementById('field-count');
        if (cnt) cnt.textContent = '(' + state.fields.length + ')';
    }

    function highlightFieldInList(tag) {
        document.querySelectorAll('.field-item').forEach(function (el) {
            el.classList.remove('field-item-active');
        });
        var el = document.getElementById('fi-' + tag);
        if (el) el.classList.add('field-item-active');
    }

    function showForm() {
        document.getElementById('view-list') && (document.getElementById('view-list').style.display = 'none');
        document.getElementById('view-form') && (document.getElementById('view-form').style.display = 'block');
        var prev = document.getElementById('preview-text');
        if (prev) prev.textContent = '"' + state.pendingText + '"';
        document.getElementById('f-label') && document.getElementById('f-label').focus();
        // Marcar primer color por defecto
        document.querySelectorAll('.color-chip').forEach(function (c) { c.classList.remove('selected'); });
        var first = document.querySelector('.color-chip');
        if (first) first.classList.add('selected');
    }

    function showList() {
        document.getElementById('view-form') && (document.getElementById('view-form').style.display = 'none');
        document.getElementById('view-list') && (document.getElementById('view-list').style.display = 'block');
        state.pendingText  = '';
        state.pendingId    = null;
        state.editingField = null;
    }

    function showMsg(txt, type) {
        var bar = document.getElementById('msg-bar');
        if (!bar) return;
        bar.textContent = txt;
        bar.className   = 'msg-bar msg-' + type;
        bar.style.display = 'block';
        setTimeout(function () { bar.style.display = 'none'; }, 4000);
    }

    // ── Handlers (expuestos globalmente para uso desde HTML) ────────

    window.mastiPlugin = {

        onConvertClick: function () {
            console.log('[MASTI] onConvertClick llamado');
            window.Asc.plugin.executeMethod('GetSelectedText', [false, false], function (text) {
                console.log('[MASTI] GetSelectedText resultado:', JSON.stringify(text));
                if (!text || text.trim() === '') {
                    showMsg('Selecciona primero el texto en el documento.', 'warn');
                    return;
                }
                state.pendingText  = text.trim();
                state.pendingId    = null;
                state.editingField = null;
                showForm();
            });
        },

        autoKey: function () {
            var lbl = document.getElementById('f-label');
            var key = document.getElementById('f-key');
            if (!lbl || !key) return;
            // Solo auto-generar si el campo de key no fue editado manualmente
            if (key.dataset.manual) return;
            key.value = toFieldKey(lbl.value);
        },

        selectColor: function (hex) {
            document.getElementById('f-color').value = hex;
            document.querySelectorAll('.color-chip').forEach(function (c) {
                c.classList.toggle('selected', c.dataset.color === hex);
            });
            var colorInfo = COLORS.find(function (c) { return c.hex === hex; });
            var lbl = document.getElementById('color-label');
            if (lbl && colorInfo) lbl.textContent = colorInfo.name + ' – ' + colorInfo.desc;
        },

        submitForm: function () {
            var label      = (document.getElementById('f-label')      || {}).value || '';
            var fieldKey   = (document.getElementById('f-key')        || {}).value || '';
            var color      = (document.getElementById('f-color')      || {}).value || '#16A34A';
            var fieldType  = (document.getElementById('f-type')       || {}).value || 'text';
            var required   = (document.getElementById('f-required')   || {}).checked ? 1 : 0;
            var defVal     = (document.getElementById('f-default')    || {}).value || '';
            var validation = (document.getElementById('f-validation') || {}).value || '';

            label    = label.trim();
            fieldKey = fieldKey.trim();

            if (!label)    { showMsg('El nombre del campo es obligatorio.', 'warn'); return; }
            if (!fieldKey) { showMsg('El identificador es obligatorio.', 'warn'); return; }
            if (!/^[a-z0-9_]+$/.test(fieldKey)) {
                showMsg('El identificador solo puede tener letras minúsculas, números y guión bajo.', 'warn');
                return;
            }

            var payload = {
                field_key       : fieldKey,
                label           : label,
                color           : color,
                field_type      : fieldType,
                required        : required,
                default_value   : defVal,
                validation_rules: validation,
                original_text   : state.pendingText,
                cc_internal_id  : state.pendingId ? String(state.pendingId) : ''
            };

            // Insertar content control en el documento y luego guardar en DB
            if (state.pendingText && !state.pendingId) {
                // La selección sigue activa – insertar CC
                insertContentControl(fieldKey, label, function (internalId) {
                    payload.cc_internal_id = String(internalId);
                    saveField(payload);
                });
            } else {
                // Edición de campo existente (sin nueva selección)
                saveField(payload);
            }
        },

        cancelForm: function () {
            showList();
        },

        goToField: function (tag) {
            window.Asc.plugin.executeMethod('GetContentControls', [], function (controls) {
                if (!controls) return;
                var found = controls.find(function (c) { return c.Tag === tag; });
                if (found) {
                    window.Asc.plugin.executeMethod('SelectContentControl', [found.InternalId], function () {});
                } else {
                    showMsg('Campo no encontrado en el documento.', 'warn');
                }
            });
        },

        deleteField: function (fieldId, fieldKey) {
            deleteField(fieldId, fieldKey);
        }
    };

    // Marcar la key como editada manualmente
    document.addEventListener('input', function (e) {
        if (e.target && e.target.id === 'f-key') {
            e.target.dataset.manual = '1';
        }
    });

    // ── Utilidades ────────────────────────────────────────────────────

    function toFieldKey(name) {
        return name.toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .substring(0, 80);
    }

    function typeLabel(t) {
        var m = { text:'Texto', textarea:'Texto largo', number:'Número', date:'Fecha', select:'Lista' };
        return m[t] || t;
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function attachHandlers() {
        // El delegado de eventos ya está en mastiPlugin.*
    }

})();
