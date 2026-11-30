<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . 'modulos/historial/index.php');
    exit;
}

$pdo = getPDO();

// ── Movimiento principal ───────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT id, codigo, tabla_origen, modulo, registro_id, tipo_accion,
            tipo_movimiento, estado, descripcion, usuario, ip, fecha
     FROM movimientos WHERE id = ?'
);
$stmt->execute([$id]);
$mov = $stmt->fetch();

if (!$mov) {
    header('Location: ' . BASE_URL . 'modulos/historial/index.php');
    exit;
}

// ── Trazabilidad: todos los movimientos del mismo registro ─
$stmtTraz = $pdo->prepare(
    'SELECT id, codigo, tipo_movimiento, tipo_accion, descripcion, usuario, fecha
     FROM movimientos
     WHERE tabla_origen = ? AND registro_id = ?
     ORDER BY fecha ASC'
);
$stmtTraz->execute([$mov['tabla_origen'], $mov['registro_id']]);
$trazabilidad = $stmtTraz->fetchAll();

// ── Datos del equipo relacionado ───────────────────────────
$equipo  = null;
$prestamo = null;
$entrada  = null;
$diagnostico = null;
$salida  = null;

switch ($mov['tabla_origen']) {
    case 'prestamos':
        $q = $pdo->prepare(
            'SELECT p.*, c.tipo AS eq_tipo, c.marca, c.modelo, c.serial, c.placa, c.estado AS eq_estado
             FROM prestamos p
             JOIN computadores c ON c.id = p.computador_id
             WHERE p.id = ?'
        );
        $q->execute([$mov['registro_id']]);
        $prestamo = $q->fetch();
        if ($prestamo) {
            $equipo = [
                'tipo'   => $prestamo['eq_tipo'],
                'marca'  => $prestamo['marca'],
                'modelo' => $prestamo['modelo'],
                'serial' => $prestamo['serial'],
                'placa'  => $prestamo['placa'],
                'estado' => $prestamo['eq_estado'],
            ];
        }
        break;

    case 'diagnosticos':
        $q = $pdo->prepare(
            'SELECT d.*, e.tipo, e.marca, e.modelo, e.serial, e.placa,
                    e.dependencia, e.quien_entrega
             FROM diagnosticos d
             JOIN entradas e ON e.id = d.entrada_id
             WHERE d.id = ?'
        );
        $q->execute([$mov['registro_id']]);
        $diagnostico = $q->fetch();
        if ($diagnostico) {
            $equipo = [
                'tipo'   => $diagnostico['tipo'] ?? 'Equipo',
                'marca'  => $diagnostico['marca'],
                'modelo' => $diagnostico['modelo'] ?? '—',
                'serial' => $diagnostico['serial'],
                'placa'  => $diagnostico['placa'],
                'estado' => $diagnostico['estado'],
            ];
        }
        break;

    case 'salidas':
        $q = $pdo->prepare(
            'SELECT s.*, e.tipo, e.marca, e.modelo, e.serial, e.placa
             FROM salidas s
             JOIN entradas e ON e.id = s.entrada_id
             WHERE s.id = ?'
        );
        $q->execute([$mov['registro_id']]);
        $salida = $q->fetch();
        if ($salida) {
            $equipo = [
                'tipo'   => $salida['tipo'] ?? 'Equipo',
                'marca'  => $salida['marca'],
                'modelo' => $salida['modelo'] ?? '—',
                'serial' => $salida['serial'],
                'placa'  => $salida['placa'],
                'estado' => $salida['estado'],
            ];
        }
        break;

    case 'computadores':
        $q = $pdo->prepare('SELECT * FROM computadores WHERE id = ?');
        $q->execute([$mov['registro_id']]);
        $comp = $q->fetch();
        if ($comp) {
            $equipo = [
                'tipo'   => $comp['tipo'],
                'marca'  => $comp['marca'],
                'modelo' => $comp['modelo'],
                'serial' => $comp['serial'],
                'placa'  => $comp['placa'],
                'estado' => $comp['estado'],
            ];
        }
        break;

    case 'entradas':
        $q = $pdo->prepare('SELECT * FROM entradas WHERE id = ?');
        $q->execute([$mov['registro_id']]);
        $entrada = $q->fetch();
        if ($entrada) {
            $equipo = [
                'tipo'   => $entrada['tipo'] ?? 'Equipo',
                'marca'  => $entrada['marca'],
                'modelo' => $entrada['modelo'] ?? '—',
                'serial' => $entrada['serial'],
                'placa'  => $entrada['placa'],
                'estado' => 'Entrada',
            ];
        }
        break;
}

// ── Helpers ────────────────────────────────────────────────
function classBadgeEstadoEq(string $e): string {
    return match($e) {
        'Bueno', 'Registro de equipo' => 'badge-bueno',
        'Regular'                     => 'badge-regular',
        'Malo', 'Fuera de servicio'   => 'badge-malo',
        'En mantenimiento'            => 'badge-mantenimiento',
        default                       => 'badge-regular',
    };
}

function classBadgeModulo(string $m): string {
    return match($m) {
        'Prestamos'    => 'badge-mov-prestamo',
        'Diagnosticos' => 'badge-mov-diag',
        'Salidas'      => 'badge-mov-salida',
        'Equipos'      => 'badge-mov-equipo',
        'Entradas'     => 'badge-mov-entrada',
        'Plantillas', 'Documentos', 'Reportes' => 'badge-mov-diag',
        default        => 'badge-mov-equipo',
    };
}

function iconModuloD(string $m): string {
    return match($m) {
        'Prestamos'    => 'bi-arrow-left-right',
        'Diagnosticos' => 'bi-wrench-adjustable',
        'Salidas'      => 'bi-box-arrow-up-right',
        'Equipos'      => 'bi-pc-display',
        'Entradas'     => 'bi-box-arrow-in-down',
        'Insumos'      => 'bi-device-hdd',
        'Plantillas'   => 'bi-file-earmark-word',
        'Documentos'   => 'bi-file-earmark-text',
        'Reportes'     => 'bi-file-earmark-arrow-down',
        default        => 'bi-clock-history',
    };
}

function iconTrazabilidad(string $tipo): string {
    return match(true) {
        str_contains($tipo, 'iniciado') || str_contains($tipo, 'registrado') || str_contains($tipo, 'Registro') || str_contains($tipo, 'Prestamo') || str_contains($tipo, 'Entrada') || str_contains($tipo, 'Salida') => 'bi-plus-circle-fill',
        str_contains($tipo, 'Devolucion') => 'bi-arrow-return-left',
        str_contains($tipo, 'actualizado') || str_contains($tipo, 'actualizada') => 'bi-pencil-fill',
        str_contains($tipo, 'finalizado') || str_contains($tipo, 'Completado') => 'bi-check-circle-fill',
        default => 'bi-circle-fill',
    };
}

$tituloPagina = 'Detalle del Movimiento ' . htmlspecialchars($mov['codigo'] ?? '') . ' – MASTI';
$moduloActivo = 'historial';

$detalleVista = 'historial';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/historial/index.php">Historial de Movimientos</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($mov['codigo'] ?? 'Detalle') ?></li>
    </ol>
</nav>

<!-- Encabezado de página -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-clock-history text-primary"></i> Detalle completo del movimiento</h1>
        <p>Información detallada, trazabilidad y datos relacionados del registro seleccionado.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/historial/index.php" class="btn-outline-masti">
        <i class="bi bi-arrow-left"></i> Volver al historial
    </a>
</div>

<!-- Tarjetas resumen superiores -->
<div class="stat-cards mb-3">
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon blue"><i class="bi bi-hash"></i></div>
        <div>
            <div class="stat-label">Código</div>
            <div class="stat-value" style="font-size:1.1rem;font-family:monospace">
                <?= htmlspecialchars($mov['codigo'] ?? 'MV-?') ?>
            </div>
        </div>
    </div>
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon <?= match($mov['modulo'] ?? '') { 'Prestamos' => 'blue', 'Diagnosticos' => 'yellow', 'Salidas' => 'red', default => 'green' } ?>">
            <i class="bi <?= iconModuloD($mov['modulo'] ?? '') ?>"></i>
        </div>
        <div>
            <div class="stat-label">Módulo</div>
            <div class="stat-value" style="font-size:1rem">
                <?= htmlspecialchars($mov['modulo'] ?? $mov['tabla_origen']) ?>
            </div>
        </div>
    </div>
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon yellow"><i class="bi bi-lightning-charge-fill"></i></div>
        <div>
            <div class="stat-label">Tipo de movimiento</div>
            <div class="stat-value" style="font-size:.95rem">
                <?= htmlspecialchars($mov['tipo_movimiento'] ?? $mov['tipo_accion']) ?>
            </div>
        </div>
    </div>
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Estado</div>
            <div class="stat-value" style="font-size:1rem">
                <?= htmlspecialchars($mov['estado']) ?>
            </div>
        </div>
    </div>
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon red"><i class="bi bi-calendar3"></i></div>
        <div>
            <div class="stat-label">Fecha</div>
            <div class="stat-value" style="font-size:.9rem">
                <?= date('d/m/Y H:i', strtotime($mov['fecha'])) ?>
            </div>
        </div>
    </div>
</div>

<!-- Layout de dos columnas -->
<div class="row g-3">

    <!-- ── Columna izquierda ─────────────────────────────── -->
    <div class="col-lg-7">

        <!-- Información general del movimiento -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-info-circle-fill text-primary me-2"></i>Información general del movimiento</h2>
            </div>
            <div class="detail-fields" style="padding:1rem">
                <div class="detail-row">
                    <i class="bi bi-hash"></i>
                    <span class="dk">Código:</span>
                    <span class="dv" style="font-family:monospace;font-weight:700;color:#16A34A">
                        <?= htmlspecialchars($mov['codigo'] ?? '—') ?>
                    </span>
                </div>
                <div class="detail-row">
                    <i class="bi <?= iconModuloD($mov['modulo'] ?? '') ?>"></i>
                    <span class="dk">Módulo origen:</span>
                    <span class="badge-estado <?= classBadgeModulo($mov['modulo'] ?? '') ?>">
                        <?= htmlspecialchars($mov['modulo'] ?? $mov['tabla_origen']) ?>
                    </span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-lightning-charge"></i>
                    <span class="dk">Tipo de movimiento:</span>
                    <span class="dv"><?= htmlspecialchars($mov['tipo_movimiento'] ?? $mov['tipo_accion']) ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-person-fill"></i>
                    <span class="dk">Usuario responsable:</span>
                    <span class="dv"><?= htmlspecialchars($mov['usuario'] ?? 'sistema') ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-calendar3"></i>
                    <span class="dk">Fecha / Hora:</span>
                    <span class="dv"><?= date('d/m/Y H:i:s', strtotime($mov['fecha'])) ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-wifi"></i>
                    <span class="dk">IP:</span>
                    <span class="dv" style="font-family:monospace"><?= htmlspecialchars($mov['ip'] ?? '—') ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-check-circle-fill"></i>
                    <span class="dk">Estado:</span>
                    <span class="badge-estado <?= $mov['estado']==='Completado' ? 'badge-acc-crear' : 'badge-acc-editar' ?>">
                        <i class="bi <?= $mov['estado']==='Completado' ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?> me-1"></i>
                        <?= htmlspecialchars($mov['estado']) ?>
                    </span>
                </div>
                <?php if (!empty($mov['descripcion'])): ?>
                <div class="detail-row" style="align-items:flex-start">
                    <i class="bi bi-chat-text" style="margin-top:.15rem"></i>
                    <span class="dk">Descripción:</span>
                    <span class="dv" style="white-space:pre-wrap;font-size:.83rem">
                        <?= htmlspecialchars($mov['descripcion']) ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($equipo): ?>
        <!-- Información del equipo -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-pc-display-horizontal text-primary me-2"></i>Información del equipo</h2>
            </div>
            <div class="detail-fields" style="padding:1rem">
                <div class="detail-row">
                    <i class="bi bi-pc-display"></i>
                    <span class="dk">Tipo:</span>
                    <span class="dv"><?= htmlspecialchars($equipo['tipo']) ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-building"></i>
                    <span class="dk">Marca / Modelo:</span>
                    <span class="dv"><?= htmlspecialchars($equipo['marca']) ?> <?= htmlspecialchars($equipo['modelo']) ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-upc-scan"></i>
                    <span class="dk">Serial:</span>
                    <span class="dv" style="font-family:monospace"><?= htmlspecialchars($equipo['serial']) ?></span>
                </div>
                <?php if (!empty($equipo['placa'])): ?>
                <div class="detail-row">
                    <i class="bi bi-tag"></i>
                    <span class="dk">Placa:</span>
                    <span class="dv" style="font-family:monospace"><?= htmlspecialchars($equipo['placa']) ?></span>
                </div>
                <?php endif; ?>
                <div class="detail-row">
                    <i class="bi bi-check-circle"></i>
                    <span class="dk">Estado equipo:</span>
                    <span class="badge-estado <?= classBadgeEstadoEq($equipo['estado']) ?>">
                        <?= htmlspecialchars($equipo['estado']) ?>
                    </span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($prestamo): ?>
        <!-- Datos del préstamo relacionado -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-arrow-left-right text-primary me-2"></i>Datos del préstamo relacionado</h2>
            </div>
            <div class="detail-fields" style="padding:1rem">
                <div class="detail-row">
                    <i class="bi bi-hash"></i>
                    <span class="dk">Código préstamo:</span>
                    <span class="dv" style="font-family:monospace;font-weight:700">
                        <a href="<?= BASE_URL ?>modulos/prestamos/editar.php?id=<?= $prestamo['id'] ?>"
                           style="color:#16A34A">
                            <?= htmlspecialchars($prestamo['codigo']) ?>
                        </a>
                    </span>
                </div>
                <?php if (!empty($prestamo['dependencia_origen'])): ?>
                <div class="detail-row">
                    <i class="bi bi-building"></i>
                    <span class="dk">Dependencia origen:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['dependencia_origen']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($prestamo['dependencia_destino'])): ?>
                <div class="detail-row">
                    <i class="bi bi-geo-alt"></i>
                    <span class="dk">Dependencia destino:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['dependencia_destino']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($prestamo['persona_entrega'])): ?>
                <div class="detail-row">
                    <i class="bi bi-person-badge"></i>
                    <span class="dk">Persona entrega:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['persona_entrega']) ?></span>
                </div>
                <?php endif; ?>
                <div class="detail-row">
                    <i class="bi bi-person-check"></i>
                    <span class="dk">Persona recibe:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['persona_recibe']) ?></span>
                </div>
                <div class="detail-row">
                    <i class="bi bi-calendar-event"></i>
                    <span class="dk">Fecha préstamo:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['fecha_prestamo']) ?></span>
                </div>
                <?php if (!empty($prestamo['fecha_devolucion_prev'])): ?>
                <div class="detail-row">
                    <i class="bi bi-calendar-check"></i>
                    <span class="dk">Devolución prevista:</span>
                    <span class="dv"><?= htmlspecialchars($prestamo['fecha_devolucion_prev']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($prestamo['accesorios'])): ?>
                <div class="detail-row" style="align-items:flex-start">
                    <i class="bi bi-box-seam" style="margin-top:.15rem"></i>
                    <span class="dk">Accesorios:</span>
                    <span class="dv" style="font-size:.83rem"><?= htmlspecialchars($prestamo['accesorios']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- ── Columna derecha ───────────────────────────────── -->
    <div class="col-lg-5">

        <!-- Resumen rápido -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-lightning-fill text-warning me-2"></i>Resumen rápido</h2>
            </div>
            <div style="padding:1rem;text-align:center">
                <div style="width:72px;height:72px;background:#F0FDF4;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem auto;font-size:2rem;color:#15803D">
                    <i class="bi <?= iconModuloD($mov['modulo'] ?? '') ?>"></i>
                </div>
                <div style="font-size:1.1rem;font-weight:700;margin-bottom:.5rem">
                    <?= htmlspecialchars($mov['codigo'] ?? 'MV-?') ?>
                </div>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <span class="badge-estado <?= classBadgeModulo($mov['modulo'] ?? '') ?>">
                        <?= htmlspecialchars($mov['modulo'] ?? $mov['tabla_origen']) ?>
                    </span>
                    <span class="badge-estado badge-acc-editar">
                        <?= htmlspecialchars($mov['tipo_movimiento'] ?? $mov['tipo_accion']) ?>
                    </span>
                    <span class="badge-estado badge-acc-crear">
                        <?= htmlspecialchars($mov['estado']) ?>
                    </span>
                </div>
                <?php if ($equipo): ?>
                <hr style="margin:.75rem 0">
                <div style="font-size:.82rem;color:#6B7280">
                    <i class="bi bi-pc-display me-1"></i>
                    <?= htmlspecialchars($equipo['tipo']) ?> —
                    <?= htmlspecialchars($equipo['marca']) ?> <?= htmlspecialchars($equipo['modelo']) ?>
                </div>
                <div style="font-size:.79rem;color:#9CA3AF;font-family:monospace;margin-top:.25rem">
                    S/N: <?= htmlspecialchars($equipo['serial']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Trazabilidad -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-diagram-3-fill text-primary me-2"></i>Trazabilidad</h2>
            </div>
            <div style="padding:.75rem 1rem">
                <?php if (empty($trazabilidad)): ?>
                    <p class="text-muted text-center" style="font-size:.82rem">Sin registros de trazabilidad.</p>
                <?php else: ?>
                <ul class="hist-timeline">
                    <?php foreach ($trazabilidad as $idx => $trz): ?>
                    <?php $esActual = ($trz['id'] == $mov['id']); ?>
                    <li class="hist-timeline-item <?= $esActual ? 'hist-timeline-current' : '' ?>">
                        <div class="hist-timeline-dot">
                            <i class="bi <?= iconTrazabilidad($trz['tipo_movimiento'] ?? $trz['tipo_accion']) ?>"></i>
                        </div>
                        <div class="hist-timeline-body">
                            <div class="hist-timeline-title">
                                <?= htmlspecialchars($trz['tipo_movimiento'] ?? $trz['tipo_accion']) ?>
                                <?php if ($esActual): ?>
                                <span style="font-size:.7rem;background:#DCFCE7;color:#15803D;padding:.1rem .35rem;border-radius:4px;margin-left:.25rem">actual</span>
                                <?php endif; ?>
                            </div>
                            <div class="hist-timeline-code" style="font-size:.75rem;font-family:monospace;color:#6B7280">
                                <?= htmlspecialchars($trz['codigo'] ?? '') ?> · <?= htmlspecialchars($trz['usuario'] ?? 'sistema') ?>
                            </div>
                            <div class="hist-timeline-date">
                                <?= date('d/m/Y H:i', strtotime($trz['fecha'])) ?>
                            </div>
                            <div class="hist-timeline-desc">
                                <?= htmlspecialchars(mb_substr($trz['descripcion'] ?? '', 0, 60)) ?>
                                <?= mb_strlen($trz['descripcion'] ?? '') > 60 ? '…' : '' ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acciones -->
        <div class="table-section">
            <div class="table-header">
                <h2><i class="bi bi-gear-fill text-secondary me-2"></i>Acciones</h2>
            </div>
            <div style="padding:1rem;display:flex;flex-direction:column;gap:.5rem">
                <a href="<?= BASE_URL ?>modulos/historial/index.php" class="btn-outline-masti justify-content-center">
                    <i class="bi bi-arrow-left"></i> Volver al historial
                </a>
                <button class="btn-outline-masti justify-content-center" onclick="window.print()">
                    <i class="bi bi-printer"></i> Imprimir detalle
                </button>
                <?php if ($prestamo): ?>
                <a href="<?= BASE_URL ?>modulos/prestamos/editar.php?id=<?= $prestamo['id'] ?>"
                   class="btn-primary-masti justify-content-center">
                    <i class="bi bi-arrow-left-right"></i> Ver préstamo relacionado
                </a>
                <?php elseif ($diagnostico): ?>
                <a href="<?= BASE_URL ?>modulos/diagnosticos/editar.php?id=<?= $diagnostico['id'] ?>"
                   class="btn-primary-masti justify-content-center">
                    <i class="bi bi-wrench-adjustable"></i> Ver diagnóstico relacionado
                </a>
                <?php elseif ($salida): ?>
                <a href="<?= BASE_URL ?>modulos/salidas/editar.php?id=<?= $salida['id'] ?>"
                   class="btn-primary-masti justify-content-center">
                    <i class="bi bi-box-arrow-up-right"></i> Ver salida relacionada
                </a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div><!-- /.row -->

<style>
/* ── Trazabilidad timeline ───────────────────────── */
.hist-timeline { list-style:none; padding:0; margin:0; }
.hist-timeline-item {
    display: flex;
    gap: .75rem;
    padding-bottom: 1.25rem;
    position: relative;
}
.hist-timeline-item:not(:last-child)::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 28px;
    bottom: 0;
    width: 2px;
    background: #E5E7EB;
}
.hist-timeline-dot {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #F3F4F6;
    border: 2px solid #D1D5DB;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: .85rem;
    color: #6B7280;
    z-index: 1;
}
.hist-timeline-current .hist-timeline-dot {
    background: #16A34A;
    border-color: #16A34A;
    color: #fff;
}
.hist-timeline-title { font-weight: 600; font-size: .83rem; color: #111827; }
.hist-timeline-current .hist-timeline-title { color: #16A34A; }
.hist-timeline-date { font-size: .75rem; color: #9CA3AF; margin-top: .1rem; }
.hist-timeline-desc { font-size: .76rem; color: #6B7280; margin-top: .1rem; }

@media print {
    #sidebar, .topbar, nav[aria-label="breadcrumb"],
    .page-header a, .col-lg-5 .table-section:last-child { display:none!important; }
}
</style>

<?php
$scriptExtra = '';
include __DIR__ . '/../../includes/footer.php';
?>
