<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

function procesarImagenEquipo(PDO $pdo, int $equipoId): void {
    if (empty($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) return;
    if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) return;
    $file = $_FILES['imagen'];
    if ($file['size'] > 5 * 1024 * 1024) return;
    $imgInfo = @getimagesize($file['tmp_name']);
    if (!$imgInfo) return;
    $ext = match((int)$imgInfo[2]) {
        IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF  => 'gif', IMAGETYPE_WEBP => 'webp', default => null,
    };
    if (!$ext) return;
    $dir = __DIR__ . '/../../assets/img/equipos/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $oldImg = $pdo->query("SELECT imagen FROM computadores WHERE id = {$equipoId}")->fetchColumn();
    if ($oldImg) { $p = __DIR__ . '/../../' . $oldImg; if (file_exists($p)) unlink($p); }
    $filename = $equipoId . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        $pdo->prepare('UPDATE computadores SET imagen = ? WHERE id = ?')
            ->execute(['assets/img/equipos/' . $filename, $equipoId]);
        registrarMovimiento('computadores', (int)$equipoId, 'EDITAR', 'Imagen del equipo actualizada', 'Imagen de equipo actualizada');
    }
}

function procesarEvidenciasEquipo(PDO $pdo, int $equipoId): void {
    // Eliminar evidencias marcadas
    $aEliminar = $_POST['eliminar_evidencia'] ?? [];
    if (is_array($aEliminar) && $aEliminar) {
        foreach ($aEliminar as $evId) {
            $evId = (int)$evId;
            $stmt = $pdo->prepare('SELECT ruta FROM computador_evidencias WHERE id = ? AND computador_id = ?');
            $stmt->execute([$evId, $equipoId]);
            $ruta = $stmt->fetchColumn();
            if ($ruta) {
                $p = __DIR__ . '/../../' . $ruta;
                if (file_exists($p)) unlink($p);
                $pdo->prepare('DELETE FROM computador_evidencias WHERE id = ? AND computador_id = ?')->execute([$evId, $equipoId]);
            }
        }
    }

    // Subir nuevas evidencias
    if (empty($_FILES['evidencias'])) return;
    $nombres = $_FILES['evidencias']['name'];
    $etiquetas = $_POST['evidencia_etiqueta'] ?? [];
    $dir = __DIR__ . '/../../assets/img/equipos/evidencias/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $maxOrden = (int)($pdo->query("SELECT COALESCE(MAX(orden),0) FROM computador_evidencias WHERE computador_id = {$equipoId}")->fetchColumn());

    foreach ($nombres as $i => $nombre) {
        if ($_FILES['evidencias']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['evidencias']['size'][$i] > 5 * 1024 * 1024) continue;
        $tmp = $_FILES['evidencias']['tmp_name'][$i];
        $imgInfo = @getimagesize($tmp);
        if (!$imgInfo) continue;
        $ext = match((int)$imgInfo[2]) {
            IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF  => 'gif', IMAGETYPE_WEBP => 'webp', default => null,
        };
        if (!$ext) continue;
        $maxOrden++;
        $filename = $equipoId . '_' . $maxOrden . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($tmp, $dir . $filename)) {
            $etiqueta = trim($etiquetas[$i] ?? '');
            $pdo->prepare('INSERT INTO computador_evidencias (computador_id, ruta, etiqueta, orden) VALUES (?,?,?,?)')
                ->execute([$equipoId, 'assets/img/equipos/evidencias/' . $filename, $etiqueta ?: null, $maxOrden]);
        }
    }
    registrarMovimiento('computadores', $equipoId, 'EDITAR', 'Evidencias del equipo actualizadas');
}

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/equipos/index.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM computadores WHERE id = ?');
$stmt->execute([$id]);
$eq = $stmt->fetch();

if (!$eq) { header('Location: ' . BASE_URL . 'modulos/equipos/index.php'); exit; }

// ── Procesar formulario ────────────────────────
$errores  = [];
$exito    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $tipo           = trim($_POST['tipo']          ?? '');
        $marca          = trim($_POST['marca']         ?? '');
        $modelo         = trim($_POST['modelo']        ?? '');
        $serial         = trim($_POST['serial']  ?? '');
        $placaRaw       = trim($_POST['placa']   ?? '');
        $placa          = str_starts_with($placaRaw, '118-') ? $placaRaw : '118-' . $placaRaw;
        $procesador     = trim($_POST['procesador']    ?? '');
        $ram            = trim($_POST['ram']           ?? '');
        $almacenamiento = trim($_POST['almacenamiento']?? '');
        $sistemaOperativo = trim($_POST['sistema_operativo'] ?? '');
        $soVersion      = trim($_POST['so_version']     ?? '');
        $licencia       = trim($_POST['licencia']       ?? '');
        $graficos       = trim($_POST['graficos']       ?? '');
        $pantalla       = trim($_POST['pantalla']       ?? '');
        $conectividad   = trim($_POST['conectividad']   ?? '');
        $estado         = trim($_POST['estado']        ?? '');
        $observaciones  = trim($_POST['observaciones'] ?? '');

        // Validaciones
        if (!in_array($tipo, ['Torre','Portátil','Todo en Uno'])) $errores[] = 'Tipo inválido.';
        if ($marca === '')        $errores[] = 'La marca es obligatoria.';
        if ($modelo === '')       $errores[] = 'El modelo es obligatorio.';
        if ($serial === '')       $errores[] = 'El serial es obligatorio.';
        if (!preg_match('/^118-[0-9]{5}$/', $placa)) $errores[] = 'La placa debe tener el formato 118-00000.';
        if ($procesador === '')   $errores[] = 'El procesador es obligatorio.';
        if ($ram === '')          $errores[] = 'La memoria RAM es obligatoria.';
        if ($almacenamiento === '') $errores[] = 'El almacenamiento es obligatorio.';
        if (!in_array($estado, ['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'])) $errores[] = 'Estado inválido.';

        if (empty($errores)) {
            // Verificar duplicados (excluyendo este ID)
            $dup = $pdo->prepare('SELECT id FROM computadores WHERE (serial=? OR placa=?) AND id<>?');
            $dup->execute([$serial, $placa, $id]);
            if ($dup->fetch()) {
                $errores[] = 'Ya existe otro computador con ese serial o placa.';
            } else {
                $upd = $pdo->prepare(
                    'UPDATE computadores SET tipo=?,marca=?,modelo=?,serial=?,placa=?,
                     procesador=?,ram=?,almacenamiento=?,graficos=?,pantalla=?,conectividad=?,
                     sistema_operativo=?,so_version=?,licencia=?,estado=?,observaciones=?
                     WHERE id=?'
                );
                $upd->execute([$tipo,$marca,$modelo,$serial,$placa,$procesador,$ram,$almacenamiento,
                    $graficos,$pantalla,$conectividad,$sistemaOperativo,$soVersion,$licencia,
                    $estado,$observaciones,$id]);
                procesarImagenEquipo($pdo, $id);
                procesarEvidenciasEquipo($pdo, $id);
                registrarMovimiento('computadores', $id, 'EDITAR', "Actualizado – placa {$placa}");
                $exito = true;

                // Refrescar datos
                $stmt->execute([$id]);
                $eq = $stmt->fetch();
            }
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$evStmt = $pdo->prepare('SELECT * FROM computador_evidencias WHERE computador_id = ? ORDER BY orden ASC, id ASC');
$evStmt->execute([$id]);
$evidencias = $evStmt->fetchAll();

$tituloPagina = 'Editar equipo – MASTI';
$moduloActivo = 'equipos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/equipos/index.php">Equipos de la Oficina</a></li>
        <li class="breadcrumb-item active">Editar equipo</li>
    </ol>
</nav>

<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar computador</h1>
        <p>Actualiza la información del equipo registrado.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="btn-outline-masti">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<?php if ($exito): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertExito">
    <i class="bi bi-check-circle-fill"></i>
    <span>Computador actualizado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertExito').remove()"></button>
</div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<?php
$placaSolo = preg_replace('/^118-/', '', $eq['placa']);
$imgSrcResumen = (!empty($eq['imagen']) && file_exists(__DIR__ . '/../../' . $eq['imagen']))
    ? BASE_URL . htmlspecialchars($eq['imagen'])
    : BASE_URL . 'assets/img/laptop.png';
?>

<form id="formEditar" method="POST" action="" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<div class="crear-layout">

    <!-- ===== COLUMNA IZQUIERDA: FORMULARIO ===== -->
    <div class="crear-form">

        <!-- SECCIÓN 1: Información básica -->
        <div class="seccion-card" id="sec1">
            <div class="seccion-header">
                <div class="seccion-num">1</div>
                <h2>Información básica</h2>
            </div>
            <div class="seccion-body">
                <!-- Foto del equipo -->
                <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--border)">
                    <div class="img-upload-zone" id="imgUploadZone" onclick="document.getElementById('f_imagen').click()" title="Haz clic para cambiar la foto">
                        <img id="imgPreviewEdit" src="<?= $imgSrcResumen ?>" alt="Foto equipo"
                             style="width:100%;height:100%;object-fit:cover;border-radius:8px;">
                    </div>
                    <div>
                        <div style="font-size:.83rem;font-weight:600;color:var(--text-dark)">Foto del equipo</div>
                        <div style="font-size:.75rem;color:var(--text-muted);margin:.2rem 0 .5rem">JPG, PNG, WebP · máx. 5 MB</div>
                        <button type="button" class="btn-outline-masti" style="font-size:.75rem;padding:.3rem .7rem" onclick="document.getElementById('f_imagen').click()">
                            <i class="bi bi-upload"></i> Cambiar foto
                        </button>
                        <?php if (!empty($eq['imagen'])): ?>
                        <div style="font-size:.7rem;color:var(--text-muted);margin-top:.3rem">
                            <i class="bi bi-check-circle text-success"></i> Foto guardada
                        </div>
                        <?php endif; ?>
                    </div>
                    <input type="file" id="f_imagen" name="imagen" accept="image/jpeg,image/png,image/gif,image/webp"
                           style="display:none" onchange="previewImagenEdit(this)">
                </div>
                <div class="row g-3">
                    <!-- Tipo -->
                    <div class="col-md-4">
                        <label class="form-label">Tipo de equipo <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-pc-display"></i>
                            <select name="tipo" id="f_tipo" class="form-select" required onchange="actualizarResumen()">
                                <?php foreach (['Torre','Portátil','Todo en Uno'] as $t): ?>
                                <option <?= $eq['tipo']===$t?'selected':'' ?>><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Marca -->
                    <div class="col-md-4">
                        <label class="form-label">Marca <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-tag"></i>
                            <select name="marca" id="f_marca" class="form-select" required onchange="actualizarResumen()">
                                <?php foreach (['HP','Dell','Lenovo','Acer','Asus','Apple','Samsung','Toshiba','MSI','Huawei','Otra'] as $m): ?>
                                <option <?= $eq['marca']===$m?'selected':'' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Modelo -->
                    <div class="col-md-4">
                        <label class="form-label">Modelo <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-box"></i>
                            <input type="text" name="modelo" id="f_modelo" class="form-control"
                                   value="<?= htmlspecialchars($eq['modelo']) ?>" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Serial -->
                    <div class="col-md-6">
                        <label class="form-label">Serial / Referencia <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-upc-scan"></i>
                            <input type="text" name="serial" id="f_serial" class="form-control"
                                   value="<?= htmlspecialchars($eq['serial']) ?>" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Placa -->
                    <div class="col-md-6">
                        <label class="form-label">No. de placa <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap placa-wrap">
                            <i class="bi bi-shield-check"></i>
                            <span class="placa-prefix">118-</span>
                            <input type="text" name="placa" id="f_placa" class="form-control input-placa placa-has-prefix"
                                   value="<?= htmlspecialchars($placaSolo) ?>"
                                   maxlength="5" required pattern="[0-9]{5}" inputmode="numeric"
                                   oninput="actualizarResumen()">
                        </div>
                        <small class="placa-feedback d-block mt-1"></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: Especificaciones técnicas -->
        <div class="seccion-card" id="sec2">
            <div class="seccion-header">
                <div class="seccion-num">2</div>
                <h2>Especificaciones técnicas</h2>
            </div>
            <div class="seccion-body">
                <div class="row g-3">
                    <!-- Procesador -->
                    <div class="col-12">
                        <label class="form-label">Procesador <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-cpu"></i>
                            <input type="text" name="procesador" id="f_procesador" class="form-control"
                                   value="<?= htmlspecialchars($eq['procesador'] ?? '') ?>" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- RAM -->
                    <div class="col-md-6">
                        <label class="form-label">Memoria RAM <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-memory"></i>
                            <select name="ram" id="f_ram" class="form-select" required onchange="actualizarResumen()">
                                <?php foreach (['2 GB','4 GB','8 GB','16 GB','32 GB','64 GB'] as $r): ?>
                                <option <?= $eq['ram']===$r?'selected':'' ?>><?= $r ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Almacenamiento -->
                    <div class="col-md-6">
                        <label class="form-label">Almacenamiento <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-device-hdd"></i>
                            <select name="almacenamiento" id="f_almacenamiento" class="form-select" required onchange="actualizarResumen()">
                                <?php foreach (['128 GB SSD','256 GB SSD','512 GB SSD','1 TB SSD','256 GB HDD','500 GB HDD','1 TB HDD','2 TB HDD'] as $a): ?>
                                <option <?= $eq['almacenamiento']===$a?'selected':'' ?>><?= $a ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Gráficos -->
                    <div class="col-md-6">
                        <label class="form-label">Gráficos</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-gpu-card"></i>
                            <input type="text" name="graficos" id="f_graficos" class="form-control"
                                   value="<?= htmlspecialchars($eq['graficos'] ?? '') ?>" placeholder="Ej. Intel Iris Xe" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Pantalla -->
                    <div class="col-md-6">
                        <label class="form-label">Pantalla</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-display"></i>
                            <input type="text" name="pantalla" id="f_pantalla" class="form-control"
                                   value="<?= htmlspecialchars($eq['pantalla'] ?? '') ?>" placeholder="Ej. 15.6'' FHD" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Conectividad -->
                    <div class="col-12">
                        <label class="form-label">Conectividad</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-wifi"></i>
                            <input type="text" name="conectividad" id="f_conectividad" class="form-control"
                                   value="<?= htmlspecialchars($eq['conectividad'] ?? '') ?>" placeholder="Ej. Wi-Fi 6, Bluetooth 5.1, USB-C" oninput="actualizarResumen()">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 3: Sistema y software -->
        <div class="seccion-card" id="sec2b">
            <div class="seccion-header">
                <div class="seccion-num">3</div>
                <h2>Sistema y software</h2>
            </div>
            <div class="seccion-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Sistema operativo</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-windows"></i>
                            <input type="text" name="sistema_operativo" id="f_sistema_operativo" class="form-control"
                                   value="<?= htmlspecialchars($eq['sistema_operativo'] ?? '') ?>" placeholder="Ej. Windows 11 Pro" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Versión</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-info-circle"></i>
                            <input type="text" name="so_version" id="f_so_version" class="form-control"
                                   value="<?= htmlspecialchars($eq['so_version'] ?? '') ?>" placeholder="Ej. 23H2" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Licencia</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-key"></i>
                            <input type="text" name="licencia" id="f_licencia" class="form-control"
                                   value="<?= htmlspecialchars($eq['licencia'] ?? '') ?>" placeholder="Ej. OEM, Educativa" oninput="actualizarResumen()">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 4: Estado y observaciones -->
        <div class="seccion-card" id="sec3">
            <div class="seccion-header">
                <div class="seccion-num">4</div>
                <h2>Estado y observaciones</h2>
            </div>
            <div class="seccion-body">
                <div class="row g-3">
                    <!-- Estado -->
                    <div class="col-md-5">
                        <label class="form-label">Estado <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-activity"></i>
                            <select name="estado" id="f_estado" class="form-select" required onchange="actualizarResumen()">
                                <?php foreach (['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'] as $e): ?>
                                <option <?= $eq['estado']===$e?'selected':'' ?>><?= $e ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Observaciones -->
                    <div class="col-12">
                        <label class="form-label">Observaciones</label>
                        <div class="textarea-wrap">
                            <i class="bi bi-chat-text"></i>
                            <textarea name="observaciones" id="f_observaciones" class="form-control" rows="3"
                                      maxlength="500" oninput="actualizarResumen(); contarCaracteres(this, 500)"><?= htmlspecialchars($eq['observaciones'] ?? '') ?></textarea>
                        </div>
                        <small class="text-muted char-counter" id="cc_obs">0/500</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 5: Evidencias del equipo -->
        <div class="seccion-card" id="sec4">
            <div class="seccion-header">
                <div class="seccion-num">5</div>
                <h2>Evidencias del equipo</h2>
            </div>
            <div class="seccion-body">
                <?php if ($evidencias): ?>
                <div class="evidencias-grid mb-3" id="evidenciasGrid">
                    <?php foreach ($evidencias as $ev): ?>
                    <div class="evidencia-item" data-id="<?= $ev['id'] ?>">
                        <img src="<?= BASE_URL . htmlspecialchars($ev['ruta']) ?>" alt="Evidencia">
                        <div class="evidencia-etiqueta"><?= htmlspecialchars($ev['etiqueta'] ?: 'Sin etiqueta') ?></div>
                        <label class="evidencia-del">
                            <input type="checkbox" name="eliminar_evidencia[]" value="<?= $ev['id'] ?>" onchange="marcarEliminarEvidencia(this)">
                            <i class="bi bi-trash"></i> Eliminar
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted" style="font-size:.83rem">Este equipo aún no tiene evidencias registradas.</p>
                <?php endif; ?>

                <div id="nuevasEvidencias"></div>
                <button type="button" class="btn-outline-masti" style="font-size:.8rem" onclick="agregarEvidencia()">
                    <i class="bi bi-plus-lg"></i> Agregar foto de evidencia
                </button>
            </div>
        </div>

        <!-- Botones -->
        <div class="form-actions">
            <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="btn-form-cancel">
                <i class="bi bi-x-lg"></i> Cancelar
            </a>
            <button type="submit" class="btn-form-save">
                <i class="bi bi-floppy"></i> Guardar cambios
            </button>
        </div>

    </div><!-- /.crear-form -->

    <!-- ===== COLUMNA DERECHA: RESUMEN ===== -->
    <aside class="crear-resumen" id="resumenPanel">
        <div class="resumen-header">
            <h3>Resumen del equipo</h3>
            <?php
            $clMap = ['Bueno'=>'badge-bueno','Regular'=>'badge-regular','Malo'=>'badge-malo',
                      'En mantenimiento'=>'badge-mantenimiento','Fuera de servicio'=>'badge-servicio'];
            $clEstado = $clMap[$eq['estado']] ?? 'badge-regular';
            ?>
            <span class="badge-estado <?= $clEstado ?>" id="r_estado_badge"><?= htmlspecialchars($eq['estado']) ?></span>
        </div>
        <div class="resumen-preview">
            <img id="r_img" src="<?= $imgSrcResumen ?>" alt="Computador"
                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22%3E%3Crect width=%2264%22 height=%2244%22 x=%220%22 y=%224%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3Crect width=%2248%22 height=%2232%22 x=%228%22 y=%229%22 rx=%222%22 fill=%22%2394a3b8%22/%3E%3Crect width=%2280%22 height=%228%22 x=%22-8%22 y=%2248%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3C/svg%3E'">
            <div class="resumen-codigo">
                <i class="bi bi-file-earmark-text" style="color:var(--blue-main)"></i>
                <span><?= htmlspecialchars($eq['placa']) ?></span>
            </div>
            <div class="mt-1">
                <span class="badge bg-light text-dark border" id="r_tipo_badge" style="font-size:.72rem"><?= htmlspecialchars($eq['tipo']) ?></span>
            </div>
            <div class="resumen-titulo" id="r_titulo"><?= htmlspecialchars($eq['marca'] . ' ' . $eq['modelo']) ?></div>
        </div>
        <div class="resumen-campos">
            <?php
            $campos = [
                ['icon'=>'bi-pc-display',    'label'=>'Tipo de equipo',    'id'=>'r_tipo',          'val'=>$eq['tipo']],
                ['icon'=>'bi-tag',           'label'=>'Marca / Modelo',    'id'=>'r_marca_modelo',  'val'=>$eq['marca'].' '.$eq['modelo']],
                ['icon'=>'bi-shield-check',  'label'=>'Placa',             'id'=>'r_placa',         'val'=>$eq['placa']],
                ['icon'=>'bi-upc-scan',      'label'=>'Serial',            'id'=>'r_serial',        'val'=>$eq['serial']],
                ['icon'=>'bi-cpu',           'label'=>'Procesador',        'id'=>'r_procesador',    'val'=>$eq['procesador'] ?? ''],
                ['icon'=>'bi-memory',        'label'=>'Memoria RAM',       'id'=>'r_ram',           'val'=>$eq['ram'] ?? ''],
                ['icon'=>'bi-device-hdd',    'label'=>'Almacenamiento',    'id'=>'r_almacenamiento','val'=>$eq['almacenamiento'] ?? ''],
                ['icon'=>'bi-gpu-card',      'label'=>'Gráficos',          'id'=>'r_graficos',      'val'=>$eq['graficos'] ?? ''],
                ['icon'=>'bi-display',       'label'=>'Pantalla',          'id'=>'r_pantalla',      'val'=>$eq['pantalla'] ?? ''],
                ['icon'=>'bi-wifi',          'label'=>'Conectividad',      'id'=>'r_conectividad',  'val'=>$eq['conectividad'] ?? ''],
                ['icon'=>'bi-windows',       'label'=>'Sistema operativo', 'id'=>'r_so',            'val'=>$eq['sistema_operativo'] ?? ''],
                ['icon'=>'bi-info-circle',   'label'=>'Versión de SO',     'id'=>'r_so_version',    'val'=>$eq['so_version'] ?? ''],
                ['icon'=>'bi-key',           'label'=>'Licencia',         'id'=>'r_licencia',       'val'=>$eq['licencia'] ?? ''],
                ['icon'=>'bi-activity',      'label'=>'Estado',            'id'=>'r_estado',        'val'=>$eq['estado']],
                ['icon'=>'bi-calendar3',     'label'=>'Fecha de registro', 'id'=>'r_fecha',         'val'=>date('d/m/Y H:i', strtotime($eq['fecha_registro']))],
                ['icon'=>'bi-chat-text',     'label'=>'Observaciones',     'id'=>'r_obs',           'val'=>$eq['observaciones'] ?? ''],
            ];
            foreach ($campos as $c):
            ?>
            <div class="resumen-fila">
                <i class="bi <?= $c['icon'] ?>"></i>
                <span class="rk"><?= $c['label'] ?>:</span>
                <span class="rv <?= $c['val']?'':'pendiente' ?>" id="<?= $c['id'] ?>">
                    <?= $c['val'] ? htmlspecialchars($c['val']) : 'Pendiente de completar' ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </aside>

</div><!-- /.crear-layout -->
</form>

<style>
/* ── LAYOUT (igual que crear.php) ────────────── */
.crear-layout { display:flex; gap:1.5rem; align-items:flex-start; }
.crear-form   { flex:1; min-width:0; display:flex; flex-direction:column; gap:1.1rem; }
.crear-resumen {
    width:320px; min-width:280px;
    background:var(--white); border:1px solid var(--border);
    border-radius:12px; overflow:hidden;
    position:sticky; top:80px;
}
.seccion-card { background:var(--white); border:1px solid var(--border); border-radius:12px; overflow:hidden; }
.seccion-header {
    display:flex; align-items:center; gap:.75rem;
    padding:.875rem 1.25rem; border-bottom:1px solid var(--border); background:#FAFBFE;
}
.seccion-header h2 { font-size:.95rem; font-weight:600; margin:0; }
.seccion-num {
    width:28px; height:28px; border-radius:50%;
    background:var(--blue-main); color:#fff;
    font-size:.8rem; font-weight:700;
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.seccion-body { padding:1.25rem; }
.input-icon-wrap { position:relative; }
.input-icon-wrap > i {
    position:absolute; left:.75rem; top:50%; transform:translateY(-50%);
    color:var(--text-muted); font-size:.9rem; pointer-events:none; z-index:1;
}
.input-icon-wrap .form-control,
.input-icon-wrap .form-select { padding-left:2.2rem; }
.textarea-wrap { position:relative; }
.textarea-wrap > i { position:absolute; left:.75rem; top:.75rem; color:var(--text-muted); pointer-events:none; z-index:1; }
.textarea-wrap textarea { padding-left:2.2rem; }
.placa-wrap { display:flex; align-items:center; }
.placa-wrap > i { position:absolute; left:.75rem; z-index:2; color:var(--text-muted); pointer-events:none; }
.placa-prefix {
    position:absolute; left:2.1rem; font-weight:700; font-size:.83rem;
    color:var(--blue-main); pointer-events:none; z-index:2; background:transparent;
    top:50%; transform:translateY(-50%);
}
.placa-has-prefix { padding-left:4.1rem !important; font-family:monospace; }
.img-upload-zone {
    width:90px; height:80px; border:2px dashed var(--border); border-radius:10px;
    cursor:pointer; transition:border-color .15s, background .15s;
    background:#FAFBFE; overflow:hidden;
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.img-upload-zone:hover { border-color:var(--blue-main); background:#F0FDF4; }
.form-actions { display:flex; align-items:center; gap:.75rem; padding:1rem 0; flex-wrap:wrap; }
.btn-form-cancel {
    display:inline-flex; align-items:center; gap:.4rem;
    padding:.5rem 1rem; border-radius:7px; border:1px solid var(--border);
    background:#fff; color:var(--text-muted); font-size:.83rem; cursor:pointer; text-decoration:none;
}
.btn-form-cancel:hover { background:#f0f4f8; color:var(--text-dark); }
.btn-form-save {
    display:inline-flex; align-items:center; gap:.4rem;
    padding:.5rem 1.25rem; border-radius:7px; border:none;
    background:var(--blue-main); color:#fff; font-size:.83rem; font-weight:500;
    cursor:pointer; margin-left:auto;
}
.btn-form-save:hover { background:var(--blue-dark); }
.resumen-header {
    display:flex; align-items:center; justify-content:space-between;
    padding:.875rem 1rem; border-bottom:1px solid var(--border); background:#FAFBFE;
}
.resumen-header h3 { font-size:.9rem; font-weight:600; margin:0; }
.resumen-preview {
    padding:1rem; text-align:center; border-bottom:1px solid var(--border); background:#FAFBFE;
}
.resumen-preview img { max-width:100px; max-height:80px; object-fit:cover; border-radius:6px; }
.resumen-codigo { display:flex; align-items:center; justify-content:center; gap:.4rem; margin-top:.5rem; font-weight:700; font-size:.95rem; }
.resumen-titulo { font-weight:600; font-size:.88rem; color:var(--text-dark); margin-top:.35rem; }
.resumen-campos { padding:.75rem 1rem; }
.resumen-fila { display:flex; align-items:flex-start; gap:.5rem; margin-bottom:.55rem; font-size:.79rem; }
.resumen-fila i { color:var(--text-muted); flex-shrink:0; margin-top:2px; font-size:.85rem; }
.rk { color:var(--text-muted); min-width:105px; flex-shrink:0; }
.rv { color:var(--text-dark); font-weight:500; word-break:break-word; }
.rv.pendiente { color:var(--text-muted); font-weight:400; font-style:italic; }
@media (max-width:1024px) {
    .crear-layout { flex-direction:column; }
    .crear-resumen { width:100%; min-width:0; position:static; }
}
.evidencias-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:.75rem; }
.evidencia-item { border:1px solid var(--border); border-radius:8px; overflow:hidden; background:#FAFBFE; }
.evidencia-item img { width:100%; height:90px; object-fit:cover; display:block; }
.evidencia-etiqueta { font-size:.72rem; padding:.3rem .5rem 0; color:var(--text-dark); font-weight:500; }
.evidencia-del { display:flex; align-items:center; gap:.3rem; font-size:.72rem; color:#dc3545; padding:.3rem .5rem .5rem; cursor:pointer; }
.evidencia-del input { margin:0; }
.evidencia-item.marcada-eliminar { opacity:.45; }
.nueva-evidencia-row { display:flex; gap:.5rem; align-items:center; margin-bottom:.6rem; }
.nueva-evidencia-row input[type="text"] { flex:1; }
.nueva-evidencia-row .btn-quitar-ev { border:none; background:none; color:#dc3545; cursor:pointer; font-size:1rem; }
</style>

<script>
const PENDIENTE = '<span class="rv pendiente">Pendiente de completar</span>';

function v(id) { const el = document.getElementById(id); return el ? el.value.trim() : ''; }

function setR(id, valor) {
    const el = document.getElementById(id);
    if (!el) return;
    if (valor) { el.className = 'rv'; el.textContent = valor; }
    else { el.innerHTML = PENDIENTE; el.className = 'rv pendiente'; }
}

function actualizarResumen() {
    const tipo  = v('f_tipo'), marca = v('f_marca'), modelo = v('f_modelo');
    const serial= v('f_serial'), placa = v('f_placa');
    const proc  = v('f_procesador'), ram = v('f_ram'), alma = v('f_almacenamiento');
    const graf  = v('f_graficos'), pant = v('f_pantalla'), conn = v('f_conectividad');
    const so    = v('f_sistema_operativo'), soVer = v('f_so_version'), lic = v('f_licencia');
    const estado= v('f_estado'), obs = v('f_observaciones');

    document.getElementById('r_titulo').textContent = (marca && modelo) ? marca + ' ' + modelo : 'Pendiente de completar';
    const tipoBadge = document.getElementById('r_tipo_badge');
    if (tipoBadge) tipoBadge.textContent = tipo || '—';

    const estadoBadge = document.getElementById('r_estado_badge');
    if (estadoBadge && estado) {
        const clMap = {'Bueno':'badge-bueno','Regular':'badge-regular','Malo':'badge-malo',
                       'En mantenimiento':'badge-mantenimiento','Fuera de servicio':'badge-servicio'};
        estadoBadge.className = 'badge-estado ' + (clMap[estado] || 'badge-regular');
        estadoBadge.textContent = estado;
    }

    setR('r_tipo',          tipo);
    setR('r_marca_modelo',  (marca && modelo) ? marca + ' ' + modelo : (marca || modelo || ''));
    setR('r_placa',         placa ? '118-' + placa : '');
    setR('r_serial',        serial);
    setR('r_procesador',    proc);
    setR('r_ram',           ram);
    setR('r_almacenamiento',alma);
    setR('r_graficos',      graf);
    setR('r_pantalla',      pant);
    setR('r_conectividad',  conn);
    setR('r_so',            so);
    setR('r_so_version',    soVer);
    setR('r_licencia',      lic);
    setR('r_estado',        estado);
    setR('r_obs',           obs);
}

let _evCount = 0;
function agregarEvidencia() {
    const cont = document.getElementById('nuevasEvidencias');
    const idx = _evCount++;
    const row = document.createElement('div');
    row.className = 'nueva-evidencia-row';
    row.innerHTML =
        '<input type="file" name="evidencias[]" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control" style="flex:1">' +
        '<input type="text" name="evidencia_etiqueta[]" class="form-control" placeholder="Etiqueta (ej. Vista superior)">' +
        '<button type="button" class="btn-quitar-ev" onclick="this.parentElement.remove()"><i class="bi bi-x-circle"></i></button>';
    cont.appendChild(row);
}

function marcarEliminarEvidencia(checkbox) {
    const item = checkbox.closest('.evidencia-item');
    if (item) item.classList.toggle('marcada-eliminar', checkbox.checked);
}

function previewImagenEdit(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('imgPreviewEdit');
        const rImg = document.getElementById('r_img');
        if (prev) prev.src = e.target.result;
        if (rImg) { rImg.src = e.target.result; rImg.style.cssText = 'max-width:100px;max-height:80px;object-fit:cover;border-radius:6px'; }
    };
    reader.readAsDataURL(file);
}

function contarCaracteres(el, max) {
    const cc = document.getElementById('cc_obs');
    if (cc) cc.textContent = el.value.length + '/' + max;
}

document.addEventListener('DOMContentLoaded', () => {
    actualizarResumen();
    const obs = document.getElementById('f_observaciones');
    if (obs) contarCaracteres(obs, 500);
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
