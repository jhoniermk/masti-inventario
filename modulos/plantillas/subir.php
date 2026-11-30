<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Nueva Plantilla – MASTI';
$moduloActivo = 'plantillas';

$pdo = getPDO();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = trim($_POST['nombre']      ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoria   = trim($_POST['categoria']   ?? 'General');

    if ($nombre === '') {
        $error = 'El nombre de la plantilla es obligatorio.';
    } elseif (empty($_FILES['docx']['tmp_name']) || !is_uploaded_file($_FILES['docx']['tmp_name'])) {
        $error = 'Debes seleccionar un archivo DOCX.';
    } else {
        $ext = strtolower(pathinfo($_FILES['docx']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'docx') {
            $error = 'Solo se permiten archivos .docx.';
        } elseif ($_FILES['docx']['size'] > 20 * 1024 * 1024) {
            $error = 'El archivo no puede superar 20 MB.';
        } else {
            $uploadDir = __DIR__ . '/../../storage/plantillas/originales/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Nombre único para el archivo
            $safeName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', pathinfo($_FILES['docx']['name'], PATHINFO_FILENAME));
            $fileName = date('Ymd_His') . '_' . $safeName . '.docx';
            $dest     = $uploadDir . $fileName;

            if (!move_uploaded_file($_FILES['docx']['tmp_name'], $dest)) {
                $error = 'No se pudo guardar el archivo. Verifica permisos del directorio.';
            } else {
                $relPath = 'storage/plantillas/originales/' . $fileName;
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO document_templates (name, description, category, original_path, status)
                         VALUES (?, ?, ?, ?, "borrador")'
                    );
                    $stmt->execute([$nombre, $descripcion, $categoria, $relPath]);
                    $newId = $pdo->lastInsertId();
                    registrarMovimiento('document_templates', (int)$newId, 'CREAR', "Plantilla «{$nombre}» subida ({$categoria})");
                    header('Location: disenar.php?id=' . $newId . '&nuevo=1');
                    exit;
                } catch (Exception $e) {
                    // Si falla la BD, eliminar el archivo subido
                    @unlink($dest);
                    $error = 'Error al registrar la plantilla: ' . $e->getMessage();
                }
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="index.php">Plantillas Documentales</a></li>
        <li class="breadcrumb-item active">Nueva Plantilla</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-upload"></i> Nueva Plantilla</h1>
        <p class="page-subtitle">Sube un archivo DOCX para comenzar a diseñar los campos de la plantilla.</p>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="post" enctype="multipart/form-data" id="form-subir">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre de la plantilla *</label>
                        <input type="text" name="nombre" class="form-control"
                               placeholder="Ej: Acta de préstamo de equipo"
                               value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2"
                                  placeholder="Descripción breve de para qué sirve esta plantilla"><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Categoría</label>
                        <input type="text" name="categoria" class="form-control"
                               placeholder="Ej: Préstamos, Diagnósticos, Actas"
                               value="<?= htmlspecialchars($_POST['categoria'] ?? 'General') ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Archivo DOCX *</label>
                        <div id="drop-zone" class="drop-zone border border-2 border-dashed rounded-3 p-4 text-center"
                             style="cursor:pointer;border-color:#16A34A!important;background:#F0FDF4">
                            <i class="bi bi-file-earmark-word fs-2 text-primary"></i>
                            <p class="mb-1 mt-2 fw-semibold">Arrastra tu DOCX aquí</p>
                            <p class="text-muted small mb-2">o haz clic para seleccionar</p>
                            <input type="file" name="docx" id="file-input" accept=".docx" class="d-none" required>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('file-input').click()">
                                <i class="bi bi-folder2-open"></i> Seleccionar archivo
                            </button>
                            <p id="file-name" class="mt-2 small text-success fw-semibold"></p>
                        </div>
                        <div class="form-text">Tamaño máximo: 20 MB. Solo archivos .docx</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary-masti flex-fill">
                            <i class="bi bi-upload"></i> Subir y diseñar
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
    var dz = document.getElementById('drop-zone');
    var fi = document.getElementById('file-input');
    var fn = document.getElementById('file-name');

    fi.addEventListener('change', function(){
        if (fi.files[0]) fn.textContent = '✓ ' + fi.files[0].name;
    });

    dz.addEventListener('dragover', function(e){
        e.preventDefault();
        dz.style.background = '#DCFCE7';
    });
    dz.addEventListener('dragleave', function(){
        dz.style.background = '#F0F7FF';
    });
    dz.addEventListener('drop', function(e){
        e.preventDefault();
        dz.style.background = '#F0F7FF';
        var f = e.dataTransfer.files[0];
        if (f && f.name.toLowerCase().endsWith('.docx')) {
            var dt = new DataTransfer();
            dt.items.add(f);
            fi.files = dt.files;
            fn.textContent = '✓ ' + f.name;
        } else {
            alert('Solo se aceptan archivos .docx');
        }
    });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
