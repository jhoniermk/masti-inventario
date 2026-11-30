<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php'); exit; }

// Cargar diagnóstico + datos de la entrada asociada
$stmt = $pdo->prepare(
    'SELECT d.*, e.codigo, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.dependencia, e.quien_entrega, e.motivo, e.fecha_ingreso
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$diag = $stmt->fetch();
if (!$diag) { header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php'); exit; }

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $diagTecnico   = trim($_POST['diagnostico_tecnico'] ?? '');
        $procedimiento = trim($_POST['procedimiento']       ?? '');
        $estado        = trim($_POST['estado']              ?? '');
        $fechaDiag     = trim($_POST['fecha_diagnostico']   ?? '');

        $estadosValidos = ['Pendiente','En diagnóstico','Finalizado','Con reparación'];
        if (!in_array($estado, $estadosValidos, true)) $errores[] = 'Estado inválido.';
        if ($fechaDiag !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDiag)) {
            $errores[] = 'Formato de fecha inválido.';
        }
        if ($fechaDiag === '') $fechaDiag = null;

        if (empty($errores)) {
            $upd = $pdo->prepare(
                'UPDATE diagnosticos SET diagnostico_tecnico=?, procedimiento=?, estado=?, fecha_diagnostico=?
                 WHERE id=?'
            );
            $upd->execute([$diagTecnico ?: null, $procedimiento ?: null, $estado, $fechaDiag, $id]);
            registrarMovimiento('diagnosticos', $id, 'EDITAR', "Diagnóstico {$diag['codigo']} actualizado – estado: {$estado}");
            header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php?msg=editado');
            exit;
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tituloPagina = 'Editar diagnóstico – MASTI';
$moduloActivo = 'diagnosticos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/diagnosticos/index.php">Diagnósticos Técnicos</a></li>
        <li class="breadcrumb-item active">Editar diagnóstico</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar diagnóstico
            <small class="text-muted fw-normal" style="font-size:.75rem"><?= htmlspecialchars($diag['codigo']) ?></small>
        </h1>
        <p>Actualiza el diagnóstico técnico del equipo ingresado.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti">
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

    <!-- Datos del equipo (solo lectura) -->
    <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
        <i class="bi bi-pc-display me-1"></i> Equipo asociado
    </h5>
    <div class="row g-2 mb-4">
        <div class="col-md-3"><small class="text-muted d-block">Ticket</small><strong><?= htmlspecialchars($diag['codigo']) ?></strong></div>
        <div class="col-md-3"><small class="text-muted d-block">Tipo</small><?= htmlspecialchars($diag['tipo']) ?></div>
        <div class="col-md-3"><small class="text-muted d-block">Marca</small><?= htmlspecialchars($diag['marca']) ?></div>
        <div class="col-md-3"><small class="text-muted d-block">Modelo</small><?= htmlspecialchars($diag['modelo']) ?></div>
        <div class="col-md-3"><small class="text-muted d-block">Serial</small><code><?= htmlspecialchars($diag['serial']) ?></code></div>
        <div class="col-md-3"><small class="text-muted d-block">Placa</small><code><?= htmlspecialchars($diag['placa']) ?></code></div>
        <div class="col-md-6"><small class="text-muted d-block">Dependencia</small><?= htmlspecialchars($diag['dependencia']) ?></div>
        <div class="col-12">
            <small class="text-muted d-block">Falla reportada</small>
            <em style="font-size:.85rem"><?= htmlspecialchars($diag['motivo']) ?></em>
        </div>
    </div>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
            <i class="bi bi-cpu me-1"></i> Diagnóstico técnico
        </h5>
        <div class="mb-4">
            <label class="form-label">Descripción del diagnóstico</label>
            <textarea name="diagnostico_tecnico" class="form-control" rows="6"
                      maxlength="1000"
                      placeholder="Describe la falla encontrada..."><?= htmlspecialchars($diag['diagnostico_tecnico'] ?? '') ?></textarea>
        </div>

        <h5 class="mb-3" style="color:var(--blue-main);font-size:.92rem;border-bottom:1px solid var(--border);padding-bottom:.5rem">
            <i class="bi bi-tools me-1"></i> Procedimiento y resultado
        </h5>
        <div class="mb-4">
            <label class="form-label">Procedimiento realizado</label>
            <textarea name="procedimiento" class="form-control" rows="6"
                      maxlength="1000"
                      placeholder="Acciones realizadas para solucionar la falla..."><?= htmlspecialchars($diag['procedimiento'] ?? '') ?></textarea>
        </div>

        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Estado <span class="text-danger">*</span></label>
                <select name="estado" class="form-select" required>
                    <?php foreach (['Pendiente','En diagnóstico','Finalizado','Con reparación'] as $est): ?>
                    <option value="<?= $est ?>" <?= $diag['estado']===$est?'selected':'' ?>><?= $est ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Fecha del diagnóstico</label>
                <input type="date" name="fecha_diagnostico" class="form-control"
                       value="<?= htmlspecialchars($diag['fecha_diagnostico'] ?? '') ?>">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti">
                <i class="bi bi-x"></i> Cancelar
            </a>
            <button type="submit" class="btn-primary-masti">
                <i class="bi bi-floppy"></i> Guardar cambios
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
