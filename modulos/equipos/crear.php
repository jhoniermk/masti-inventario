<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Agregar computador – MASTI';
$moduloActivo = 'equipos';

// Generar código provisional del equipo (EQ-AÑO-N)
$pdo   = getPDO();
$total = (int)$pdo->query('SELECT COUNT(*) FROM computadores')->fetchColumn();
$codigoAuto = 'EQ-' . date('Y') . '-' . str_pad($total + 1, 3, '0', STR_PAD_LEFT);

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
    }
}

function procesarEvidenciasEquipo(PDO $pdo, int $equipoId): void {
    if (empty($_FILES['evidencias'])) return;
    $nombres = $_FILES['evidencias']['name'];
    $etiquetas = $_POST['evidencia_etiqueta'] ?? [];
    $dir = __DIR__ . '/../../assets/img/equipos/evidencias/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $orden = 0;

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
        $orden++;
        $filename = $equipoId . '_' . $orden . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($tmp, $dir . $filename)) {
            $etiqueta = trim($etiquetas[$i] ?? '');
            $pdo->prepare('INSERT INTO computador_evidencias (computador_id, ruta, etiqueta, orden) VALUES (?,?,?,?)')
                ->execute([$equipoId, 'assets/img/equipos/evidencias/' . $filename, $etiqueta ?: null, $orden]);
        }
    }
}

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Manejar envío del formulario directamente
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $tipo           = trim($_POST['tipo']          ?? '');
        $marca          = trim($_POST['marca']         ?? '');
        $modelo         = trim($_POST['modelo']        ?? '');
        $serial         = trim($_POST['serial']        ?? '');
        $placaRaw       = trim($_POST['placa']         ?? '');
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
        $tiposV  = ['Torre','Portátil','Todo en Uno'];
        $estadosV= ['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'];

        if (!in_array($tipo, $tiposV))          $errorMsg = 'Tipo de computador inválido.';
        elseif ($marca === '')                  $errorMsg = 'La marca es obligatoria.';
        elseif ($modelo === '')                 $errorMsg = 'El modelo es obligatorio.';
        elseif ($serial === '')                 $errorMsg = 'El serial es obligatorio.';
        elseif (!preg_match('/^118-[0-9]{5}$/',$placa)) $errorMsg = 'La placa debe ser 118-XXXXX (5 dígitos).';
        elseif ($procesador === '')             $errorMsg = 'El procesador es obligatorio.';
        elseif ($ram === '')                    $errorMsg = 'La memoria RAM es obligatoria.';
        elseif ($almacenamiento === '')         $errorMsg = 'El almacenamiento es obligatorio.';
        elseif (!in_array($estado, $estadosV)) $errorMsg = 'Estado inválido.';
        else {
            // Verificar duplicados
            $dup = $pdo->prepare('SELECT id FROM computadores WHERE serial=? OR placa=?');
            $dup->execute([$serial, $placa]);
            if ($dup->fetch()) {
                $errorMsg = 'Ya existe un computador con ese serial o placa.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO computadores (tipo,marca,modelo,serial,placa,procesador,ram,almacenamiento,
                     graficos,pantalla,conectividad,sistema_operativo,so_version,licencia,estado,observaciones)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([$tipo,$marca,$modelo,$serial,$placa,$procesador,$ram,$almacenamiento,
                    $graficos,$pantalla,$conectividad,$sistemaOperativo,$soVersion,$licencia,$estado,$observaciones]);
                $nuevoId = (int)$pdo->lastInsertId();
                procesarImagenEquipo($pdo, $nuevoId);
                procesarEvidenciasEquipo($pdo, $nuevoId);
                registrarMovimiento('computadores', $nuevoId, 'CREAR', "Equipo {$marca} {$modelo} – placa {$placa}");

                // Redirigir con mensaje de éxito
                header('Location: ' . BASE_URL . 'modulos/equipos/index.php?msg=creado');
                exit;
            }
        }
    }
}

// Listas de opciones
$marcas         = ['HP','Dell','Lenovo','Acer','Asus','Apple','Samsung','Toshiba','MSI','Huawei','Otra'];
$rams           = ['2 GB','4 GB','8 GB','16 GB','32 GB','64 GB'];
$almacenamientos= ['128 GB SSD','256 GB SSD','512 GB SSD','1 TB SSD','256 GB HDD','500 GB HDD','1 TB HDD','2 TB HDD'];
$estados        = ['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'];

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/equipos/index.php">Equipos de la Oficina</a></li>
        <li class="breadcrumb-item active">Agregar computador</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-file-earmark-plus text-primary"></i> Agregar computador</h1>
        <p>Registrar un nuevo computador en el inventario de la oficina.</p>
    </div>
</div>

<?php if ($errorMsg): ?>
<div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <span><?= htmlspecialchars($errorMsg) ?></span>
</div>
<?php endif; ?>

<!-- Indicador de pasos -->
<div class="steps-bar mb-4">
    <div class="step active" data-step="1">
        <div class="step-circle">1</div>
        <div class="step-label">Información básica</div>
    </div>
    <div class="step-line"></div>
    <div class="step" data-step="2">
        <div class="step-circle">2</div>
        <div class="step-label">Especificaciones</div>
    </div>
    <div class="step-line"></div>
    <div class="step" data-step="3">
        <div class="step-circle">3</div>
        <div class="step-label">Estado y notas</div>
    </div>
</div>

<!-- Layout: formulario + resumen -->
<form id="formCrear" method="POST" action="" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<div class="crear-layout">

    <!-- ===== COLUMNA IZQUIERDA: FORMULARIO ===== -->
    <div class="crear-form">

        <!-- SECCIÓN 1 -->
        <div class="seccion-card" id="sec1">
            <div class="seccion-header">
                <div class="seccion-num">1</div>
                <h2>Información básica</h2>
            </div>
            <div class="seccion-body">
                <!-- Foto del equipo -->
                <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--border)">
                    <div class="img-upload-zone" id="imgUploadZone" onclick="document.getElementById('f_imagen').click()" title="Haz clic para subir una foto del equipo">
                        <img id="imgPreviewForm" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:8px;">
                        <div id="imgUploadPlaceholder" class="d-flex flex-column align-items-center justify-content-center gap-1 text-center">
                            <i class="bi bi-camera" style="font-size:1.6rem;color:var(--text-muted)"></i>
                            <span style="font-size:.68rem;color:var(--text-muted)">Foto del<br>equipo</span>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:.83rem;font-weight:600;color:var(--text-dark)">Foto del equipo</div>
                        <div style="font-size:.75rem;color:var(--text-muted);margin:.2rem 0 .5rem">Opcional · JPG, PNG, WebP · máx. 5 MB</div>
                        <button type="button" class="btn-outline-masti" style="font-size:.75rem;padding:.3rem .7rem" onclick="document.getElementById('f_imagen').click()">
                            <i class="bi bi-upload"></i> Subir foto
                        </button>
                    </div>
                    <input type="file" id="f_imagen" name="imagen" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="previewImagen(this)">
                </div>
                <div class="row g-3">
                    <!-- Tipo -->
                    <div class="col-md-4">
                        <label class="form-label">Tipo de equipo <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-pc-display"></i>
                            <select name="tipo" id="f_tipo" class="form-select" required onchange="actualizarResumen()">
                                <option value="">Seleccione el tipo</option>
                                <option>Torre</option>
                                <option>Portátil</option>
                                <option>Todo en Uno</option>
                            </select>
                        </div>
                    </div>
                    <!-- Marca -->
                    <div class="col-md-4">
                        <label class="form-label">Marca <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-tag"></i>
                            <select name="marca" id="f_marca" class="form-select" required onchange="actualizarResumen()">
                                <option value="">Seleccione la marca</option>
                                <?php foreach ($marcas as $m): ?>
                                <option><?= $m ?></option>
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
                                   placeholder="Seleccione el modelo" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Serial -->
                    <div class="col-md-6">
                        <label class="form-label">Serial / Referencia <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-upc-scan"></i>
                            <input type="text" name="serial" id="f_serial" class="form-control"
                                   placeholder="Ej: 5CD1234ABC" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Placa -->
                    <div class="col-md-6">
                        <label class="form-label">
                            No. de placa <span class="text-danger">*</span>
                            <button type="button" class="btn-help" title="Formato: 118-00000 (cinco dígitos después del guion)">
                                <i class="bi bi-question-circle"></i>
                            </button>
                        </label>
                        <div class="input-icon-wrap placa-wrap">
                            <i class="bi bi-shield-check"></i>
                            <span class="placa-prefix">118-</span>
                            <input type="text" name="placa" id="f_placa" class="form-control input-placa placa-has-prefix"
                                   placeholder="00000" maxlength="5" required
                                   pattern="[0-9]{5}" inputmode="numeric"
                                   oninput="actualizarResumen()">
                        </div>
                        <small class="placa-feedback d-block mt-1"></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2 -->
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
                                   placeholder="Ej: Intel Core i5-1135G7" required oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- RAM -->
                    <div class="col-md-6">
                        <label class="form-label">Memoria RAM <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-memory"></i>
                            <select name="ram" id="f_ram" class="form-select" required onchange="actualizarResumen()">
                                <option value="">Seleccionar...</option>
                                <?php foreach ($rams as $r): ?>
                                <option><?= $r ?></option>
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
                                <option value="">Seleccionar...</option>
                                <?php foreach ($almacenamientos as $a): ?>
                                <option><?= $a ?></option>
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
                                   placeholder="Ej. Intel Iris Xe" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Pantalla -->
                    <div class="col-md-6">
                        <label class="form-label">Pantalla</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-display"></i>
                            <input type="text" name="pantalla" id="f_pantalla" class="form-control"
                                   placeholder="Ej. 15.6'' FHD" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <!-- Conectividad -->
                    <div class="col-12">
                        <label class="form-label">Conectividad</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-wifi"></i>
                            <input type="text" name="conectividad" id="f_conectividad" class="form-control"
                                   placeholder="Ej. Wi-Fi 6, Bluetooth 5.1, USB-C" oninput="actualizarResumen()">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2b: Sistema y software -->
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
                                   placeholder="Ej. Windows 11 Pro" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Versión</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-info-circle"></i>
                            <input type="text" name="so_version" id="f_so_version" class="form-control"
                                   placeholder="Ej. 23H2" oninput="actualizarResumen()">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Licencia</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-key"></i>
                            <input type="text" name="licencia" id="f_licencia" class="form-control"
                                   placeholder="Ej. OEM, Educativa" oninput="actualizarResumen()">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 3 -->
        <div class="seccion-card" id="sec3">
            <div class="seccion-header">
                <div class="seccion-num">4</div>
                <h2>Estado y observaciones</h2>
            </div>
            <div class="seccion-body">
                <div class="row g-3">
                    <!-- Estado -->
                    <div class="col-md-5">
                        <label class="form-label">Estado de recepción <span class="text-danger">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-activity"></i>
                            <select name="estado" id="f_estado" class="form-select" required onchange="actualizarResumen()">
                                <option value="">Seleccione el estado</option>
                                <?php foreach ($estados as $e): ?>
                                <option><?= $e ?></option>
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
                                      placeholder="Ingrese observaciones adicionales..."
                                      maxlength="500" oninput="actualizarResumen(); contarCaracteres(this, 500)"></textarea>
                        </div>
                        <small class="text-muted char-counter" id="cc_obs">0/500</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 4: Evidencias del equipo -->
        <div class="seccion-card" id="sec4">
            <div class="seccion-header">
                <div class="seccion-num">5</div>
                <h2>Evidencias del equipo</h2>
            </div>
            <div class="seccion-body">
                <p class="text-muted" style="font-size:.8rem">Opcional: agrega fotos adicionales (teclado, puertos, etiqueta, etc.).</p>
                <div id="nuevasEvidencias"></div>
                <button type="button" class="btn-outline-masti" style="font-size:.8rem" onclick="agregarEvidencia()">
                    <i class="bi bi-plus-lg"></i> Agregar foto de evidencia
                </button>
            </div>
        </div>

        <!-- Botones de acción -->
        <div class="form-actions">
            <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="btn-form-cancel">
                <i class="bi bi-x-lg"></i> Cancelar
            </a>
            <button type="submit" name="accion" value="borrador" class="btn-form-draft">
                <i class="bi bi-floppy"></i> Guardar borrador
            </button>
            <button type="submit" name="accion" value="guardar" class="btn-form-save">
                <i class="bi bi-check-lg"></i> Guardar computador
            </button>
        </div>

    </div><!-- /.crear-form -->

    <!-- ===== COLUMNA DERECHA: RESUMEN ===== -->
    <aside class="crear-resumen" id="resumenPanel">
        <div class="resumen-header">
            <h3>Resumen del equipo</h3>
            <span class="badge-estado badge-regular" id="r_estado_badge">Pendiente</span>
        </div>

        <!-- Imagen y código -->
        <div class="resumen-preview">
            <img id="r_img" src="<?= BASE_URL ?>assets/img/laptop.png" alt="Computador"
                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22%3E%3Crect width=%2264%22 height=%2244%22 x=%220%22 y=%224%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3Crect width=%2248%22 height=%2232%22 x=%228%22 y=%229%22 rx=%222%22 fill=%22%2394a3b8%22/%3E%3Crect width=%2280%22 height=%228%22 x=%22-8%22 y=%2248%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3C/svg%3E'">
            <div class="resumen-codigo">
                <i class="bi bi-file-earmark-text" style="color:var(--blue-main)"></i>
                <span id="r_codigo"><?= $codigoAuto ?></span>
            </div>
            <div class="mt-1">
                <span class="badge bg-light text-dark border" id="r_tipo_badge" style="font-size:.72rem">—</span>
            </div>
            <div class="resumen-titulo" id="r_titulo">Pendiente de completar</div>
        </div>

        <!-- Campos del resumen -->
        <div class="resumen-campos">
            <?php
            $campos = [
                ['icon'=>'bi-pc-display',    'label'=>'Tipo de equipo',    'id'=>'r_tipo'],
                ['icon'=>'bi-tag',           'label'=>'Marca / Modelo',    'id'=>'r_marca_modelo'],
                ['icon'=>'bi-shield-check',  'label'=>'Placa',             'id'=>'r_placa'],
                ['icon'=>'bi-upc-scan',      'label'=>'Serial',            'id'=>'r_serial'],
                ['icon'=>'bi-cpu',           'label'=>'Procesador',        'id'=>'r_procesador'],
                ['icon'=>'bi-memory',        'label'=>'Memoria RAM',       'id'=>'r_ram'],
                ['icon'=>'bi-device-hdd',    'label'=>'Almacenamiento',    'id'=>'r_almacenamiento'],
                ['icon'=>'bi-gpu-card',      'label'=>'Gráficos',          'id'=>'r_graficos'],
                ['icon'=>'bi-display',       'label'=>'Pantalla',          'id'=>'r_pantalla'],
                ['icon'=>'bi-wifi',          'label'=>'Conectividad',      'id'=>'r_conectividad'],
                ['icon'=>'bi-windows',       'label'=>'Sistema operativo', 'id'=>'r_so'],
                ['icon'=>'bi-info-circle',   'label'=>'Versión de SO',     'id'=>'r_so_version'],
                ['icon'=>'bi-key',           'label'=>'Licencia',         'id'=>'r_licencia'],
                ['icon'=>'bi-activity',      'label'=>'Estado',            'id'=>'r_estado'],
                ['icon'=>'bi-calendar3',     'label'=>'Fecha de registro', 'id'=>'r_fecha'],
                ['icon'=>'bi-chat-text',     'label'=>'Observaciones',     'id'=>'r_obs'],
            ];
            foreach ($campos as $c):
            ?>
            <div class="resumen-fila">
                <i class="bi <?= $c['icon'] ?>"></i>
                <span class="rk"><?= $c['label'] ?>:</span>
                <span class="rv pendiente" id="<?= $c['id'] ?>">Pendiente de completar</span>
            </div>
            <?php endforeach; ?>
        </div>
    </aside>

</div><!-- /.crear-layout -->
</form>

<style>
/* ── IMAGE UPLOAD ZONE ──────────────────────── */
.img-upload-zone {
    width: 90px; height: 80px;
    border: 2px dashed var(--border);
    border-radius: 10px;
    cursor: pointer;
    transition: border-color .15s, background .15s;
    background: #FAFBFE;
    overflow: hidden;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.img-upload-zone:hover { border-color: var(--blue-main); background: #F0FDF4; }

/* ── STEPS BAR ─────────────────────────────── */
.steps-bar {
    display: flex;
    align-items: center;
    gap: 0;
}
.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: .25rem;
    min-width: 90px;
}
.step-circle {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #94a3b8;
    font-weight: 700;
    font-size: .85rem;
    display: flex; align-items: center; justify-content: center;
    transition: all .25s;
}
.step.active .step-circle,
.step.done .step-circle {
    background: var(--blue-main);
    color: #fff;
}
.step-label { font-size: .72rem; color: var(--text-muted); text-align:center; }
.step.active .step-label { color: var(--blue-main); font-weight:600; }
.step-line { flex: 1; height: 2px; background: #e2e8f0; margin-bottom: 18px; }
.step.done + .step-line { background: var(--blue-main); }

/* ── LAYOUT ─────────────────────────────────── */
.crear-layout {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
}
.crear-form  { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1.1rem; }
.crear-resumen {
    width: 320px;
    min-width: 280px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
    position: sticky;
    top: 80px;
}

/* ── SECTION CARDS ──────────────────────────── */
.seccion-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
}
.seccion-header {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .875rem 1.25rem;
    border-bottom: 1px solid var(--border);
    background: #FAFBFE;
}
.seccion-header h2 { font-size: .95rem; font-weight: 600; margin: 0; }
.seccion-num {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: var(--blue-main);
    color: #fff;
    font-size: .8rem;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.seccion-body { padding: 1.25rem; }

/* ── INPUT WITH ICON ────────────────────────── */
.input-icon-wrap {
    position: relative;
}
.input-icon-wrap > i {
    position: absolute;
    left: .75rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: .9rem;
    pointer-events: none;
    z-index: 1;
}
.input-icon-wrap .form-control,
.input-icon-wrap .form-select {
    padding-left: 2.2rem;
}
.textarea-wrap { position: relative; }
.textarea-wrap > i {
    position: absolute;
    left: .75rem; top: .75rem;
    color: var(--text-muted);
    pointer-events: none;
    z-index: 1;
}
.textarea-wrap textarea { padding-left: 2.2rem; }

/* ── PLACA FIELD ────────────────────────────── */
.placa-wrap { display: flex; align-items: center; }
.placa-wrap > i { position: absolute; left: .75rem; z-index:2; color:var(--text-muted); pointer-events:none; }
.placa-prefix {
    position: absolute;
    left: 2.1rem;
    font-weight: 700;
    font-size: .83rem;
    color: var(--blue-main);
    pointer-events: none;
    z-index: 2;
    background: transparent;
    line-height: 1;
    top: 50%;
    transform: translateY(-50%);
}
.placa-has-prefix { padding-left: 4.1rem !important; font-family: monospace; letter-spacing: .05em; }

/* ── HELP BUTTON ────────────────────────────── */
.btn-help {
    border: none; background: none; color: var(--text-muted);
    padding: 0 .25rem; font-size: .8rem; cursor: pointer;
    vertical-align: middle;
}
.btn-help:hover { color: var(--blue-main); }

/* ── FORM ACTIONS ───────────────────────────── */
.form-actions {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: 1rem 0;
    flex-wrap: wrap;
}
.btn-form-cancel {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .5rem 1rem; border-radius: 7px;
    border: 1px solid var(--border); background: #fff;
    color: var(--text-muted); font-size: .83rem;
    cursor: pointer; text-decoration: none;
    transition: all .15s;
}
.btn-form-cancel:hover { background: #f0f4f8; color: var(--text-dark); }
.btn-form-draft {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .5rem 1rem; border-radius: 7px;
    border: 1px solid var(--blue-main); background: #fff;
    color: var(--blue-main); font-size: .83rem;
    cursor: pointer; transition: all .15s;
}
.btn-form-draft:hover { background: #EBF3FF; }
.btn-form-save {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .5rem 1.25rem; border-radius: 7px;
    border: none; background: var(--blue-main);
    color: #fff; font-size: .83rem; font-weight: 500;
    cursor: pointer; transition: background .15s;
    margin-left: auto;
}
.btn-form-save:hover { background: var(--blue-dark); }

/* ── RESUMEN PANEL ──────────────────────────── */
.resumen-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: .875rem 1rem;
    border-bottom: 1px solid var(--border);
    background: #FAFBFE;
}
.resumen-header h3 { font-size: .9rem; font-weight: 600; margin: 0; }
.resumen-preview {
    padding: 1rem;
    text-align: center;
    border-bottom: 1px solid var(--border);
    background: #FAFBFE;
}
.resumen-preview img { max-width: 100px; opacity: .85; }
.resumen-codigo {
    display: flex; align-items: center; justify-content: center;
    gap: .4rem; margin-top: .5rem;
    font-weight: 700; font-size: .95rem; color: var(--text-dark);
}
.resumen-titulo {
    font-weight: 600; font-size: .88rem;
    color: var(--text-dark); margin-top: .35rem;
}
.resumen-campos { padding: .75rem 1rem; }
.resumen-fila {
    display: flex; align-items: flex-start; gap: .5rem;
    margin-bottom: .55rem; font-size: .79rem;
}
.resumen-fila i { color: var(--text-muted); flex-shrink: 0; margin-top: 2px; font-size: .85rem; }
.rk { color: var(--text-muted); min-width: 105px; flex-shrink: 0; }
.rv { color: var(--text-dark); font-weight: 500; word-break: break-word; }
.rv.pendiente { color: var(--text-muted); font-weight: 400; font-style: italic; }

@media (max-width: 1024px) {
    .crear-layout { flex-direction: column; }
    .crear-resumen { width: 100%; min-width: 0; position: static; }
}
.nueva-evidencia-row { display:flex; gap:.5rem; align-items:center; margin-bottom:.6rem; }
.nueva-evidencia-row input[type="text"] { flex:1; }
.nueva-evidencia-row .btn-quitar-ev { border:none; background:none; color:#dc3545; cursor:pointer; font-size:1rem; }
</style>

<script>
// ── Preview imagen seleccionada ───────────────
function previewImagen(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('imgPreviewForm');
        const ph   = document.getElementById('imgUploadPlaceholder');
        const rImg = document.getElementById('r_img');
        if (prev) { prev.src = e.target.result; prev.style.display = 'block'; }
        if (ph)   ph.style.display = 'none';
        if (rImg) { rImg.src = e.target.result; rImg.style.cssText = 'max-width:100px;border-radius:8px;object-fit:cover'; }
    };
    reader.readAsDataURL(file);
}

// ── Actualizar resumen en tiempo real ─────────
const PENDIENTE = '<span class="rv pendiente">Pendiente de completar</span>';
const hoy = new Date().toLocaleDateString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric'});

function v(id) {
    const el = document.getElementById(id);
    if (!el) return '';
    return el.value.trim();
}

function setR(id, valor) {
    const el = document.getElementById(id);
    if (!el) return;
    if (valor) {
        el.className = 'rv';
        el.textContent = valor;
    } else {
        el.innerHTML = PENDIENTE;
        el.className = 'rv pendiente';
    }
}

function actualizarResumen() {
    const tipo    = v('f_tipo');
    const marca   = v('f_marca');
    const modelo  = v('f_modelo');
    const serial  = v('f_serial');
    const placa   = v('f_placa');
    const proc    = v('f_procesador');
    const ram     = v('f_ram');
    const alma    = v('f_almacenamiento');
    const graf    = v('f_graficos');
    const pant    = v('f_pantalla');
    const conn    = v('f_conectividad');
    const so      = v('f_sistema_operativo');
    const soVer   = v('f_so_version');
    const lic     = v('f_licencia');
    const estado  = v('f_estado');
    const obs     = v('f_observaciones');

    // Título principal
    const tituloEl = document.getElementById('r_titulo');
    tituloEl.textContent = (marca && modelo) ? marca + ' ' + modelo : 'Pendiente de completar';

    // Tipo badge
    const tipoBadge = document.getElementById('r_tipo_badge');
    tipoBadge.textContent = tipo || '—';

    // Estado badge
    const estadoBadge = document.getElementById('r_estado_badge');
    if (estado) {
        const clMap = {'Bueno':'badge-bueno','Regular':'badge-regular','Malo':'badge-malo',
                       'En mantenimiento':'badge-mantenimiento','Fuera de servicio':'badge-servicio'};
        estadoBadge.className = 'badge-estado ' + (clMap[estado] || 'badge-regular');
        estadoBadge.textContent = estado;
    } else {
        estadoBadge.className = 'badge-estado badge-regular';
        estadoBadge.textContent = 'Pendiente';
    }

    // Cada campo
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
    setR('r_fecha',         hoy);
    setR('r_obs',           obs);

    // Actualizar pasos activos
    const paso = calcularPaso(tipo, marca, modelo, serial, placa, proc, ram, alma, estado);
    actualizarPasos(paso);

    // Validar placa en tiempo real
    const placaInput = document.getElementById('f_placa');
    if (placaInput) validarPlaca(placaInput);
}

function calcularPaso(tipo, marca, modelo, serial, placa, proc, ram, alma, estado) {
    if (!tipo || !marca || !modelo || !serial || !placa) return 1;
    if (!proc || !ram || !alma) return 2;
    return 3;
}

function actualizarPasos(pasoActual) {
    document.querySelectorAll('.step').forEach((s, i) => {
        const n = i + 1;
        s.classList.remove('active','done');
        if (n < pasoActual)      s.classList.add('done');
        else if (n === pasoActual) s.classList.add('active');
    });
    document.querySelectorAll('.step-line').forEach((l, i) => {
        l.style.background = (i + 1) < pasoActual ? 'var(--blue-main)' : '#e2e8f0';
    });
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

function contarCaracteres(el, max) {
    const id = 'cc_obs';
    const cc = document.getElementById(id);
    if (cc) cc.textContent = el.value.length + '/' + max;
}

// Inicializar
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('r_fecha').textContent = hoy;
    document.getElementById('r_fecha').className = 'rv';
    actualizarResumen();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
