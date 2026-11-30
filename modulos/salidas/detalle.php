<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/salidas/index.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT s.*, e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.dependencia AS dependencia_origen, e.quien_entrega, e.fecha_ingreso
     FROM salidas s
     JOIN entradas e ON e.id = s.entrada_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) { header('Location: ' . BASE_URL . 'modulos/salidas/index.php'); exit; }

function nv(?string $v): string { return ($v !== null && trim($v) !== '') ? $v : 'Sin especificar'; }

$clMap = ['Pendiente'=>'badge-sal-pendiente','Listo para entregar'=>'badge-sal-listo','Entregado'=>'badge-sal-entregado'];
$clEstado = $clMap[$s['estado']] ?? 'badge-sal-pendiente';

$tituloPagina = 'Detalle de la salida – MASTI';
$moduloActivo = 'salidas';

$detalleVista = 'salidas';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/salidas/index.php">Salidas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Detalle de la salida</li>
    </ol>
</nav>

<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-box-arrow-up-right text-primary"></i> Detalle de la Salida</h1>
        <p><?= htmlspecialchars($s['marca'] . ' ' . $s['modelo']) ?> · Código <?= htmlspecialchars($s['codigo']) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge-estado <?= $clEstado ?>" style="font-size:.85rem"><?= htmlspecialchars($s['estado']) ?></span>
        <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="btn-outline-masti">
            <i class="bi bi-arrow-left"></i> Volver al listado
        </a>
    </div>
</div>

<div class="detalle-layout">
    <div class="detalle-main">

        <!-- Identificación del equipo -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-upc-scan"></i> Identificación del equipo</h2>
            <div class="detalle-grid detalle-identificacion">
                <div class="detalle-campo"><span class="dc-label">Código de entrada</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($s['codigo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Ticket</span><span class="dc-valor"><?php if ($s['ticket_numero']):
                    $urlTk = urlTicketOsTicket($s['ticket_numero']);
                ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($s['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($s['ticket_numero']) ?><?php endif; else: ?>Sin ticket asociado<?php endif; ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Tipo de equipo</span><span class="dc-valor"><?= htmlspecialchars($s['tipo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Marca / Modelo</span><span class="dc-valor"><?= htmlspecialchars($s['marca'] . ' ' . $s['modelo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Serial</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($s['serial']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Placa</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($s['placa']) ?></span></div>
            </div>
        </div>

        <!-- Entrega -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-person-check"></i> Entrega</h2>
            <div class="detalle-grid">
                <div class="detalle-campo"><span class="dc-label">Dependencia destino</span><span class="dc-valor"><?= htmlspecialchars($s['dependencia_destino']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Persona que recibe</span><span class="dc-valor"><?= htmlspecialchars($s['persona_recibe']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Cargo</span><span class="dc-valor"><?= htmlspecialchars(nv($s['cargo_recibe'])) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Fecha de salida</span><span class="dc-valor"><?= date('d/m/Y', strtotime($s['fecha_salida'])) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Diagnóstico relacionado</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($s['diagnostico_rel']))) ?></span></div>
            </div>
        </div>

        <!-- Accesorios y observaciones -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-paperclip"></i> Accesorios y observaciones</h2>
            <div class="detalle-grid">
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Accesorios entregados</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($s['accesorios_entregados']))) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Observaciones</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($s['observaciones']))) ?></span></div>
            </div>
        </div>

        <!-- Estado y trazabilidad -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-activity"></i> Estado y trazabilidad</h2>
            <div class="detalle-grid">
                <div class="detalle-campo">
                    <span class="dc-label">Estado actual</span>
                    <span class="dc-valor"><span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($s['estado']) ?></span></span>
                </div>
                <div class="detalle-campo"><span class="dc-label">Dependencia de origen</span><span class="dc-valor"><?= htmlspecialchars($s['dependencia_origen']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Ingresó el</span><span class="dc-valor"><?= date('d/m/Y H:i', strtotime($s['fecha_ingreso'])) ?></span></div>
            </div>
        </div>

        <!-- Acciones -->
        <?php require_once __DIR__ . '/../../includes/detalle_evidencias.php'; renderEntradaEvidencias((int)$s['entrada_id']); ?>

        <div class="detalle-acciones">
            <a href="<?= BASE_URL ?>modulos/salidas/editar.php?id=<?= $s['id'] ?>" class="btn-primary-masti">
                <i class="bi bi-pencil-square"></i> Editar salida
            </a>
            <button type="button" class="btn-outline-masti" onclick="window.print()">
                <i class="bi bi-file-earmark-text"></i> Generar reporte
            </button>
            <a href="<?= BASE_URL ?>modulos/historial/index.php?tabla_origen=salidas&registro_id=<?= $s['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-clock-history"></i> Historial de movimientos
            </a>
        </div>

    </div><!-- /.detalle-main -->

    <!-- Resumen -->
    <aside class="crear-resumen">
        <div class="resumen-header">
            <h3><i class="bi bi-layers" aria-hidden="true"></i> Resumen de la salida</h3>
            <span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($s['estado']) ?></span>
        </div>
        <div class="resumen-preview">
            <div class="resumen-equipo-icon" aria-hidden="true"><i class="bi <?= $s['tipo'] === 'Portátil' ? 'bi-laptop' : 'bi-pc' ?>"></i></div>
            <div class="resumen-identidad"><span class="resumen-label">Código de entrada</span>
            <div class="resumen-codigo">
                <i class="bi bi-file-earmark-text" style="color:var(--blue-main)"></i>
                <span><?= htmlspecialchars($s['codigo']) ?></span>
            </div>
            <div class="mt-1">
                <span class="badge bg-light text-dark border" style="font-size:.72rem"><?= htmlspecialchars($s['tipo']) ?></span>
            </div>
            <div class="resumen-titulo"><?= htmlspecialchars($s['marca'] . ' ' . $s['modelo']) ?></div>
        </div>
        </div>
        <div class="resumen-campos">
            <div class="resumen-fila"><i class="bi bi-upc-scan"></i><span class="rk">Serial:</span><span class="rv"><?= htmlspecialchars($s['serial']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-shield-check"></i><span class="rk">Placa:</span><span class="rv"><?= htmlspecialchars($s['placa']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-building"></i><span class="rk">Destino:</span><span class="rv"><?= htmlspecialchars($s['dependencia_destino']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-person-check"></i><span class="rk">Recibe:</span><span class="rv"><?= htmlspecialchars($s['persona_recibe']) ?></span></div>
            <?php if ($s['ticket_numero']): $urlTkR = urlTicketOsTicket($s['ticket_numero']); ?>
            <div class="resumen-fila"><i class="bi bi-ticket-detailed"></i><span class="rk">Ticket:</span><span class="rv"><?php if ($urlTkR): ?><a href="<?= htmlspecialchars($urlTkR) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($s['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($s['ticket_numero']) ?><?php endif; ?></span></div>
            <?php endif; ?>
            <div class="resumen-fila"><i class="bi bi-calendar3"></i><span class="rk">Salió:</span><span class="rv"><?= date('d/m/Y', strtotime($s['fecha_salida'])) ?></span></div>
        </div>
    </aside>
</div>



<?php include __DIR__ . '/../../includes/footer.php'; ?>
