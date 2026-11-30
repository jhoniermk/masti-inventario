<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Editar Prestamo – MASTI';
$moduloActivo = 'prestamos';

$pdo = getPDO();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'modulos/prestamos/index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.id, p.computador_id, p.codigo, p.tipo,
            p.dependencia_origen, p.dependencia_destino,
            p.persona_entrega, p.persona_recibe,
            p.fecha_prestamo, p.fecha_devolucion_prev, p.fecha_devolucion_real,
            p.estado_inicial, p.accesorios, p.observaciones, p.estado,
            c.serial, c.placa, c.tipo AS equipo_tipo, c.marca, c.modelo
     FROM prestamos p
     JOIN computadores c ON c.id = p.computador_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$prest = $stmt->fetch();

if (!$prest) {
    header('Location: ' . BASE_URL . 'modulos/prestamos/index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        $errores[] = 'Token de seguridad invalido.';
    } else {
        $tipo              = trim($_POST['tipo']                 ?? '');
        $dependenciaOrig   = trim($_POST['dependencia_origen']   ?? '');
        $dependenciaDest   = trim($_POST['dependencia_destino']  ?? '');
        $personaEntrega    = trim($_POST['persona_entrega']      ?? '');
        $personaRecibe     = trim($_POST['persona_recibe']       ?? '');
        $fechaPrestamo     = trim($_POST['fecha_prestamo']       ?? '');
        $fechaDevPrev      = trim($_POST['fecha_devolucion_prev']?? '');
        $fechaDevReal      = trim($_POST['fecha_devolucion_real']?? '');
        $estadoInicial     = trim($_POST['estado_inicial']       ?? '');
        $accesorios        = trim($_POST['accesorios']           ?? '');
        $observaciones     = trim($_POST['observaciones']        ?? '');
        $estado            = trim($_POST['estado']               ?? '');

        if (!in_array($tipo, ['Entregado','Recibido']))          $errores[] = 'Tipo invalido.';
        if ($personaRecibe === '')   $errores[] = 'La persona que recibe es obligatoria.';
        if ($fechaPrestamo === '')   $errores[] = 'La fecha de prestamo es obligatoria.';
        if (!in_array($estadoInicial, ['Bueno','Regular','Malo']))  $errores[] = 'Estado inicial invalido.';
        if (!in_array($estado, ['Activo','Devuelto','Vencido']))     $errores[] = 'Estado invalido.';

        if (empty($errores)) {
            $upd = $pdo->prepare(
                'UPDATE prestamos SET
                    tipo = ?, dependencia_origen = ?, dependencia_destino = ?,
                    persona_entrega = ?, persona_recibe = ?,
                    fecha_prestamo = ?, fecha_devolucion_prev = ?, fecha_devolucion_real = ?,
                    estado_inicial = ?, accesorios = ?, observaciones = ?, estado = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $tipo, $dependenciaOrig ?: null, $dependenciaDest ?: null,
                $personaEntrega ?: null, $personaRecibe,
                $fechaPrestamo, $fechaDevPrev ?: null, $fechaDevReal ?: null,
                $estadoInicial, $accesorios ?: null, $observaciones ?: null, $estado, $id,
            ]);
            $esDevolucion = ($estado === 'Devuelto' && ($prest['estado'] ?? '') !== 'Devuelto');
            registrarMovimiento('prestamos', (int)$id, 'EDITAR',
                'Préstamo ' . ($prest['codigo'] ?? $id) . ($esDevolucion ? ' devuelto' : " actualizado – estado: {$estado}"),
                $esDevolucion ? 'Devolucion' : null);
            header('Location: ' . BASE_URL . 'modulos/prestamos/index.php?msg=editado');
            exit;
        }

        $prest['tipo']                = $tipo;
        $prest['dependencia_origen']  = $dependenciaOrig;
        $prest['dependencia_destino'] = $dependenciaDest;
        $prest['persona_entrega']     = $personaEntrega;
        $prest['persona_recibe']      = $personaRecibe;
        $prest['fecha_prestamo']      = $fechaPrestamo;
        $prest['fecha_devolucion_prev']= $fechaDevPrev;
        $prest['fecha_devolucion_real']= $fechaDevReal;
        $prest['estado_inicial']      = $estadoInicial;
        $prest['accesorios']          = $accesorios;
        $prest['observaciones']       = $observaciones;
        $prest['estado']              = $estado;
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/prestamos/index.php">Prestamos</a></li>
        <li class="breadcrumb-item active">Editar prestamo</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar Prestamo</h1>
        <p>Codigo: <strong><?= htmlspecialchars($prest['codigo']) ?></strong></p>
    </div>
</div>

<!-- Bloque readonly del computador -->
<div class="form-section mb-3">
    <div class="form-section-title"><i class="bi bi-pc-display"></i> Computador vinculado</div>
    <div class="row g-2">
        <div class="col-sm-6 col-lg-3">
            <span class="text-muted" style="font-size:.78rem">Tipo</span>
            <div><?= htmlspecialchars($prest['equipo_tipo']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="text-muted" style="font-size:.78rem">Marca / Modelo</span>
            <div class="fw-semibold"><?= htmlspecialchars($prest['marca'] . ' ' . $prest['modelo']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="text-muted" style="font-size:.78rem">Placa</span>
            <div style="font-family:monospace"><?= htmlspecialchars($prest['placa']) ?></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <span class="text-muted" style="font-size:.78rem">Serial</span>
            <div style="font-family:monospace"><?= htmlspecialchars($prest['serial']) ?></div>
        </div>
    </div>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    <strong>Errores:</strong>
    <ul class="mb-0 mt-1"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

    <div class="form-section mb-3">
        <div class="form-section-title"><i class="bi bi-person-check"></i> Datos del prestamo</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Tipo de prestamo <span class="text-danger">*</span></label>
                <select class="form-select" name="tipo">
                    <option value="Entregado" <?= $prest['tipo']==='Entregado'?'selected':'' ?>>Entregado (sale de la oficina)</option>
                    <option value="Recibido"  <?= $prest['tipo']==='Recibido'?'selected':'' ?>>Recibido (entra a la oficina)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Estado inicial del equipo <span class="text-danger">*</span></label>
                <select class="form-select" name="estado_inicial">
                    <?php foreach (['Bueno','Regular','Malo'] as $ei): ?>
                    <option value="<?= $ei ?>" <?= $prest['estado_inicial']===$ei?'selected':'' ?>><?= $ei ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Dependencia origen</label>
                <input type="text" class="form-control" name="dependencia_origen" maxlength="120"
                       value="<?= htmlspecialchars($prest['dependencia_origen'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Dependencia destino</label>
                <input type="text" class="form-control" name="dependencia_destino" maxlength="120"
                       value="<?= htmlspecialchars($prest['dependencia_destino'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Persona que entrega</label>
                <input type="text" class="form-control" name="persona_entrega" maxlength="120"
                       value="<?= htmlspecialchars($prest['persona_entrega'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Persona que recibe / usa <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="persona_recibe" maxlength="120"
                       value="<?= htmlspecialchars($prest['persona_recibe']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Fecha de prestamo <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="fecha_prestamo"
                       value="<?= htmlspecialchars($prest['fecha_prestamo']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Fecha prevista devolucion</label>
                <input type="date" class="form-control" name="fecha_devolucion_prev"
                       value="<?= htmlspecialchars($prest['fecha_devolucion_prev'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Fecha real devolucion</label>
                <input type="date" class="form-control" name="fecha_devolucion_real"
                       value="<?= htmlspecialchars($prest['fecha_devolucion_real'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div class="form-section mb-3">
        <div class="form-section-title"><i class="bi bi-paperclip"></i> Detalle adicional</div>
        <div class="mb-3">
            <label class="form-label">Accesorios entregados</label>
            <input type="text" class="form-control" name="accesorios" maxlength="500"
                   value="<?= htmlspecialchars($prest['accesorios'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Estado <span class="text-danger">*</span></label>
            <select class="form-select" name="estado" required>
                <?php foreach (['Activo','Devuelto','Vencido'] as $est): ?>
                <option value="<?= $est ?>" <?= $prest['estado']===$est?'selected':'' ?>><?= $est ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Observaciones</label>
            <textarea class="form-control" name="observaciones" rows="3" maxlength="1000"
                      id="txtObs" oninput="cntObs.textContent=this.value.length"><?= htmlspecialchars($prest['observaciones'] ?? '') ?></textarea>
            <div class="form-text text-end"><span id="cntObs"><?= strlen($prest['observaciones'] ?? '') ?></span>/1000</div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn-primary-masti"><i class="bi bi-check-lg"></i> Guardar cambios</button>
        <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Cancelar</a>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
