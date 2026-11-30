<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/entradas/index.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM entradas WHERE id = ?');
$stmt->execute([$id]);
$en = $stmt->fetch();
if (!$en) { header('Location: ' . BASE_URL . 'modulos/entradas/index.php'); exit; }

$errores = [];
$exito   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $tipo         = trim($_POST['tipo']          ?? '');
        $marca        = trim($_POST['marca']         ?? '');
        $modelo       = trim($_POST['modelo']        ?? '');
        $serial       = trim($_POST['serial']        ?? '');
        $placaRaw     = trim($_POST['placa']         ?? '');
        $placa        = str_starts_with($placaRaw, '118-') ? $placaRaw : '118-' . $placaRaw;
        $dependencia  = trim($_POST['dependencia']   ?? '');
        $quienEntrega = trim($_POST['quien_entrega'] ?? '');
        $cargo        = trim($_POST['cargo']         ?? '');
        $contacto     = trim($_POST['contacto']      ?? '');
        $motivo       = trim($_POST['motivo']        ?? '');
        $accPost      = is_array($_POST['accesorios'] ?? null) ? $_POST['accesorios'] : [];
        $accesoriosList2 = ['Cargador','Mouse','Teclado','Maletín','Cable de poder','Otros'];
        $accSel       = array_values(array_intersect($accPost, $accesoriosList2));
        $accesorios   = implode(', ', $accSel);
        $observaciones = trim($_POST['observaciones'] ?? '');
        $estado       = trim($_POST['estado']        ?? '');

        $tiposValidos  = ['Torre','Portátil','Todo en Uno'];
        $estadosValidos= ['Pendiente','En revisión','Recibido','Entregado'];

        if (!in_array($tipo,   $tiposValidos,  true)) $errores[] = 'Tipo de equipo inválido.';
        if ($marca        === '') $errores[] = 'La marca es obligatoria.';
        if ($modelo       === '') $errores[] = 'El modelo es obligatorio.';
        if ($serial       === '') $errores[] = 'El serial es obligatorio.';
        if (!preg_match('/^118-[0-9]{5}$/', $placa)) $errores[] = 'La placa debe tener el formato 118-00000.';
        if ($dependencia  === '') $errores[] = 'La dependencia es obligatoria.';
        if ($quienEntrega === '') $errores[] = 'El nombre de quien entrega es obligatorio.';
        if ($motivo       === '') $errores[] = 'El motivo de ingreso es obligatorio.';
        if (!in_array($estado, $estadosValidos, true)) $errores[] = 'Estado inválido.';

        if (empty($errores)) {
            $upd = $pdo->prepare(
                'UPDATE entradas SET tipo=?,marca=?,modelo=?,serial=?,placa=?,
                 dependencia=?,quien_entrega=?,cargo=?,contacto=?,
                 motivo=?,accesorios=?,observaciones=?,estado=? WHERE id=?'
            );
            $upd->execute([$tipo,$marca,$modelo,$serial,$placa,
                           $dependencia,$quienEntrega,$cargo,$contacto,
                           $motivo,$accesorios,$observaciones,$estado,$id]);
            registrarMovimiento('entradas', $id, 'EDITAR', "Entrada {$en['codigo']} actualizada – estado: {$estado}");
            header('Location: ' . BASE_URL . 'modulos/entradas/index.php?msg=editado');
            exit;
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tituloPagina = 'Editar entrada – MASTI';
$moduloActivo = 'entradas';

$dependenciasList = [
    'Administración','Almacén','Biblioteca','Bienestar Universitario',
    'Departamento de Sistemas','Dirección Académica','Facultad de Ciencias Económicas',
    'Facultad de Ciencias Naturales','Facultad de Ingeniería',
    'Oficina de Gestión Informática','Planeación','Rectoría',
    'Registros y Control','Talento Humano','Tesorería',
    'Vicerrectoría Académica','Vicerrectoría Administrativa',
];

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/entradas/index.php">Entradas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Editar entrada</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar entrada
            <small class="text-muted fw-normal" style="font-size:.75rem"><?= htmlspecialchars($en['codigo']) ?></small>
        </h1>
        <p>Actualiza la información del ingreso registrado.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="btn-outline-masti">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<div class="table-section p-4" style="width:100%">
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <!-- Sección 1: Equipo -->
        <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
            <i class="bi bi-pc-display me-1"></i> Identificación del equipo
        </h5>
        <div class="row g-3 mb-4">
            <?php if (!empty($en['ticket_numero'])): ?>
            <div class="col-md-4">
                <label class="form-label">Ticket</label>
                <input type="text" class="form-control form-control-sm" value="#<?= htmlspecialchars($en['ticket_numero']) ?>" readonly
                       style="background:#F8FAFC;font-weight:600;color:var(--blue-main)">
            </div>
            <?php endif; ?>
            <div class="col-md-4">
                <label class="form-label">Tipo <span class="text-danger">*</span></label>
                <select name="tipo" class="form-select form-select-sm" required>
                    <?php foreach (['Torre','Portátil','Todo en Uno'] as $t): ?>
                    <option <?= $en['tipo']===$t?'selected':'' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Marca <span class="text-danger">*</span></label>
                <select name="marca" class="form-select form-select-sm" required>
                    <?php foreach (['HP','Dell','Lenovo','Acer','Asus','Apple','Samsung','Toshiba','MSI','Huawei','Otra'] as $m): ?>
                    <option <?= $en['marca']===$m?'selected':'' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Modelo <span class="text-danger">*</span></label>
                <input type="text" name="modelo" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($en['modelo']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Serial <span class="text-danger">*</span></label>
                <input type="text" name="serial" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($en['serial']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Placa <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text fw-bold">118-</span>
                    <input type="text" name="placa" class="form-control input-placa"
                           value="<?= htmlspecialchars(preg_replace('/^118-/', '', $en['placa'])) ?>"
                           maxlength="5" required pattern="[0-9]{5}" inputmode="numeric"
                           title="Ingresa 5 dígitos. Ej: 00123">
                </div>
                <small class="placa-feedback d-block mt-1"></small>
            </div>
        </div>

        <!-- Sección 2: Remitente -->
        <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
            <i class="bi bi-person-lines-fill me-1"></i> Datos del remitente
        </h5>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Dependencia <span class="text-danger">*</span></label>
                <select name="dependencia" class="form-select form-select-sm" required>
                    <?php foreach ($dependenciasList as $dep): ?>
                    <option value="<?= htmlspecialchars($dep) ?>" <?= $en['dependencia']===$dep?'selected':'' ?>><?= htmlspecialchars($dep) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Quien entrega <span class="text-danger">*</span></label>
                <input type="text" name="quien_entrega" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($en['quien_entrega']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Cargo</label>
                <input type="text" name="cargo" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($en['cargo'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contacto</label>
                <input type="text" name="contacto" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($en['contacto'] ?? '') ?>">
            </div>
        </div>

        <!-- Sección 3: Detalles -->
        <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
            <i class="bi bi-clipboard-check me-1"></i> Detalles del ingreso
        </h5>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Motivo de ingreso <span class="text-danger">*</span></label>
                <textarea name="motivo" class="form-control form-control-sm" rows="2" required><?= htmlspecialchars($en['motivo']) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Accesorios</label>
                <?php
                $accListE = ['Cargador','Mouse','Teclado','Maletín','Cable de poder','Otros'];
                $accActivos = array_map('trim', explode(',', $en['accesorios'] ?? ''));
                ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.4rem">
                  <?php foreach ($accListE as $acc): ?>
                  <label style="display:flex;align-items:center;gap:.4rem;padding:.4rem .6rem;border:1.5px solid var(--border);border-radius:7px;cursor:pointer;font-size:.82rem;<?= in_array($acc,$accActivos,true)?'border-color:var(--blue-main);background:rgba(37,99,235,.06)':'' ?>">
                    <input type="checkbox" name="accesorios[]" value="<?= htmlspecialchars($acc) ?>"
                           <?= in_array($acc,$accActivos,true)?'checked':'' ?>
                           style="accent-color:var(--blue-main)">
                    <?= htmlspecialchars($acc) ?>
                  </label>
                  <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Observaciones</label>
                <textarea name="observaciones" class="form-control form-control-sm" rows="2"
                          placeholder="Ingrese observaciones adicionales..."><?= htmlspecialchars($en['observaciones'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Estado <span class="text-danger">*</span></label>
                <select name="estado" class="form-select form-select-sm" required>
                    <?php foreach (['Pendiente','En revisión','Recibido','Entregado'] as $e): ?>
                    <option value="<?= $e ?>" <?= $en['estado']===$e?'selected':'' ?>><?= $e ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="btn-outline-masti">
                <i class="bi bi-x"></i> Cancelar
            </a>
            <button type="submit" class="btn-primary-masti">
                <i class="bi bi-floppy"></i> Guardar cambios
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
