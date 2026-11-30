<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Registrar Prestamo – MASTI';
$moduloActivo = 'prestamos';

$pdo = getPDO();

// ── Computador pre-seleccionado ─────────────────────────────────
$computadorId = (int)($_GET['computador_id'] ?? 0);
$computador   = null;

if ($computadorId > 0) {
    $stC = $pdo->prepare('SELECT id, serial, placa, tipo, marca, modelo, estado FROM computadores WHERE id = ?');
    $stC->execute([$computadorId]);
    $computador = $stC->fetch();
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
        $errores[] = 'Token de seguridad invalido.';
    } else {
        $postCompId         = (int)($_POST['computador_id']      ?? 0);
        $tipo               = trim($_POST['tipo']                 ?? 'Entregado');
        $dependenciaOrigen  = trim($_POST['dependencia_origen']   ?? '');
        $dependenciaDest    = trim($_POST['dependencia_destino']  ?? '');
        $personaEntrega     = trim($_POST['persona_entrega']      ?? '');
        $personaRecibe      = trim($_POST['persona_recibe']       ?? '');
        $fechaPrestamo      = trim($_POST['fecha_prestamo']       ?? '');
        $fechaDevPrev       = trim($_POST['fecha_devolucion_prev']?? '');
        $estadoInicial      = trim($_POST['estado_inicial']       ?? 'Bueno');
        $accesorios         = trim($_POST['accesorios']           ?? '');
        $observaciones      = trim($_POST['observaciones']        ?? '');
        $estado             = trim($_POST['estado']               ?? 'Activo');

        if ($postCompId <= 0)       $errores[] = 'Debe seleccionar un computador.';
        if (!in_array($tipo, ['Entregado','Recibido'])) $errores[] = 'Tipo invalido.';
        if ($personaRecibe === '')  $errores[] = 'La persona que recibe es obligatoria.';
        if ($fechaPrestamo === '')  $errores[] = 'La fecha de prestamo es obligatoria.';
        if (!in_array($estadoInicial, ['Bueno','Regular','Malo'])) $errores[] = 'Estado inicial invalido.';
        if (!in_array($estado, ['Activo','Devuelto','Vencido']))   $errores[] = 'Estado invalido.';

        if (empty($errores)) {
            // Auto-generar codigo PR-YYYY-NNN
            $year     = date('Y');
            $maxStmt  = $pdo->query("SELECT IFNULL(MAX(CAST(SUBSTRING(codigo, 9) AS UNSIGNED)), 0) FROM prestamos WHERE codigo LIKE 'PR-{$year}-%'");
            $maxNum   = (int)$maxStmt->fetchColumn();
            $codigo   = sprintf('PR-%d-%03d', $year, $maxNum + 1);

            try {
                $ins = $pdo->prepare(
                    'INSERT INTO prestamos
                     (computador_id, codigo, tipo, dependencia_origen, dependencia_destino,
                      persona_entrega, persona_recibe, fecha_prestamo, fecha_devolucion_prev,
                      estado_inicial, accesorios, observaciones, estado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $postCompId, $codigo, $tipo,
                    $dependenciaOrigen ?: null, $dependenciaDest ?: null,
                    $personaEntrega ?: null, $personaRecibe, $fechaPrestamo,
                    $fechaDevPrev ?: null, $estadoInicial,
                    $accesorios ?: null, $observaciones ?: null, $estado,
                ]);
                registrarMovimiento('prestamos', (int)$pdo->lastInsertId(), 'CREAR',
                    "Préstamo {$codigo} registrado – recibe: {$personaRecibe}");
                header('Location: ' . BASE_URL . 'modulos/prestamos/index.php?msg=creado');
                exit;
            } catch (PDOException $ex) {
                $errores[] = 'Error al guardar: ' . $ex->getMessage();
            }
        }
    }
}

// ── Computadores disponibles ────────────────────────────────────
$compLibres = $pdo->query(
    "SELECT c.id, c.tipo, c.marca, c.modelo, c.placa, c.serial
     FROM computadores c
     LEFT JOIN prestamos p ON p.computador_id = c.id AND p.estado = 'Activo'
     WHERE p.id IS NULL
     ORDER BY c.tipo, c.marca, c.modelo"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/prestamos/index.php">Prestamos</a></li>
        <li class="breadcrumb-item active">Registrar prestamo</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-arrow-left-right text-primary"></i> Registrar Prestamo</h1>
        <p>Complete los datos del prestamo del equipo.</p>
    </div>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    <strong>Por favor corrija los siguientes errores:</strong>
    <ul class="mb-0 mt-1"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Columna formulario -->
    <div class="col-lg-7">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="computador_id" id="fldCompId" value="<?= $computadorId ?: '' ?>">

            <!-- Seccion 1: Computador -->
            <div class="form-section mb-3">
                <div class="form-section-title"><i class="bi bi-pc-display"></i> Computador a prestar</div>
                <?php if ($computador): ?>
                <div class="alert alert-info d-flex align-items-center gap-2 mb-0" style="font-size:.85rem">
                    <i class="bi bi-info-circle-fill"></i>
                    Registrando prestamo para: <strong><?= htmlspecialchars($computador['marca'] . ' ' . $computador['modelo']) ?></strong>
                    — Placa <?= htmlspecialchars($computador['placa']) ?>
                </div>
                <?php else: ?>
                <div class="mb-0">
                    <label class="form-label">Seleccionar computador <span class="text-danger">*</span></label>
                    <select class="form-select" id="selectComp" onchange="onCompChange(this.value)" required>
                        <option value="">-- Seleccione un computador disponible --</option>
                        <?php foreach ($compLibres as $cl): ?>
                        <option value="<?= $cl['id'] ?>">
                            <?= htmlspecialchars($cl['tipo'] . ' – ' . $cl['marca'] . ' ' . $cl['modelo'] . ' (' . $cl['placa'] . ')') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($compLibres)): ?>
                    <div class="form-text text-warning"><i class="bi bi-exclamation-triangle"></i> Todos los computadores estan en prestamo activo.</div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Seccion 2: Tipo y personas -->
            <div class="form-section mb-3">
                <div class="form-section-title"><i class="bi bi-person-check"></i> Datos del prestamo</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Tipo de prestamo <span class="text-danger">*</span></label>
                        <select class="form-select" name="tipo" onchange="onTipoChange(this.value)">
                            <option value="Entregado" <?= ($_POST['tipo'] ?? 'Entregado')==='Entregado'?'selected':'' ?>>Entregado (sale de la oficina)</option>
                            <option value="Recibido"  <?= ($_POST['tipo'] ?? '')==='Recibido'?'selected':'' ?>>Recibido (entra a la oficina)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estado inicial del equipo <span class="text-danger">*</span></label>
                        <select class="form-select" name="estado_inicial">
                            <?php foreach (['Bueno','Regular','Malo'] as $ei): ?>
                            <option value="<?= $ei ?>" <?= ($_POST['estado_inicial'] ?? 'Bueno')===$ei?'selected':'' ?>><?= $ei ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6" id="grpDepOrigen">
                        <label class="form-label">Dependencia origen</label>
                        <input type="text" class="form-control" name="dependencia_origen" maxlength="120" id="fldDepOrigen"
                               value="<?= htmlspecialchars($_POST['dependencia_origen'] ?? 'Gestion Informatica') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Dependencia destino</label>
                        <input type="text" class="form-control" name="dependencia_destino" maxlength="120"
                               value="<?= htmlspecialchars($_POST['dependencia_destino'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Persona que entrega</label>
                        <input type="text" class="form-control" name="persona_entrega" maxlength="120"
                               value="<?= htmlspecialchars($_POST['persona_entrega'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Persona que recibe / usa <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="persona_recibe" maxlength="120"
                               value="<?= htmlspecialchars($_POST['persona_recibe'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Fecha de prestamo <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="fecha_prestamo"
                               value="<?= htmlspecialchars($_POST['fecha_prestamo'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Fecha prevista de devolucion</label>
                        <input type="date" class="form-control" name="fecha_devolucion_prev"
                               value="<?= htmlspecialchars($_POST['fecha_devolucion_prev'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- Seccion 3: Detalle -->
            <div class="form-section mb-3">
                <div class="form-section-title"><i class="bi bi-paperclip"></i> Detalle adicional</div>
                <div class="mb-3">
                    <label class="form-label">Accesorios entregados</label>
                    <input type="text" class="form-control" name="accesorios" maxlength="500"
                           value="<?= htmlspecialchars($_POST['accesorios'] ?? '') ?>"
                           placeholder="Ej: Cargador, Mouse, Maletín">
                </div>
                <div class="mb-3">
                    <label class="form-label">Estado del prestamo <span class="text-danger">*</span></label>
                    <select class="form-select" name="estado">
                        <?php foreach (['Activo','Devuelto','Vencido'] as $est): ?>
                        <option value="<?= $est ?>" <?= ($_POST['estado'] ?? 'Activo')===$est?'selected':'' ?>><?= $est ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Observaciones</label>
                    <textarea class="form-control" name="observaciones" rows="3" maxlength="1000"
                              id="txtObs" oninput="cntObs.textContent=this.value.length"><?= htmlspecialchars($_POST['observaciones'] ?? '') ?></textarea>
                    <div class="form-text text-end"><span id="cntObs"><?= strlen($_POST['observaciones'] ?? '') ?></span>/1000</div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn-primary-masti"><i class="bi bi-check-lg"></i> Registrar prestamo</button>
                <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Cancelar</a>
            </div>
        </form>
    </div>

    <!-- Panel info computador -->
    <div class="col-lg-5">
        <div id="compInfo" class="sticky-top" style="top:1rem">
            <?php if ($computador): ?>
            <div class="form-section">
                <div class="form-section-title"><i class="bi bi-info-circle"></i> Datos del computador</div>
                <div class="detail-fields">
                    <?php foreach ([
                        ['bi-pc-display','Tipo',   $computador['tipo']],
                        ['bi-buildings', 'Marca',  $computador['marca']],
                        ['bi-tag',       'Placa',  $computador['placa']],
                        ['bi-upc-scan',  'Serial', $computador['serial']],
                        ['bi-circle',    'Estado', $computador['estado']],
                    ] as [$ico, $k, $v]): ?>
                    <div class="detail-row"><i class="bi <?= $ico ?>"></i><span class="dk"><?= $k ?>:</span><span class="dv"><?= htmlspecialchars($v) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="form-section text-center text-muted py-4">
                <i class="bi bi-pc-display fs-2 d-block mb-2"></i>
                <p style="font-size:.85rem">Seleccione un computador para ver su informacion aqui.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function onCompChange(id) {
    document.getElementById('fldCompId').value = id;
    if (!id) {
        document.getElementById('compInfo').innerHTML =
            '<div class="form-section text-center text-muted py-4">' +
            '<i class="bi bi-pc-display fs-2 d-block mb-2"></i>' +
            '<p style="font-size:.85rem">Seleccione un computador para ver su informacion aqui.</p></div>';
        return;
    }
    fetch(`${BASE_URL}api/equipos.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(c => {
            if (c.error) return;
            const rows = [
                ['bi-pc-display','Tipo',   c.tipo],
                ['bi-buildings', 'Marca',  c.marca],
                ['bi-tag',       'Placa',  c.placa],
                ['bi-upc-scan',  'Serial', c.serial],
                ['bi-circle',    'Estado', c.estado],
            ].map(([ico,k,v]) => `<div class="detail-row"><i class="bi ${ico}"></i><span class="dk">${k}:</span><span class="dv">${esc(v)}</span></div>`).join('');
            document.getElementById('compInfo').innerHTML =
                `<div class="form-section"><div class="form-section-title"><i class="bi bi-info-circle"></i> Datos del computador</div><div class="detail-fields">${rows}</div></div>`;
        });
}

function onTipoChange(tipo) {
    const depOrigen = document.getElementById('fldDepOrigen');
    if (depOrigen) {
        depOrigen.value = tipo === 'Entregado' ? 'Gestion Informatica' : '';
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
