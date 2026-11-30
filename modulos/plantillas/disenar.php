<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = getPDO();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$tpl = $pdo->prepare('SELECT * FROM document_templates WHERE id = ?');
$tpl->execute([$id]);
$plantilla = $tpl->fetch(PDO::FETCH_ASSOC);
if (!$plantilla) {
    header('Location: index.php');
    exit;
}

$tituloPagina = 'Diseñar: ' . $plantilla['name'] . ' – MASTI';
$moduloActivo = 'plantillas';

// ── URL del DOCX para ONLYOFFICE ──────────────────────
// ONLYOFFICE (en Docker) necesita acceder al archivo via HTTP,
// usando host.docker.internal para llegar al Apache del host.
$docPath = $plantilla['configured_path'] ?: $plantilla['original_path'];
$docUrl  = 'http://host.docker.internal/masti-inventario/' . ltrim($docPath, '/');

$fileName    = basename($docPath);
$callbackUrl = 'http://host.docker.internal/masti-inventario/api/onlyoffice-callback-plantilla.php'
             . '?file=' . urlencode($fileName)
             . '&template_id=' . $id;

// Clave de documento única — incluye fecha+hora para forzar sesión nueva en cada despliegue
// (evita que ONLYOFFICE use una sesión cacheada con pluginsData antiguo)
$docKey = 'masti_tpl_' . $id . '_v4_' . md5($docPath . date('YmdHis') . uniqid('', true));

// Plugin instalado en el contenedor ONLYOFFICE — mismo origen (sin CORS)
// GUID v2: nuevo directorio = todas las URLs del plugin son nuevas (sin caché immutable previo)
$pluginUrl  = 'http://localhost:8888/sdkjs-plugins/asc.%7B4D415354-4900-0002-0000-4D41535449FF%7D/config.json';
$pluginGuid = 'asc.{4D415354-4900-0002-0000-4D41535449FF}';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<style>
/* ── Layout del diseñador ── */
.disenar-wrap{display:flex;flex-direction:column;height:calc(100vh - 110px);gap:0}
.disenar-header{display:flex;align-items:center;justify-content:space-between;padding:.5rem 0 .65rem}
.disenar-header h1{font-size:1rem;font-weight:700;margin:0}
.disenar-body{flex:1;display:flex;gap:.75rem;min-height:0}
.editor-panel{flex:1;background:#fff;border:1px solid var(--border-color, #dee2e6);border-radius:.5rem;overflow:hidden;position:relative}
#editor-container{width:100%;height:100%}
.campo-panel{width:360px;flex-shrink:0;background:#F0F4F8;border:1px solid var(--border-color, #dee2e6);border-radius:.5rem;overflow:hidden;display:flex;flex-direction:column}
.campo-panel-head{background:#132A40;color:#fff;padding:.55rem .75rem;font-size:.78rem;font-weight:700;flex-shrink:0}
.campo-panel-body{flex:1;overflow-y:auto}
#plugin-frame{width:100%;height:100%;border:none}
.instruccion-bar{background:#F0FDF4;border:1px solid #BBF7D0;border-radius:.4rem;padding:.45rem .75rem;font-size:.78rem;color:#14532D;margin-bottom:.5rem}
.instruccion-bar i{color:#16A34A}
</style>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="index.php">Plantillas</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($plantilla['name']) ?></li>
    </ol>
</nav>

<div class="disenar-wrap">

    <!-- Encabezado -->
    <div class="disenar-header">
        <div>
            <h1><i class="bi bi-pencil-square text-primary"></i> <?= htmlspecialchars($plantilla['name']) ?></h1>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <?php if ($plantilla['status'] === 'activa'): ?>
            <span class="badge bg-success">Activa</span>
            <?php else: ?>
            <span class="badge bg-secondary"><?= htmlspecialchars($plantilla['status']) ?></span>
            <?php endif; ?>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <!-- Instrucción -->
    <div class="instruccion-bar d-flex align-items-center justify-content-between gap-2">
        <span><i class="bi bi-info-circle-fill"></i>
        Selecciona texto en el documento y pulsa <strong>Convertir en campo</strong> o usa <kbd>Ctrl+Shift+M</kbd>.</span>
        <button id="btn-convertir-externo" class="btn btn-sm btn-primary" onclick="mastiTriggerConvert()">
            <i class="bi bi-tag-fill"></i> Convertir en campo
        </button>
    </div>

    <!-- Cuerpo: editor + panel plugin -->
    <div class="disenar-body">

        <!-- Editor ONLYOFFICE -->
        <div class="editor-panel">
            <div id="editor-container"></div>
        </div>

        <!-- El panel de campos está integrado dentro del sidebar del plugin ONLYOFFICE (isInsideMode) -->

    </div>
</div>

<!-- API de ONLYOFFICE -->
<script src="http://localhost:8888/web-apps/apps/api/documents/api.js"></script>
<script>
// Precarga los archivos del plugin con cache:'reload' para forzar actualización del caché
// immutable del browser antes de que ONLYOFFICE los solicite desde sus iframes.
function _mastiPreloadPlugin() {
    var guid = 'asc.%7B4D415354-4900-0002-0000-4D41535449FF%7D';
    var base = 'http://localhost:8888/sdkjs-plugins/' + guid;
    var urls = [base + '/config.json', base + '/index.html', base + '/plugin.js'];
    return Promise.all(urls.map(function(url) {
        return fetch(url, {cache: 'reload', mode: 'cors'}).catch(function(){});
    }));
}

(function(){
    // Pasar contexto al plugin: localStorage (mismo origen) + cookie (compartida entre puertos)
    var _tplId  = '<?= $id ?>';
    // URL absoluta para que el plugin (en localhost:8888) pueda llamar a la API MASTI (localhost:80)
    var _base   = '<?= 'http://' . $_SERVER['HTTP_HOST'] . rtrim(BASE_URL, '/') . '/' ?>';
    localStorage.setItem('masti_template_id', _tplId);
    localStorage.setItem('masti_base_url',    _base);
    document.cookie = 'masti_template_id=' + _tplId + '; path=/; SameSite=Lax';
    document.cookie = 'masti_base_url='    + encodeURIComponent(_base) + '; path=/; SameSite=Lax';

    // Esperar preload del plugin antes de inicializar el editor
    _mastiPreloadPlugin().then(function() { _mastiInitEditor(); });
    function _mastiInitEditor() {

    // Inicializar el editor
    var docEditor = new DocsAPI.DocEditor('editor-container', {
        documentType: 'word',
        document: {
            fileType : 'docx',
            key      : '<?= htmlspecialchars($docKey) ?>',
            title    : '<?= htmlspecialchars(addslashes($plantilla['name'])) ?>.docx',
            url      : '<?= htmlspecialchars($docUrl) ?>'
        },
        editorConfig: {
            mode     : 'edit',
            lang     : 'es',
            callbackUrl: '<?= htmlspecialchars($callbackUrl) ?>',
            customization: {
                autosave  : true,
                forcesave : false,
                chat      : false,
                help      : false,
                logo      : { image: '', imageEmbedded: '', url: '' },
                comments  : false,
                compactHeader: true
            },
            plugins: {
                autostart   : ['<?= $pluginGuid ?>'],
                pluginsData : ['<?= htmlspecialchars($pluginUrl) ?>']
            }
        },
        height: '100%',
        width : '100%',
        events: {
            onReady: function(){
                console.log('[MASTI] Editor listo');
            },
            onError: function(evt){
                console.error('[MASTI] Error editor:', evt);
            }
        }
    });

    // Botón/atajo externo → activa el plugin vía cookie compartida
    window.mastiTriggerConvert = function () {
        document.cookie = 'masti_trigger_convert=1; path=/; SameSite=Lax';
    };
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey && e.shiftKey && (e.key === 'M' || e.key === 'm')) {
            e.preventDefault();
            window.mastiTriggerConvert();
        }
    });

    // Escuchar notificaciones del plugin (postMessage)
    window.addEventListener('message', function(evt){
        if (!evt.data || evt.data.source !== 'masti_plugin') return;
        var type = evt.data.type;
        var data = evt.data.data;
        if (type === 'field_saved') {
            console.log('[MASTI] Campo guardado:', data);
        } else if (type === 'field_deleted') {
            console.log('[MASTI] Campo eliminado:', data);
        } else if (type === 'fields_loaded') {
            console.log('[MASTI] Campos cargados:', data.count);
        }
    });

    } // fin _mastiInitEditor

})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
