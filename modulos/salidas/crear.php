<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Registrar Salida – MASTI';
$moduloActivo = 'salidas';

$pdo = getPDO();

// ── Validar entrada_id si viene por GET ─────────────────────────
$entradaId = (int)($_GET['entrada_id'] ?? 0);
$entrada   = null;

if ($entradaId > 0) {
    $stE = $pdo->prepare(
        'SELECT e.id, e.codigo, e.tipo, e.marca, e.modelo, e.serial, e.placa,
                e.dependencia, e.quien_entrega, e.cargo, e.contacto,
                e.motivo, e.accesorios, e.fecha_ingreso
         FROM entradas e
         WHERE e.id = ?'
    );
    $stE->execute([$entradaId]);
    $entrada = $stE->fetch();

    if ($entrada) {
        // ¿Ya tiene salida?
        $stS = $pdo->prepare('SELECT id FROM salidas WHERE entrada_id = ?');
        $stS->execute([$entradaId]);
        $exSal = $stS->fetch();
        if ($exSal) {
            header('Location: ' . BASE_URL . 'modulos/salidas/editar.php?id=' . $exSal['id']);
            exit;
        }
    }
}

// ── CSRF ────────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ── Manejo POST ─────────────────────────────────────────────────
$errores = [];
$ok      = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $postEntradaId         = (int)($_POST['entrada_id']            ?? 0);
        $dependenciaDestino    = trim($_POST['dependencia_destino']    ?? '');
        $personaRecibe         = trim($_POST['persona_recibe']         ?? '');
        $cargoRecibe           = trim($_POST['cargo_recibe']           ?? '');
        $fechaSalida           = trim($_POST['fecha_salida']           ?? '');
        $diagnosticoRel        = trim($_POST['diagnostico_rel']        ?? '');
        $accesoriosEntregados  = trim($_POST['accesorios_entregados']  ?? '');
        $observaciones         = trim($_POST['observaciones']          ?? '');
        $estado                = trim($_POST['estado']                 ?? 'Pendiente');

        if ($postEntradaId <= 0)          $errores[] = 'Debe seleccionar una entrada.';
        if ($dependenciaDestino === '')   $errores[] = 'La dependencia destino es obligatoria.';
        if ($personaRecibe === '')        $errores[] = 'La persona que recibe es obligatoria.';
        if ($fechaSalida === '')          $errores[] = 'La fecha de salida es obligatoria.';
        if (!in_array($estado, ['Pendiente','Listo para entregar','Entregado'])) {
            $errores[] = 'Estado inválido.';
        }

        if (empty($errores)) {
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO salidas
                     (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
                      fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $postEntradaId, $dependenciaDestino, $personaRecibe,
                    $cargoRecibe ?: null, $fechaSalida,
                    $diagnosticoRel ?: null, $accesoriosEntregados ?: null,
                    $observaciones ?: null, $estado,
                ]);
                registrarMovimiento('salidas', (int)$pdo->lastInsertId(), 'CREAR',
                    "Salida registrada hacia {$dependenciaDestino} – recibe: {$personaRecibe}");
                header('Location: ' . BASE_URL . 'modulos/salidas/index.php?msg=creado');
                exit;
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errores[] = 'Esta entrada ya tiene una salida registrada.';
                } else {
                    $errores[] = 'Error al guardar: ' . $ex->getMessage();
                }
            }
        }
    }
}

// ── Entradas disponibles (sin salida) ──────────────────────────
$entradasLibres = $pdo->query(
    "SELECT e.id, e.codigo, e.tipo, e.marca, e.modelo, e.placa, e.dependencia
     FROM entradas e
     LEFT JOIN salidas s ON s.entrada_id = e.id
     WHERE s.id IS NULL
     ORDER BY e.fecha_ingreso DESC"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/salidas/index.php">Salidas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Registrar salida</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-box-arrow-up-right text-primary"></i> Registrar Salida</h1>
        <p>Complete los datos de entrega del equipo revisado.</p>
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

<div class="row g-3">
    <!-- Columna formulario -->
    <div class="col-lg-7">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="entrada_id" id="fldEntradaId" value="<?= $entradaId ?: '' ?>">

            <!-- Sección 1: Selección de entrada -->
            <div class="form-section mb-3">
                <div class="form-section-title">
                    <i class="bi bi-ticket-detailed"></i> Entrada vinculada
                </div>
                <?php if ($entrada): ?>
                <div class="alert alert-info d-flex align-items-center gap-2 mb-2" style="font-size:.85rem">
                    <i class="bi bi-info-circle-fill"></i>
                    Registrando salida para el ticket <strong><?= htmlspecialchars($entrada['codigo']) ?></strong>
                    — <?= htmlspecialchars($entrada['tipo']) ?> <?= htmlspecialchars($entrada['marca']) ?> <?= htmlspecialchars($entrada['modelo']) ?>
                </div>
                <?php else: ?>
                <div class="mb-3">
                    <label class="form-label">Seleccionar entrada <span class="text-danger">*</span></label>
                    <select class="form-select" id="selectEntrada" onchange="onEntradaChange(this.value)" required>
                        <option value="">-- Seleccione una entrada sin salida --</option>
                        <?php foreach ($entradasLibres as $ef): ?>
                        <option value="<?= $ef['id'] ?>">
                            <?= htmlspecialchars($ef['codigo']) ?> — <?= htmlspecialchars($ef['tipo']) ?> <?= htmlspecialchars($ef['marca']) ?> <?= htmlspecialchars($ef['modelo']) ?> (<?= htmlspecialchars($ef['placa']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($entradasLibres)): ?>
                    <div class="form-text text-warning"><i class="bi bi-exclamation-triangle"></i> No hay entradas disponibles sin salida registrada.</div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sección 2: Datos de entrega -->
            <div class="form-section mb-3">
                <div class="form-section-title">
                    <i class="bi bi-person-check"></i> Datos de entrega
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Dependencia destino <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="dependencia_destino" maxlength="120"
                               value="<?= htmlspecialchars($_POST['dependencia_destino'] ?? $entrada['dependencia'] ?? '') ?>"
                               id="fldDep" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Fecha de salida <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="fecha_salida"
                               value="<?= htmlspecialchars($_POST['fecha_salida'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Persona que recibe <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="persona_recibe" maxlength="120"
                               value="<?= htmlspecialchars($_POST['persona_recibe'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Cargo</label>
                        <input type="text" class="form-control" name="cargo_recibe" maxlength="100"
                               value="<?= htmlspecialchars($_POST['cargo_recibe'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- Sección 3: Detalles técnicos -->
            <div class="form-section mb-3">
                <div class="form-section-title">
                    <i class="bi bi-cpu"></i> Detalles de la entrega
                </div>

                <div class="mb-3">
                    <label class="form-label">Diagnóstico relacionado</label>
                    <input type="text" class="form-control" name="diagnostico_rel" maxlength="250"
                           value="<?= htmlspecialchars($_POST['diagnostico_rel'] ?? '') ?>"
                           placeholder="Ej: Correctivo finalizado: reemplazo de SSD">
                </div>

                <div class="mb-3">
                    <label class="form-label">Accesorios entregados</label>
                    <input type="text" class="form-control" name="accesorios_entregados" maxlength="500"
                           value="<?= htmlspecialchars($_POST['accesorios_entregados'] ?? $entrada['accesorios'] ?? '') ?>"
                           placeholder="Ej: Cargador, Mouse, Teclado">
                </div>

                <div class="mb-3">
                    <label class="form-label">Estado final <span class="text-danger">*</span></label>
                    <select class="form-select" name="estado" required>
                        <?php foreach (['Pendiente','Listo para entregar','Entregado'] as $est): ?>
                        <option value="<?= $est ?>" <?= ($_POST['estado'] ?? 'Pendiente')===$est?'selected':'' ?>><?= $est ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Observaciones</label>
                    <textarea class="form-control" name="observaciones" rows="3" maxlength="1000"
                              id="txtObs" oninput="cntObs.textContent=this.value.length"
                              placeholder="Observaciones sobre la entrega..."><?= htmlspecialchars($_POST['observaciones'] ?? '') ?></textarea>
                    <div class="form-text text-end"><span id="cntObs"><?= strlen($_POST['observaciones'] ?? '') ?></span>/1000</div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn-primary-masti">
                    <i class="bi bi-check-lg"></i> Registrar salida
                </button>
                <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="btn-outline-masti">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </form>
    </div>

    <!-- Columna info de entrada -->
    <div class="col-lg-5">
        <div id="entradaInfo" class="sticky-top" style="top:1rem">
            <?php if ($entrada): ?>
            <div class="form-section">
                <div class="form-section-title"><i class="bi bi-info-circle"></i> Datos de la entrada</div>
                <?= renderEntradaInfo($entrada) ?>
            </div>
            <?php else: ?>
            <div class="form-section text-center text-muted py-4">
                <i class="bi bi-ticket-detailed fs-2 d-block mb-2"></i>
                <p style="font-size:.85rem">Seleccione una entrada para ver su información aquí.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
function renderEntradaInfo(array $e): string {
    $rows = [
        ['bi-ticket-detailed', 'Ticket',       htmlspecialchars($e['codigo'])],
        ['bi-laptop',          'Tipo',         htmlspecialchars($e['tipo'])],
        ['bi-building',        'Marca/Modelo', htmlspecialchars($e['marca'] . ' ' . $e['modelo'])],
        ['bi-tag',             'Placa',        htmlspecialchars($e['placa'])],
        ['bi-upc-scan',        'Serial',       htmlspecialchars($e['serial'])],
        ['bi-building',        'Dependencia',  htmlspecialchars($e['dependencia'])],
        ['bi-person',          'Entrega',      htmlspecialchars($e['quien_entrega'] . ' (' . $e['cargo'] . ')')],
        ['bi-calendar',        'Ingreso',      date('d/m/Y', strtotime($e['fecha_ingreso']))],
    ];
    $html = '<div class="detail-fields">';
    foreach ($rows as [$ico, $key, $val]) {
        $html .= "<div class=\"detail-row\"><i class=\"bi {$ico}\"></i><span class=\"dk\">{$key}:</span><span class=\"dv\">{$val}</span></div>";
    }
    $html .= '</div>';
    return $html;
}
?>

<script>
function onEntradaChange(id) {
    document.getElementById('fldEntradaId').value = id;
    if (!id) {
        document.getElementById('entradaInfo').innerHTML =
            '<div class="form-section text-center text-muted py-4">' +
            '<i class="bi bi-ticket-detailed fs-2 d-block mb-2"></i>' +
            '<p style="font-size:.85rem">Seleccione una entrada para ver su información aquí.</p></div>';
        return;
    }
    fetch(`${BASE_URL}api/entradas.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(e => {
            if (e.error) return;
            document.getElementById('fldDep').value = e.dependencia || '';
            const html = `<div class="form-section">
                <div class="form-section-title"><i class="bi bi-info-circle"></i> Datos de la entrada</div>
                <div class="detail-fields">
                    ${dr('bi-ticket-detailed','Ticket',      esc(e.codigo))}
                    ${dr('bi-laptop',         'Tipo',        esc(e.tipo))}
                    ${dr('bi-building',       'Marca/Modelo',esc(e.marca + ' ' + e.modelo))}
                    ${dr('bi-tag',            'Placa',       esc(e.placa))}
                    ${dr('bi-upc-scan',       'Serial',      esc(e.serial))}
                    ${dr('bi-building',       'Dependencia', esc(e.dependencia))}
                    ${dr('bi-person',         'Entrega',     esc(e.quien_entrega + ' (' + e.cargo + ')'))}
                    ${dr('bi-calendar',       'Ingreso',     fmtDate(e.fecha_ingreso))}
                </div>
            </div>`;
            document.getElementById('entradaInfo').innerHTML = html;
        });
}
function dr(ico, key, val) {
    return `<div class="detail-row"><i class="bi ${ico}"></i><span class="dk">${key}:</span><span class="dv">${val}</span></div>`;
}
function fmtDate(s) {
    if (!s) return '—';
    const d = new Date(s + 'T00:00:00');
    return d.toLocaleDateString('es-CO', {day:'2-digit', month:'2-digit', year:'numeric'});
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
