<?php
/**
 * Editor ONLYOFFICE embebido en MASTI
 * Recibe: ?url=<url-del-xlsx>&nombre=<nombre-archivo>
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$fileUrl = trim($_GET['url']    ?? '');
$nombre  = trim($_GET['nombre'] ?? 'documento.xlsx');

if (!$fileUrl) {
    header('Location: ' . BASE_URL);
    exit;
}

// Ruta física del archivo en temp/
$tempPath = __DIR__ . '/../../temp/' . basename($nombre);

// Clave única por sesión: incluye timestamp para que ONLYOFFICE nunca reutilice sesión
$mtime   = file_exists($tempPath) ? filemtime($tempPath) : time();
$docKey  = substr(md5(basename($nombre) . $mtime . microtime(true)), 0, 20);

// El Document Server (en Docker) accede al host por host.docker.internal
$baseHost = 'http://host.docker.internal';
$fileUrlDS = $baseHost . '/masti-inventario/temp/' . rawurlencode(basename($nombre));
$callbackUrl = $baseHost . '/masti-inventario/api/onlyoffice-callback.php?file=' . rawurlencode(basename($nombre));

$DS_URL = 'http://localhost:8888';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($nombre) ?> – MASTI Editor</title>
    <link rel="icon" href="<?= BASE_URL ?>assets/img/favicon.png" type="image/png">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #F0F4F8; height: 100vh; display: flex; flex-direction: column; }

        /* ── Barra superior ── */
        .oo-topbar {
            height: 52px;
            background: #132A40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.25rem;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,.25);
            z-index: 10;
        }
        .oo-topbar-left  { display: flex; align-items: center; gap: .75rem; }
        .oo-topbar-right { display: flex; align-items: center; gap: .5rem; }

        .oo-logo {
            width: 28px; height: 28px;
            background: #16A34A;
            border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
        }
        .oo-logo svg { width: 16px; height: 16px; }

        .oo-sistema { font-size: .7rem; color: #7CB4DD; font-weight: 500; letter-spacing: .04em; text-transform: uppercase; }
        .oo-filename {
            color: #FFFFFF;
            font-size: .88rem;
            font-weight: 600;
            max-width: 420px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .oo-sep { width: 1px; height: 20px; background: rgba(255,255,255,.15); }

        .oo-btn {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .35rem .85rem;
            border-radius: 7px;
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: background .15s;
        }
        .oo-btn-save {
            background: #059669; color: #fff;
        }
        .oo-btn-save:hover { background: #047857; }
        .oo-btn-dl {
            background: rgba(255,255,255,.1); color: #E2E8F0; border: 1px solid rgba(255,255,255,.15);
        }
        .oo-btn-dl:hover { background: rgba(255,255,255,.18); }
        .oo-btn-back {
            background: transparent; color: #94A3B8;
        }
        .oo-btn-back:hover { background: rgba(255,255,255,.08); color: #fff; }

        /* ── Contenedor del editor ── */
        #oo-editor-wrap {
            flex: 1;
            position: relative;
            background: #fff;
        }
        #placeholder {
            width: 100%;
            height: 100%;
        }

        /* ── Estado de carga ── */
        #oo-loading {
            position: absolute; inset: 0;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            background: #F8FAFC; z-index: 5;
        }
        .oo-spinner {
            width: 44px; height: 44px;
            border: 4px solid #E2E8F0;
            border-top-color: #16A34A;
            border-radius: 50%;
            animation: spin .8s linear infinite;
            margin-bottom: 1rem;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .oo-loading-txt { color: #64748B; font-size: .9rem; }

        /* ── Error ── */
        #oo-error {
            display: none;
            position: absolute; inset: 0;
            align-items: center; justify-content: center;
            flex-direction: column; gap: 1rem;
            background: #FFF;
        }
        #oo-error.show { display: flex; }
        #oo-error h3 { color: #DC2626; font-size: 1.1rem; }
        #oo-error p  { color: #64748B; font-size: .85rem; text-align: center; max-width: 380px; }
    </style>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/masti-theme.css?v=<?= filemtime(__DIR__ . '/../../assets/css/masti-theme.css') ?>">
</head>
<body class="masti-app masti-editor">

<!-- ══ Barra superior ══════════════════════════════════ -->
<div class="oo-topbar">
    <div class="oo-topbar-left">
        <div class="oo-logo"><img src="<?= BASE_URL ?>assets/img/logo_utch_icono.png" alt="Universidad Tecnológica del Chocó"></div>
        <div>
            <div class="oo-sistema">MASTI · Editor</div>
            <div class="oo-filename" title="<?= htmlspecialchars($nombre) ?>"><?= htmlspecialchars($nombre) ?></div>
        </div>
        <div class="oo-sep"></div>
        <div style="display:flex;align-items:center;gap:.35rem">
            <svg width="14" height="14" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="32" height="32" rx="5" fill="#FF6F00"/>
                <path d="M7 10h18M7 16h18M7 22h12" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
            <span style="color:#FFA040;font-size:.75rem;font-weight:600">ONLYOFFICE</span>
        </div>
    </div>
    <div class="oo-topbar-right">
        <button class="oo-btn oo-btn-save" onclick="forzarGuardado()" title="Forzar guardado">
            <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2 1a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4.5L10.5 1H2zm5 11.5v-3h2v3H7zm-2 0H4v-4h8v4h-1v-3H9v3H5zm8-8v1H2V2h8l3 3z"/>
            </svg>
            Guardar
        </button>
        <a href="<?= htmlspecialchars($fileUrl) ?>" download="<?= htmlspecialchars($nombre) ?>"
           class="oo-btn oo-btn-dl">
            <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
            </svg>
            Descargar
        </a>
        <button class="oo-btn oo-btn-back" onclick="window.close(); history.back();">
            <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                <path d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
            </svg>
            Cerrar
        </button>
    </div>
</div>

<!-- ══ Editor ══════════════════════════════════════════ -->
<div id="oo-editor-wrap">
    <div id="oo-loading">
        <div class="oo-spinner"></div>
        <div class="oo-loading-txt">Cargando ONLYOFFICE Editor…</div>
    </div>
    <div id="oo-error">
        <h3>No se pudo conectar con ONLYOFFICE</h3>
        <p>Asegúrate de que el Document Server está corriendo en <code>localhost:8888</code>.<br>
           Ejecuta: <code>docker start onlyoffice-masti</code></p>
        <a href="<?= htmlspecialchars($fileUrl) ?>" download="<?= htmlspecialchars($nombre) ?>"
           style="padding:.55rem 1.2rem;background:#16A34A;color:#fff;border-radius:8px;text-decoration:none;font-size:.85rem">
            Descargar XLSX en su lugar
        </a>
    </div>
    <div id="placeholder"></div>
</div>

<script>
const DS_URL    = '<?= $DS_URL ?>';
const docKey    = '<?= $docKey ?>';
const docTitle  = <?= json_encode($nombre) ?>;
const docUrl    = <?= json_encode($fileUrlDS) ?>;
const callbackUrl = <?= json_encode($callbackUrl) ?>;

let docEditor = null;

function initEditor() {
    // Comprobar que la API del Document Server está disponible
    const script = document.createElement('script');
    script.src = DS_URL + '/web-apps/apps/api/documents/api.js';
    script.onload = function () {
        document.getElementById('oo-loading').style.display = 'none';
        docEditor = new DocsAPI.DocEditor('placeholder', {
            documentType: 'cell',
            document: {
                fileType: 'xlsx',
                key: docKey,
                title: docTitle,
                url: docUrl,
                permissions: { edit: true, download: true, print: true }
            },
            editorConfig: {
                callbackUrl: callbackUrl,
                lang: 'es',
                mode: 'edit',
                customization: {
                    autosave: true,
                    forcesave: false,
                    logo: { image: '', url: '' },
                    compactToolbar: false,
                    toolbarNoTabs: false
                }
            },
            height: '100%',
            width: '100%',
            events: {
                onError: function (e) {
                    console.error('ONLYOFFICE error:', e);
                }
            }
        });
    };
    script.onerror = function () {
        document.getElementById('oo-loading').style.display = 'none';
        document.getElementById('oo-error').classList.add('show');
    };
    document.head.appendChild(script);
}

function forzarGuardado() {
    if (docEditor) {
        docEditor.forceSave();
    }
}

// Esperar un momento para que Document Server esté listo
window.addEventListener('load', function () {
    setTimeout(initEditor, 300);
});
</script>
</body>
</html>
