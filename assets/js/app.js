/* ================================================
   MASTI — app.js
   Interactividad del sistema
   ================================================ */

// Navegación lateral accesible en pantallas pequeñas.
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (!toggle || !sidebar) return;
    const mobile = window.matchMedia('(max-width: 991px)');
    const backdrop = document.getElementById('sidebarBackdrop');
    const closeButton = document.getElementById('sidebarClose');
    function setOpen(open, restoreFocus = false) {
        open = mobile.matches && open;
        sidebar.classList.toggle('open', open);
        document.body.classList.toggle('masti-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        sidebar.inert = mobile.matches && !open;
        if (open) (sidebar.querySelector('a.active') || closeButton)?.focus();
        if (!open && restoreFocus) toggle.focus();
    }
    toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
    closeButton?.addEventListener('click', () => setOpen(false, true));
    backdrop?.addEventListener('click', () => setOpen(false, true));
    document.addEventListener('click', event => {
        if (sidebar.classList.contains('open') && !sidebar.contains(event.target) && !toggle.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (!sidebar.classList.contains('open')) return;
        if (event.key === 'Escape') { setOpen(false, true); return; }
        if (event.key === 'Tab') {
            const items = [...sidebar.querySelectorAll('a[href],button:not([disabled])')].filter(el => el.getClientRects().length);
            const first = items[0], last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
    });
    mobile.addEventListener('change', () => setOpen(false));
    setOpen(false);
});


// ── TOAST NOTIFICATIONS ───────────────────────
function mostrarToast(mensaje, tipo = 'ok') {
    let container = document.querySelector('.toast-container-masti');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container-masti';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'toast-masti ' + (tipo === 'error' ? 'error' : tipo === 'warning' ? 'warning' : '');

    const icono = tipo === 'error' ? '✗' : tipo === 'warning' ? '⚠' : '✓';
    toast.innerHTML = `<strong>${icono}</strong> ${mensaje}`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity .3s';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ── VALIDACIÓN DE PLACA ───────────────────────
const PLACA_REGEX = /^118-[0-9]{5}$/;

function validarPlaca(input) {
    const val = input.value.trim();
    // Input solo contiene los 5 dígitos; el span muestra "118-"
    const ok  = /^[0-9]{5}$/.test(val);
    input.classList.toggle('placa-ok',  ok && val !== '');
    input.classList.toggle('placa-err', !ok && val !== '');

    const feedback = input.closest('.col-md-6, .col-md-4')?.querySelector('.placa-feedback');
    if (feedback) {
        if (val === '') {
            feedback.textContent = '';
        } else if (ok) {
            feedback.textContent = '✓ Formato correcto (118-' + val + ')';
            feedback.style.color = '#16A34A';
        } else {
            feedback.textContent = 'Ingresa exactamente 5 dígitos. Ej: 00123';
            feedback.style.color = '#DC2626';
        }
    }
    return ok;
}

// Validación de placa para inputs de 5 dígitos (con span prefijo "118-" en el DOM)
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.input-placa').forEach(input => {
        // Solo dígitos: filtrar cualquier carácter no numérico
        input.addEventListener('input', () => {
            input.value = input.value.replace(/[^0-9]/g, '').substring(0, 5);
            validarPlaca(input);
        });
        input.addEventListener('blur', () => validarPlaca(input));
    });
});

// ── DETAIL PANEL ─────────────────────────────
function mostrarDetalle(id) {
    const panelCarga = document.getElementById('detailPanel');
    if (panelCarga) panelCarga.classList.add('eqd-loading');
    fetch(`${BASE_URL}api/equipos.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { mostrarToast(data.error, 'error'); return; }
            renderDetalle(data);

            // Marcar fila activa
            document.querySelectorAll('.masti-table tbody tr').forEach(tr => {
                tr.classList.toggle('selected', tr.dataset.id == id);
            });

            // Mostrar panel
            const panel = document.getElementById('detailPanel');
            if (panel) panel.classList.add('show');
        })
        .catch(() => mostrarToast('Error al cargar detalles', 'error'))
        .finally(() => { if (panelCarga) panelCarga.classList.remove('eqd-loading'); });
}

const EQD_SVG_FALLBACK = 'data:image/svg+xml,' + encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect y="4" width="64" height="44" rx="4" fill="#e2e8f0"/>' +
    '<rect x="8" y="9" width="48" height="32" rx="2" fill="#94a3b8"/><rect x="-8" y="48" width="80" height="8" rx="4" fill="#e2e8f0"/></svg>'
);

/* ── Componentes compartidos del panel de detalle (estilo eqd-*) ─────────────
   Los usan Equipos, Entradas, Diagnósticos, Salidas y Préstamos, para que todos
   los paneles "Detalle" tengan el mismo diseño. */
const EQD_ICONO_TIPO = { 'Torre': 'bi-pc', 'Portátil': 'bi-laptop', 'Todo en Uno': 'bi-pc-display' };

// Fila de la lista "Identificación" (icono + etiqueta + valor, con botón de copiar opcional)
function eqdFila(icono, etiqueta, valor, { copiable = false, mono = false, html = false } = {}) {
    const v = valor === null || valor === undefined ? '' : String(valor);
    return `
        <div class="eqd-row">
            <span class="eqd-ico"><i class="bi ${icono}"></i></span>
            <div class="eqd-kv">
                <div class="eqd-k">${etiqueta}</div>
                <div class="eqd-v${mono ? ' mono' : ''}">${(html ? v : esc(v)) || '—'}</div>
            </div>
            ${copiable && v ? `<button type="button" class="eqd-copy" data-copy="${esc(v)}" data-label="${etiqueta}"
                    title="Copiar ${etiqueta.toLowerCase()}" aria-label="Copiar ${etiqueta.toLowerCase()}"><i class="bi bi-clipboard"></i></button>` : ''}
        </div>`;
}

// Recuadro con icono (mosaico). ancho=true ocupa toda la fila; multilinea=true respeta saltos de línea.
function eqdTile(icono, etiqueta, valor, ancho = false, multilinea = false) {
    const v = valor === null || valor === undefined ? '' : String(valor);
    return `
        <div class="eqd-tile${ancho ? ' wide' : ''}">
            <span class="eqd-ico"><i class="bi ${icono}"></i></span>
            <div class="eqd-kv">
                <div class="eqd-k">${etiqueta}</div>
                <div class="eqd-v${multilinea ? ' multi' : ''}">${esc(v) || '—'}</div>
            </div>
        </div>`;
}

function eqdLista(filas) { return `<div class="eqd-list">${filas.filter(Boolean).join('')}</div>`; }
function eqdTiles(tiles) { return `<div class="eqd-tiles">${tiles.filter(Boolean).join('')}</div>`; }
function eqdNota(texto, icono = 'bi-chat-left-text') {
    return `<div class="eqd-note"><i class="bi ${icono}"></i><span>${esc(texto)}</span></div>`;
}

/* Arma el panel completo.
   cfg: { eyebrow, icono, estado, dot, imagen, titulo, chips:[{icono,texto}],
          secciones:[{titulo, html}], meta, acciones }
   dot: ok | info | warn | bad | neutral (color del punto del estado) */
function eqdPanel(cfg) {
    const panel = document.getElementById('detailPanel');
    if (!panel) return;
    const sinFoto = !cfg.imagen;
    const imgSrc  = BASE_URL + (sinFoto ? 'assets/img/laptop.png' : cfg.imagen);
    const chips   = (cfg.chips || []).filter(c => c && c.texto)
        .map(c => `<span class="eqd-chip"><i class="bi ${c.icono}"></i> ${esc(c.texto)}</span>`).join('');
    const secciones = (cfg.secciones || []).filter(s => s && s.html)
        .map(s => `<section><h4 class="eqd-sec">${s.titulo}</h4>${s.html}</section>`).join('');

    panel.innerHTML = `
    <div class="eqd">
        <div class="eqd-hero">
            <div class="eqd-top">
                <span class="eqd-eyebrow"><i class="bi ${cfg.icono || 'bi-gear-fill'}"></i> ${cfg.eyebrow}</span>
                <span class="eqd-status eqd-dot-${cfg.dot || 'ok'}">${esc(cfg.estado)}</span>
            </div>
            <div class="eqd-id">
                <div class="eqd-media">
                    <img src="${imgSrc}" alt="Foto del equipo" class="${sinFoto ? 'eqd-default' : ''}"
                         onerror="this.onerror=null;this.classList.add('eqd-default');this.src=EQD_SVG_FALLBACK">
                </div>
                <div class="eqd-id-text">
                    <h3 class="eqd-title">${esc(cfg.titulo)}</h3>
                    <div class="eqd-chips">${chips}</div>
                </div>
            </div>
        </div>

        <div class="eqd-body">
            ${secciones}
            ${cfg.meta ? `<div class="eqd-meta"><i class="bi bi-calendar3"></i> ${cfg.meta}</div>` : ''}
        </div>

        ${cfg.acciones ? `<div class="eqd-actions">${cfg.acciones}</div>` : ''}
    </div>`;
}

function renderDetalle(eq) {
    const panel = document.getElementById('detailPanel');
    if (!panel) return;

    const iconoTipo = { 'Torre': 'bi-pc', 'Portátil': 'bi-laptop', 'Todo en Uno': 'bi-pc-display' }[eq.tipo] || 'bi-pc-display';
    const claseEstado = {
        'Bueno': 'bueno', 'Regular': 'regular', 'Malo': 'malo',
        'En mantenimiento': 'mantenimiento', 'Fuera de servicio': 'servicio',
    }[eq.estado] || 'regular';
    const sinFoto = !eq.imagen;
    const imgSrc  = BASE_URL + (sinFoto ? 'assets/img/laptop.png' : eq.imagen);

    const fila = (icono, etiqueta, valor, copiable = false) => `
        <div class="eqd-row">
            <span class="eqd-ico"><i class="bi ${icono}"></i></span>
            <div class="eqd-kv">
                <div class="eqd-k">${etiqueta}</div>
                <div class="eqd-v mono">${esc(valor) || '—'}</div>
            </div>
            ${copiable && valor ? `<button type="button" class="eqd-copy" data-copy="${esc(valor)}" data-label="${etiqueta}"
                    title="Copiar ${etiqueta.toLowerCase()}" aria-label="Copiar ${etiqueta.toLowerCase()}"><i class="bi bi-clipboard"></i></button>` : ''}
        </div>`;

    const tile = (icono, etiqueta, valor, ancho = false) => `
        <div class="eqd-tile${ancho ? ' wide' : ''}">
            <span class="eqd-ico"><i class="bi ${icono}"></i></span>
            <div class="eqd-kv">
                <div class="eqd-k">${etiqueta}</div>
                <div class="eqd-v">${esc(valor) || '—'}</div>
            </div>
        </div>`;

    panel.innerHTML = `
    <div class="eqd">
        <div class="eqd-hero">
            <div class="eqd-top">
                <span class="eqd-eyebrow"><i class="bi bi-gear-fill"></i> Detalle del equipo</span>
                <span class="eqd-status eqd-st-${claseEstado}">${esc(eq.estado)}</span>
            </div>
            <div class="eqd-id">
                <div class="eqd-media">
                    <img src="${imgSrc}" alt="Foto del equipo" class="${sinFoto ? 'eqd-default' : ''}"
                         onerror="this.onerror=null;this.classList.add('eqd-default');this.src=EQD_SVG_FALLBACK">
                </div>
                <div class="eqd-id-text">
                    <h3 class="eqd-title">${esc(eq.marca)} ${esc(eq.modelo)}</h3>
                    <div class="eqd-chips">
                        <span class="eqd-chip"><i class="bi ${iconoTipo}"></i> ${esc(eq.tipo)}</span>
                        <span class="eqd-chip"><i class="bi bi-tag"></i> ${esc(eq.placa)}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="eqd-body">
            <section>
                <h4 class="eqd-sec">Identificación</h4>
                <div class="eqd-list">
                    ${fila('bi-upc-scan', 'Serial', eq.serial, true)}
                    ${fila('bi-tag', 'Placa', eq.placa, true)}
                </div>
            </section>

            <section>
                <h4 class="eqd-sec">Especificaciones</h4>
                <div class="eqd-tiles">
                    ${tile('bi-cpu', 'Procesador', eq.procesador, true)}
                    ${tile('bi-memory', 'Memoria RAM', eq.ram)}
                    ${tile('bi-device-hdd', 'Almacenamiento', eq.almacenamiento)}
                </div>
            </section>

            ${eq.observaciones ? `
            <section>
                <h4 class="eqd-sec">Observaciones</h4>
                <div class="eqd-note"><i class="bi bi-chat-left-text"></i><span>${esc(eq.observaciones)}</span></div>
            </section>` : ''}

            <div class="eqd-meta"><i class="bi bi-calendar3"></i> Registrado el ${formatFecha(eq.fecha_registro)}</div>
        </div>

        <div class="eqd-actions">
            <a href="${BASE_URL}modulos/equipos/detalle.php?id=${eq.id}" class="btn-primary-masti">
                <i class="bi bi-eye"></i> Ver detalles
            </a>
            ${eq.tiene_prestamo
                ? `<a href="${BASE_URL}modulos/prestamos/editar.php?id=${eq.prestamo_activo_id}" class="btn-outline-masti">
                       <i class="bi bi-arrow-left-right"></i> Ver préstamo activo
                   </a>`
                : `<a href="${BASE_URL}modulos/prestamos/crear.php?computador_id=${eq.id}" class="btn-outline-masti">
                       <i class="bi bi-box-arrow-up-right"></i> Prestar equipo
                   </a>`
            }
            <a href="${BASE_URL}modulos/equipos/editar.php?id=${eq.id}" class="btn-outline-masti">
                <i class="bi bi-pencil"></i> Editar equipo
            </a>
        </div>
    </div>`;
}

// Copiar serial / placa del panel de detalle con un clic
document.addEventListener('click', e => {
    const btn = e.target.closest('.eqd-copy');
    if (!btn) return;
    const texto = btn.dataset.copy || '';
    const avisar = () => {
        const ico = btn.querySelector('i');
        btn.classList.add('ok');
        ico.className = 'bi bi-check-lg';
        mostrarToast(`${btn.dataset.label} copiado`);
        setTimeout(() => { btn.classList.remove('ok'); ico.className = 'bi bi-clipboard'; }, 1400);
    };
    const respaldo = () => {
        const ta = document.createElement('textarea');
        ta.value = texto; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        let copiado = false;
        try { copiado = document.execCommand('copy'); } catch (err) { copiado = false; }
        ta.remove();
        if (copiado) avisar(); else mostrarToast('No se pudo copiar al portapapeles', 'error');
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(texto).then(avisar).catch(respaldo);
    } else {
        respaldo();
    }
});

function esc(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;');
}

function formatFecha(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('es-CO', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
}

// ── MODAL AGREGAR COMPUTADOR ──────────────────
function abrirModalAgregar() {
    const modal = document.getElementById('modalAgregar');
    if (modal) new bootstrap.Modal(modal).show();
}

// Guardar computador vía AJAX
function guardarComputador(form) {
    const data     = new FormData(form);
    const placaInput = form.querySelector('.input-placa');

    if (!validarPlaca(placaInput)) {
        mostrarToast('El número de placa debe tener exactamente 5 dígitos. Ej: 00123', 'error');
        return;
    }

    const btn = form.querySelector('[type=submit]');
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    fetch(`${BASE_URL}api/equipos.php?action=crear`, { method: 'POST', body: data })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                mostrarToast('Computador registrado correctamente');
                bootstrap.Modal.getInstance(document.getElementById('modalAgregar')).hide();
                setTimeout(() => location.reload(), 800);
            } else {
                mostrarToast(res.error || 'Error al guardar', 'error');
            }
        })
        .catch(() => mostrarToast('Error de conexión', 'error'))
        .finally(() => { btn.disabled = false; btn.textContent = 'Guardar computador'; });
}

// ── BÚSQUEDA CON DEBOUNCE ─────────────────────
let searchTimer;
function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        document.getElementById('filtroForm')?.requestSubmit();
    }, 400);
}

// ── GENERAR REPORTE ───────────────────────────
function _abrirReporte(modulo, formato) {
    const form   = document.getElementById('filtroForm');
    const params = form ? new URLSearchParams(new FormData(form)) : new URLSearchParams();
    params.set('modulo', modulo);

    if (formato === 'pdf') {
        window.open(`${BASE_URL}reportes/pdf.php?${params.toString()}`, '_blank');
        return;
    }

    // XLSX: guardar en temp/ y mostrar modal con botón ONLYOFFICE
    params.set('modo', 'guardar');
    mostrarToast('Generando reporte XLSX…');

    fetch(`${BASE_URL}reportes/excel.php?${params.toString()}`)
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                _mostrarModalExcel(data.url, data.nombre, data.total, modulo !== 'historial');
            } else {
                mostrarToast('Error al generar el reporte', 'error');
            }
        })
        .catch(() => mostrarToast('Error al generar el reporte', 'error'));
}

function _mostrarModalExcel(url, nombre, total, permitirEditar = true) {
    let modal = document.getElementById('_mastiExcelModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = '_mastiExcelModal';
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;box-shadow:0 20px 60px rgba(0,0,0,.18)">
                <div class="modal-header border-0 pb-0" style="background:#F0FDF4;padding:1.25rem 1.5rem .5rem">
                    <div class="d-flex align-items-center gap-2">
                        <span style="width:36px;height:36px;background:#D1FAE5;border-radius:10px;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-file-earmark-spreadsheet" style="color:#059669;font-size:1.2rem"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold" style="color:#132A40">Reporte XLSX listo</h6>
                            <small class="text-muted" id="_excelTotalReg"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="rounded-3 p-3 mb-3" style="background:#F8FAFC;border:1px solid #E2E8F0">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-excel text-success" style="font-size:1.5rem;flex-shrink:0"></i>
                            <span id="_excelNombreArch" class="text-dark" style="font-size:.8rem;word-break:break-all;font-family:monospace"></span>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a id="_btnDescargarExcel" href="#" class="btn btn-success"
                           style="border-radius:10px;font-weight:600;padding:.65rem" download>
                            <i class="bi bi-download me-2"></i>Descargar XLSX
                        </a>
                        <a id="_btnAbrirOnlyoffice" href="#" target="_blank"
                           class="btn d-flex align-items-center justify-content-center gap-2"
                           style="border-radius:10px;font-weight:600;padding:.65rem;background:#FF6F00;color:#fff;border:none">
                            <svg width="18" height="18" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect width="32" height="32" rx="6" fill="#FF6F00"/>
                                <path d="M7 10h18M7 16h18M7 22h12" stroke="#fff" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                            Editar en ONLYOFFICE
                        </a>
                    </div>
                    <p class="text-muted text-center mt-3 mb-0" style="font-size:.72rem;line-height:1.4">
                        El editor se abre en el navegador, integrado en MASTI.<br>
                        Requiere que el Document Server esté activo.
                    </p>
                </div>
            </div>
        </div>`;
        document.body.appendChild(modal);
    }

    // URL del editor embebido en el proyecto
    const editorUrl = `${BASE_URL}modulos/editor/abrir.php?url=${encodeURIComponent(url)}&nombre=${encodeURIComponent(nombre)}`;

    document.getElementById('_excelNombreArch').textContent   = nombre;
    document.getElementById('_excelTotalReg').textContent     = total + ' registros';
    document.getElementById('_btnDescargarExcel').href        = url;
    document.getElementById('_btnAbrirOnlyoffice').href       = editorUrl;
    const btnOO = document.getElementById('_btnAbrirOnlyoffice');
    btnOO.style.setProperty('display', permitirEditar ? 'flex' : 'none', 'important');
    btnOO.parentElement.nextElementSibling.style.display = permitirEditar ? '' : 'none';

    const bsModal = bootstrap.Modal.getOrCreateInstance(modal);
    bsModal.show();
}

function generarReporte(formato)            { _abrirReporte('equipos',      formato); }
function generarReporteEntradas(formato)    { _abrirReporte('entradas',     formato || 'xlsx'); }
function generarReporteDiagnosticos(formato){ _abrirReporte('diagnosticos', formato || 'xlsx'); }
function generarReporteSalidas(formato)     { _abrirReporte('salidas',      formato || 'xlsx'); }
function generarReportePrestamos(formato)   { _abrirReporte('prestamos',    formato || 'xlsx'); }
function generarReporteHistorial(formato)   { _abrirReporte('historial',    formato || 'xlsx'); }
function generarReporteInsumos(formato)     { _abrirReporte('insumos',      formato || 'xlsx'); }

// ── PDF de Insumos: elegir qué secciones incluir ──────
function abrirModalPdfInsumos() {
    let modal = document.getElementById('_mastiPdfInsumosModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = '_mastiPdfInsumosModal';
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;box-shadow:0 20px 60px rgba(0,0,0,.18)">
                <div class="modal-header border-0 pb-0" style="background:#FEF2F2;padding:1.25rem 1.5rem .5rem">
                    <div class="d-flex align-items-center gap-2">
                        <span style="width:36px;height:36px;background:#FEE2E2;border-radius:10px;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-file-earmark-pdf" style="color:#DC2626;font-size:1.2rem"></i>
                        </span>
                        <h6 class="mb-0 fw-bold" style="color:#132A40">Exportar PDF de Insumos</h6>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div id="_pdfInsumosCuerpo">
                        <p class="text-muted" style="font-size:.8rem">Elige qué secciones incluir en el documento.</p>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="_pdfSecTipo" checked>
                            <label class="form-check-label" for="_pdfSecTipo">Cantidad por tipo de disco</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="_pdfSecModelo" checked>
                            <label class="form-check-label" for="_pdfSecModelo">Cantidad por disco (tipo, marca, modelo y capacidad)</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="_pdfSecDetalle" checked>
                            <label class="form-check-label" for="_pdfSecDetalle">Detalle de discos registrados</label>
                        </div>
                        <div class="d-grid">
                            <button type="button" class="btn btn-danger" style="border-radius:10px;font-weight:600;padding:.65rem"
                                    onclick="_confirmarPdfInsumos()">
                                <i class="bi bi-file-earmark-pdf me-2"></i>Generar PDF
                            </button>
                        </div>
                    </div>
                    <div id="_pdfInsumosCargando" style="display:none;text-align:center;padding:1.5rem 0">
                        <div class="spinner-border text-danger mb-3" role="status" style="width:2.5rem;height:2.5rem"></div>
                        <div class="fw-semibold" style="color:#132A40;font-size:.85rem">Generando el PDF…</div>
                        <div class="text-muted" style="font-size:.75rem;margin-top:.25rem">
                            Puede tardar hasta 15-20 segundos porque el documento se arma sobre la plantilla institucional. No cierres esta ventana.
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
        document.body.appendChild(modal);
    }
    document.getElementById('_pdfInsumosCuerpo').style.display    = '';
    document.getElementById('_pdfInsumosCargando').style.display  = 'none';
    bootstrap.Modal.getOrCreateInstance(modal).show();
}

async function _confirmarPdfInsumos() {
    const secciones = [];
    if (document.getElementById('_pdfSecTipo').checked)    secciones.push('tipo');
    if (document.getElementById('_pdfSecModelo').checked)  secciones.push('modelo');
    if (document.getElementById('_pdfSecDetalle').checked) secciones.push('detalle');
    if (secciones.length === 0) { mostrarToast('Elige al menos una sección', 'error'); return; }

    const form   = document.getElementById('filtroForm');
    const params = form ? new URLSearchParams(new FormData(form)) : new URLSearchParams();
    params.set('modulo', 'insumos');
    params.set('secciones', secciones.length === 3 ? 'todo' : secciones.join(','));

    const cuerpo   = document.getElementById('_pdfInsumosCuerpo');
    const cargando = document.getElementById('_pdfInsumosCargando');
    cuerpo.style.display   = 'none';
    cargando.style.display = 'block';

    try {
        const resp = await fetch(`${BASE_URL}reportes/pdf.php?${params.toString()}`);
        if (!resp.ok) throw new Error('Error del servidor');
        const blob   = await resp.blob();
        const cd     = resp.headers.get('Content-Disposition') || '';
        const nombre = (cd.match(/filename="?([^"";]+)"?/) || [])[1] || 'reporte_insumos.pdf';

        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = nombre;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 10000);

        mostrarToast('PDF generado correctamente');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('_mastiPdfInsumosModal')).hide();
    } catch (e) {
        mostrarToast('No se pudo generar el PDF', 'error');
        cuerpo.style.display   = '';
        cargando.style.display = 'none';
    }
}

// ── ABRIR DIRECTO EN ONLYOFFICE (sin modal) ───────────
function abrirEnOO(modulo, btnEl) {
    const form   = document.getElementById('filtroForm');
    const params = form ? new URLSearchParams(new FormData(form)) : new URLSearchParams();
    params.set('modulo', modulo);
    params.set('modo', 'guardar');

    const originalHTML = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:.75rem;height:.75rem"></span> Abriendo…';
    }

    fetch(`${BASE_URL}reportes/excel.php?${params.toString()}`)
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                const editorUrl = `${BASE_URL}modulos/editor/abrir.php?url=${encodeURIComponent(data.url)}&nombre=${encodeURIComponent(data.nombre)}`;
                window.open(editorUrl, '_blank');
            } else {
                mostrarToast('No se pudo generar el archivo', 'error');
            }
        })
        .catch(() => mostrarToast('Error al conectar con el servidor', 'error'))
        .finally(() => {
            if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = originalHTML; }
        });
}

// "Volver a osTicket": si esta pestaña fue abierta desde osTicket (tiene
// window.opener), solo la cerramos para no tocar la sesión de osTicket.
// Si no, navegamos normalmente como respaldo.
document.addEventListener('DOMContentLoaded', function () {
    const volverBtn = document.getElementById('volverOsticket');
    if (!volverBtn) return;
    volverBtn.addEventListener('click', function (e) {
        if (window.opener && !window.opener.closed) {
            e.preventDefault();
            window.close();
        }
    });
});
