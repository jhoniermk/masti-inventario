<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$tituloPagina = 'Panel de Inicio – MASTI';
$moduloActivo = 'inicio';

$pdo = getPDO();

// ── Tarjetas superiores ────────────────────────────────────
$totalEquipos = (int)$pdo->query("SELECT COUNT(*) FROM computadores")->fetchColumn();

$entradasRecientes = (int)$pdo->query(
    "SELECT COUNT(*) FROM entradas WHERE fecha_ingreso >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
)->fetchColumn();

$diagPendientes = (int)$pdo->query(
    "SELECT COUNT(*) FROM diagnosticos WHERE estado = 1 OR estado = 2"
)->fetchColumn();

$prestamosActivos = (int)$pdo->query(
    "SELECT COUNT(*) FROM prestamos WHERE estado = 1"
)->fetchColumn();

// ── Resumen general (barra inferior) ──────────────────────
$resumen = $pdo->query("SELECT
    SUM(estado IN ('Bueno','Regular'))        AS operativos,
    SUM(estado = 'En mantenimiento')          AS mantenimiento,
    SUM(estado = 'Fuera de servicio')         AS fuera_servicio,
    COUNT(*)                                  AS total
    FROM computadores")->fetch();

$diagPend2    = $diagPendientes;
$salEntregadas = (int)$pdo->query("SELECT COUNT(*) FROM salidas WHERE estado = 3")->fetchColumn();
$prestVenc    = (int)$pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 3")->fetchColumn();

// ── Alertas ────────────────────────────────────────────────
$alertEquiposSinDiag = (int)$pdo->query(
    "SELECT COUNT(*) FROM entradas e
     WHERE NOT EXISTS (SELECT 1 FROM diagnosticos d WHERE d.entrada_id = e.id)"
)->fetchColumn();

$alertProxVencer = (int)$pdo->query(
    "SELECT COUNT(*) FROM prestamos
     WHERE estado = 1
       AND fecha_devolucion_prev IS NOT NULL
       AND fecha_devolucion_prev BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)"
)->fetchColumn();

$alertPrestVenc = $prestVenc;

$alertDiagRev = (int)$pdo->query(
    "SELECT COUNT(*) FROM diagnosticos WHERE estado = 4"
)->fetchColumn();

$alertSinMov = (int)$pdo->query(
    "SELECT COUNT(*) FROM computadores c
     WHERE NOT EXISTS (
         SELECT 1 FROM movimientos m
         WHERE m.tabla_origen = 'computadores'
           AND m.registro_id = c.id
           AND m.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     )"
)->fetchColumn();

// ── Actividad reciente ─────────────────────────────────────
$actStmt = $pdo->query(
    "SELECT m.id, m.codigo, m.modulo, m.tipo_movimiento, m.fecha, m.estado,
            m.tabla_origen, m.registro_id,
            COALESCE(
                CASE m.tabla_origen
                    WHEN 'prestamos'    THEN CONCAT(cp.marca, ' ', cp.modelo)
                    WHEN 'computadores' THEN CONCAT(cc.marca, ' ', cc.modelo)
                    WHEN 'diagnosticos' THEN CONCAT(ed.marca, ' ', ed.modelo)
                    WHEN 'salidas'      THEN CONCAT(es.marca, ' ', es.modelo)
                    WHEN 'entradas'     THEN CONCAT(ee.marca, ' ', ee.modelo)
                    ELSE NULL
                END, '—'
            ) AS equipo_nombre
     FROM movimientos m
     LEFT JOIN prestamos pr    ON m.tabla_origen = 'prestamos'    AND pr.id = m.registro_id
     LEFT JOIN computadores cp ON m.tabla_origen = 'prestamos'    AND cp.id = pr.computador_id
     LEFT JOIN computadores cc ON m.tabla_origen = 'computadores' AND cc.id = m.registro_id
     LEFT JOIN diagnosticos diag ON m.tabla_origen = 'diagnosticos' AND diag.id = m.registro_id
     LEFT JOIN entradas ed   ON m.tabla_origen = 'diagnosticos'  AND ed.id  = diag.entrada_id
     LEFT JOIN salidas sal   ON m.tabla_origen = 'salidas'       AND sal.id = m.registro_id
     LEFT JOIN entradas es   ON m.tabla_origen = 'salidas'       AND es.id  = sal.entrada_id
     LEFT JOIN entradas ee   ON m.tabla_origen = 'entradas'      AND ee.id  = m.registro_id
     ORDER BY m.fecha DESC
     LIMIT 5"
);
$actividad = $actStmt->fetchAll();

// ── Helpers ────────────────────────────────────────────────
function iconMod(string $m): string {
    return match($m) {
        'Prestamos'    => 'bi-arrow-left-right',
        'Diagnosticos' => 'bi-wrench-adjustable',
        'Salidas'      => 'bi-box-arrow-up-right',
        'Equipos'      => 'bi-pc-display',
        'Entradas'     => 'bi-box-arrow-in-down',
        default        => 'bi-clock-history',
    };
}
function clsMod(string $m): string {
    return match($m) {
        'Prestamos'    => 'badge-mov-prestamo',
        'Diagnosticos' => 'badge-mov-diag',
        'Salidas'      => 'badge-mov-salida',
        'Equipos'      => 'badge-mov-equipo',
        'Entradas'     => 'badge-mov-entrada',
        default        => 'badge-mov-equipo',
    };
}

$totalPct = $resumen['total'] ?: 1;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
include __DIR__ . '/includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><i class="bi bi-house-door"></i> Inicio</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-house-door text-primary"></i> Panel de Inicio</h1>
        <p>Resumen general y acceso rápido a los módulos del sistema de inventario de equipos.</p>
    </div>
</div>

<!-- ── Tarjetas estadísticas superiores ─────────────────── -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-pc-display"></i></div>
        <div>
            <div class="stat-label">Total de equipos</div>
            <div class="stat-value"><?= $totalEquipos ?></div>
            <div class="stat-sub">Equipos registrados en el sistema.</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-box-arrow-in-down"></i></div>
        <div>
            <div class="stat-label">Entradas recientes</div>
            <div class="stat-value"><?= $entradasRecientes ?></div>
            <div class="stat-sub">Equipos ingresados en los últimos 7 días.</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-wrench-adjustable"></i></div>
        <div>
            <div class="stat-label">Diagnósticos pendientes</div>
            <div class="stat-value"><?= $diagPendientes ?></div>
            <div class="stat-sub">Equipos pendientes de revisión técnica.</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="bi bi-arrow-left-right"></i></div>
        <div>
            <div class="stat-label">Préstamos activos</div>
            <div class="stat-value"><?= $prestamosActivos ?></div>
            <div class="stat-sub">Equipos en préstamo actualmente.</div>
        </div>
    </div>
</div>

<!-- ── Accesos rápidos ───────────────────────────────────── -->
<div class="table-section mb-3">
    <div class="table-header">
        <h2><i class="bi bi-lightning-fill text-warning me-2"></i>Accesos rápidos</h2>
        <span class="text-muted" style="font-size:.8rem">Gestiona los módulos principales del sistema.</span>
    </div>
    <div class="accesos-grid">

        <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="acceso-card acceso-blue">
            <div class="acceso-icon"><i class="bi bi-pc-display"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Equipos de la Oficina</div>
                <div class="acceso-desc">Ver y gestionar equipos registrados</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

        <a href="<?= BASE_URL ?>modulos/entradas/crear.php" class="acceso-card acceso-green">
            <div class="acceso-icon"><i class="bi bi-plus-circle"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Registrar entrada</div>
                <div class="acceso-desc">Ingresar un equipo por diagnóstico</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

        <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="acceso-card acceso-orange">
            <div class="acceso-icon"><i class="bi bi-wrench-adjustable"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Diagnósticos Técnicos</div>
                <div class="acceso-desc">Registrar y gestionar diagnósticos</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

        <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="acceso-card acceso-red">
            <div class="acceso-icon"><i class="bi bi-box-arrow-up-right"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Registrar salida</div>
                <div class="acceso-desc">Registrar salida de un equipo</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

        <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="acceso-card acceso-purple">
            <div class="acceso-icon"><i class="bi bi-arrow-left-right"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Préstamos</div>
                <div class="acceso-desc">Gestionar préstamos de equipos</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

        <a href="<?= BASE_URL ?>modulos/historial/index.php" class="acceso-card acceso-teal">
            <div class="acceso-icon"><i class="bi bi-clock-history"></i></div>
            <div class="acceso-info">
                <div class="acceso-title">Historial de Movimientos</div>
                <div class="acceso-desc">Consultar trazabilidad de equipos</div>
            </div>
            <i class="bi bi-chevron-right acceso-arrow"></i>
        </a>

    </div>
</div>

<!-- ── Layout dos columnas: Actividad + Alertas ──────────── -->
<div class="row g-3">

    <!-- Columna izquierda -->
    <div class="col-lg-8">

        <!-- Actividad reciente -->
        <div class="table-section mb-3">
            <div class="table-header">
                <h2><i class="bi bi-clock-history text-primary me-2"></i>Actividad reciente</h2>
                <a href="<?= BASE_URL ?>modulos/historial/index.php" class="btn-outline-masti btn-sm-masti">
                    Ver todo
                </a>
            </div>
            <p class="text-muted px-3 mb-2" style="font-size:.8rem">Últimos movimientos registrados en el sistema.</p>

            <?php if (empty($actividad)): ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                Sin actividad registrada aún.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="masti-table">
                    <thead>
                        <tr>
                            <th>Fecha y hora</th>
                            <th>Módulo</th>
                            <th>Equipo</th>
                            <th>Acción</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($actividad as $act): ?>
                    <tr onclick="location.href='<?= BASE_URL ?>modulos/historial/detalle.php?id=<?= $act['id'] ?>'" style="cursor:pointer">
                        <td style="white-space:nowrap;font-size:.81rem">
                            <?= date('d/m/Y H:i', strtotime($act['fecha'])) ?>
                        </td>
                        <td>
                            <span class="badge-estado <?= clsMod($act['modulo'] ?? '') ?>">
                                <i class="bi <?= iconMod($act['modulo'] ?? '') ?> me-1"></i>
                                <?= htmlspecialchars($act['modulo'] ?? $act['tabla_origen']) ?>
                            </span>
                        </td>
                        <td style="font-size:.83rem"><?= htmlspecialchars($act['equipo_nombre']) ?></td>
                        <td style="font-size:.83rem"><?= htmlspecialchars($act['tipo_movimiento'] ?? $act['tabla_origen']) ?></td>
                        <td>
                            <?php if (($act['estado'] ?? '') === 'Completado'): ?>
                            <span style="color:#16A34A;font-size:.82rem"><i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Completado</span>
                            <?php else: ?>
                            <span style="color:#D97706;font-size:.82rem"><i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i><?= htmlspecialchars($act['estado'] ?? 'Pendiente') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Resumen general -->
        <div class="table-section">
            <div class="table-header">
                <h2><i class="bi bi-bar-chart-fill text-primary me-2"></i>Resumen general</h2>
                <span class="text-muted" style="font-size:.8rem">Estado actual de los equipos en inventario.</span>
            </div>
            <div class="resumen-bar">
                <div class="resumen-item">
                    <div class="resumen-icon green"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="resumen-val"><?= (int)$resumen['operativos'] ?></div>
                    <div class="resumen-label">Equipos operativos</div>
                    <div class="resumen-pct"><?= round(($resumen['operativos'] / $totalPct) * 100) ?>% del total</div>
                </div>
                <div class="resumen-sep"></div>
                <div class="resumen-item">
                    <div class="resumen-icon yellow"><i class="bi bi-tools"></i></div>
                    <div class="resumen-val"><?= (int)$resumen['mantenimiento'] ?></div>
                    <div class="resumen-label">En mantenimiento</div>
                    <div class="resumen-pct"><?= round(($resumen['mantenimiento'] / $totalPct) * 100) ?>% del total</div>
                </div>
                <div class="resumen-sep"></div>
                <div class="resumen-item">
                    <div class="resumen-icon orange"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="resumen-val"><?= $diagPend2 ?></div>
                    <div class="resumen-label">Pendientes de diagnóstico</div>
                    <div class="resumen-pct"><?= round(($diagPend2 / ($totalEquipos ?: 1)) * 100) ?>% del total</div>
                </div>
                <div class="resumen-sep"></div>
                <div class="resumen-item">
                    <div class="resumen-icon purple"><i class="bi bi-arrow-left-right"></i></div>
                    <div class="resumen-val"><?= $prestamosActivos ?></div>
                    <div class="resumen-label">Equipos entregados</div>
                    <div class="resumen-pct"><?= round(($prestamosActivos / $totalPct) * 100) ?>% del total</div>
                </div>
                <div class="resumen-sep"></div>
                <div class="resumen-item">
                    <div class="resumen-icon red"><i class="bi bi-clock-fill"></i></div>
                    <div class="resumen-val"><?= $prestVenc ?></div>
                    <div class="resumen-label">Préstamos vencidos</div>
                    <div class="resumen-pct"><?= round(($prestVenc / $totalPct) * 100) ?>% del total</div>
                </div>
            </div>
        </div>

    </div><!-- /col-lg-8 -->

    <!-- Columna derecha: Alertas -->
    <div class="col-lg-4">
        <div class="table-section h-100">
            <div class="table-header">
                <h2><i class="bi bi-bell-fill text-warning me-2"></i>Alertas y recordatorios</h2>
                <span class="text-muted" style="font-size:.8rem">Ver todas</span>
            </div>

            <div class="alertas-list">

                <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="alerta-item">
                    <div class="alerta-icon red"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="alerta-body">
                        <div class="alerta-title">Equipos pendientes de diagnóstico</div>
                        <div class="alerta-desc"><?= $alertEquiposSinDiag ?> equipo<?= $alertEquiposSinDiag !== 1 ? 's' : '' ?> ingresado<?= $alertEquiposSinDiag !== 1 ? 's' : '' ?> esperando revisión técnica.</div>
                    </div>
                    <span class="alerta-badge"><?= $alertEquiposSinDiag ?></span>
                    <i class="bi bi-chevron-right alerta-arrow"></i>
                </a>

                <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="alerta-item">
                    <div class="alerta-icon yellow"><i class="bi bi-clock-fill"></i></div>
                    <div class="alerta-body">
                        <div class="alerta-title">Préstamos próximos a vencer</div>
                        <div class="alerta-desc"><?= $alertProxVencer ?> equipo<?= $alertProxVencer !== 1 ? 's' : '' ?> con vencimiento en los próximos 3 días.</div>
                    </div>
                    <span class="alerta-badge alerta-badge-yellow"><?= $alertProxVencer ?></span>
                    <i class="bi bi-chevron-right alerta-arrow"></i>
                </a>

                <a href="<?= BASE_URL ?>modulos/prestamos/index.php?estado=Vencido" class="alerta-item">
                    <div class="alerta-icon red"><i class="bi bi-x-circle-fill"></i></div>
                    <div class="alerta-body">
                        <div class="alerta-title">Préstamos vencidos</div>
                        <div class="alerta-desc"><?= $alertPrestVenc ?> equipo<?= $alertPrestVenc !== 1 ? 's' : '' ?> con préstamo vencido.</div>
                    </div>
                    <span class="alerta-badge"><?= $alertPrestVenc ?></span>
                    <i class="bi bi-chevron-right alerta-arrow"></i>
                </a>

                <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="alerta-item">
                    <div class="alerta-icon orange"><i class="bi bi-wrench-adjustable-circle-fill"></i></div>
                    <div class="alerta-body">
                        <div class="alerta-title">Diagnósticos por revisar</div>
                        <div class="alerta-desc"><?= $alertDiagRev ?> diagnóstico<?= $alertDiagRev !== 1 ? 's' : '' ?> con observaciones pendientes.</div>
                    </div>
                    <span class="alerta-badge alerta-badge-orange"><?= $alertDiagRev ?></span>
                    <i class="bi bi-chevron-right alerta-arrow"></i>
                </a>

                <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="alerta-item">
                    <div class="alerta-icon blue"><i class="bi bi-pc-display"></i></div>
                    <div class="alerta-body">
                        <div class="alerta-title">Equipos sin movimiento reciente</div>
                        <div class="alerta-desc"><?= $alertSinMov ?> equipo<?= $alertSinMov !== 1 ? 's' : '' ?> sin movimientos en más de 30 días.</div>
                    </div>
                    <span class="alerta-badge alerta-badge-blue"><?= $alertSinMov ?></span>
                    <i class="bi bi-chevron-right alerta-arrow"></i>
                </a>

            </div>
        </div>
    </div><!-- /col-lg-4 -->

</div><!-- /.row -->

<?php
$scriptExtra = '';
include __DIR__ . '/includes/footer.php';
?>
