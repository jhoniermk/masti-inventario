<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Editar Salida – MASTI';
$moduloActivo = 'salidas';

$pdo = getPDO();

// ── Cargar salida ───────────────────────────────────────────────
$id   = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'modulos/salidas/index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT s.id, s.entrada_id, s.dependencia_destino, s.persona_recibe,
            s.cargo_recibe, s.fecha_salida, s.diagnostico_rel,
            s.accesorios_entregados, s.observaciones, s.estado,
            e.codigo, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.dependencia, e.quien_entrega, e.cargo, e.contacto,
            e.motivo, e.accesorios, e.fecha_ingreso
     FROM salidas s
     JOIN entradas e ON e.id = s.entrada_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$sal = $stmt->fetch();

if (!$sal) {
    header('Location: ' . BASE_URL . 'modulos/salidas/index.php');
    exit;
}

// ── CSRF ────────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ── Manejo POST ─────────────────────────────────────────────────
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $dependenciaDestino   = trim($_POST['dependencia_destino']   ?? '');
        $personaRecibe        = trim($_POST['persona_recibe']        ?? '');
        $cargoRecibe          = trim($_POST['cargo_recibe']          ?? '');
        $fechaSalida          = trim($_POST['fecha_salida']          ?? '');
        $diagnosticoRel       = trim($_POST['diagnostico_rel']       ?? '');
        $accesoriosEntregados = trim($_POST['accesorios_entregados'] ?? '');
        $observaciones        = trim($_POST['observaciones']         ?? '');
        $estado               = trim($_POST['estado']                ?? '');

        if ($dependenciaDestino === '')  $errores[] = 'La dependencia destino es obligatoria.';
        if ($personaRecibe === '')       $errores[] = 'La persona que recibe es obligatoria.';
        if ($fechaSalida === '')         $errores[] = 'La fecha de salida es obligatoria.';
        if (!in_array($estado, ['Pendiente','Listo para entregar','Entregado'])) {
            $errores[] = 'Estado inválido.';
        }

        if (empty($errores)) {
            $upd = $pdo->prepare(
                'UPDATE salidas SET
                    dependencia_destino   = ?,
                    persona_recibe        = ?,
                    cargo_recibe          = ?,
                    fecha_salida          = ?,
                    diagnostico_rel       = ?,
                    accesorios_entregados = ?,
                    observaciones         = ?,
                    estado                = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $dependenciaDestino, $personaRecibe,
                $cargoRecibe ?: null, $fechaSalida,
                $diagnosticoRel ?: null, $accesoriosEntregados ?: null,
                $observaciones ?: null, $estado, $id,
            ]);
            registrarMovimiento('salidas', (int)$id, 'EDITAR', "Salida actualizada – estado: {$estado}");
            header('Location: ' . BASE_URL . 'modulos/salidas/index.php?msg=editado');
            exit;
        }

        // Repoblar $sal con valores del POST para mostrar en form
        $sal['dependencia_destino']   = $dependenciaDestino;
        $sal['persona_recibe']        = $personaRecibe;
        $sal['cargo_recibe']          = $cargoRecibe;
        $sal['fecha_salida']          = $fechaSalida;
        $sal['diagnostico_rel']       = $diagnosticoRel;
        $sal['accesorios_entregados'] = $accesoriosEntregados;
        $sal['observaciones']         = $observaciones;
        $sal['estado']                = $estado;
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/salidas/index.php">Salidas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Editar salida</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar Salida</h1>
        <p>Ticket: <strong><?= htmlspecialchars($sal['codigo']) ?></strong></p>
    </div>
</div>

<!-- Bloque readonly de la entrada -->
<div class="form-section mb-3">
    <div class="form-section-title"><i class="bi bi-ticket-detailed"></i> Información de la entrada</div>
    <div class="row g-2">
        <div class="col-sm-6 col-lg-3">
            <span class="detail-label text-muted" style="font-size:.78rem">Ticket</span>
            <div style="font-weight:600;color:var(--primary)"><?= htmlspecialchars($sal['codigo']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="detail-label text-muted" style="font-size:.78rem">Equipo</span>
            <div><?= htmlspecialchars($sal['tipo']) ?> — <?= htmlspecialchars($sal['marca']) ?> <?= htmlspecialchars($sal['modelo']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="detail-label text-muted" style="font-size:.78rem">Placa / Serial</span>
            <div style="font-family:monospace;font-size:.85rem"><?= htmlspecialchars($sal['placa']) ?> / <?= htmlspecialchars($sal['serial']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="detail-label text-muted" style="font-size:.78rem">Dependencia</span>
            <div><?= htmlspecialchars($sal['dependencia']) ?></div>
        </div>
    </div>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    <strong>Por favor corrija los siguientes errores:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errores as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

    <!-- Datos de entrega -->
    <div class="form-section mb-3">
        <div class="form-section-title"><i class="bi bi-person-check"></i> Datos de entrega</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Dependencia destino <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="dependencia_destino" maxlength="120"
                       value="<?= htmlspecialchars($sal['dependencia_destino']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Fecha de salida <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="fecha_salida"
                       value="<?= htmlspecialchars($sal['fecha_salida']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Persona que recibe <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="persona_recibe" maxlength="120"
                       value="<?= htmlspecialchars($sal['persona_recibe']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Cargo</label>
                <input type="text" class="form-control" name="cargo_recibe" maxlength="100"
                       value="<?= htmlspecialchars($sal['cargo_recibe'] ?? '') ?>">
            </div>
        </div>
    </div>

    <!-- Detalles técnicos -->
    <div class="form-section mb-3">
        <div class="form-section-title"><i class="bi bi-cpu"></i> Detalles de la entrega</div>

        <div class="mb-3">
            <label class="form-label">Diagnóstico relacionado</label>
            <input type="text" class="form-control" name="diagnostico_rel" maxlength="250"
                   value="<?= htmlspecialchars($sal['diagnostico_rel'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Accesorios entregados</label>
            <input type="text" class="form-control" name="accesorios_entregados" maxlength="500"
                   value="<?= htmlspecialchars($sal['accesorios_entregados'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Estado final <span class="text-danger">*</span></label>
            <select class="form-select" name="estado" required>
                <?php foreach (['Pendiente','Listo para entregar','Entregado'] as $est): ?>
                <option value="<?= $est ?>" <?= $sal['estado']===$est?'selected':'' ?>><?= $est ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Observaciones</label>
            <textarea class="form-control" name="observaciones" rows="3" maxlength="1000"
                      id="txtObs" oninput="cntObs.textContent=this.value.length"><?= htmlspecialchars($sal['observaciones'] ?? '') ?></textarea>
            <div class="form-text text-end"><span id="cntObs"><?= strlen($sal['observaciones'] ?? '') ?></span>/1000</div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn-primary-masti">
            <i class="bi bi-check-lg"></i> Guardar cambios
        </button>
        <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Cancelar
        </a>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
