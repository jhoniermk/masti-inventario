<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT d.*, e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.dependencia, e.quien_entrega, e.cargo, e.contacto,
            e.motivo, e.accesorios, e.fecha_ingreso
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) { header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php'); exit; }

$salQ = $pdo->prepare('SELECT id FROM salidas WHERE entrada_id = ?');
$salQ->execute([$d['entrada_id']]);
$salidaId = $salQ->fetchColumn();

function nv(?string $v): string { return ($v !== null && trim($v) !== '') ? $v : 'Sin especificar'; }

$clMap = ['Pendiente'=>'badge-diag-pendiente','En diagnóstico'=>'badge-diag-en-diag',
          'Finalizado'=>'badge-diag-finalizado','Con reparación'=>'badge-diag-reparacion'];
$clEstado = $clMap[$d['estado']] ?? 'badge-diag-pendiente';

$tituloPagina = 'Detalle del diagnóstico – MASTI';
$moduloActivo = 'diagnosticos';

$detalleVista = 'diagnosticos';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/diagnosticos/index.php">Diagnósticos Técnicos</a></li>
        <li class="breadcrumb-item active">Detalle del diagnóstico</li>
    </ol>
</nav>

<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-wrench-adjustable text-primary"></i> Detalle del Diagnóstico</h1>
        <p><?= htmlspecialchars($d['marca'] . ' ' . $d['modelo']) ?> · Código <?= htmlspecialchars($d['codigo']) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge-estado <?= $clEstado ?>" style="font-size:.85rem"><?= htmlspecialchars($d['estado']) ?></span>
        <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti">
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
                <div class="detalle-campo"><span class="dc-label">Código de entrada</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($d['codigo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Ticket</span><span class="dc-valor"><?php if ($d['ticket_numero']):
                    $urlTk = urlTicketOsTicket($d['ticket_numero']);
                ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($d['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($d['ticket_numero']) ?><?php endif; else: ?>Sin ticket asociado<?php endif; ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Tipo de equipo</span><span class="dc-valor"><?= htmlspecialchars($d['tipo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Marca / Modelo</span><span class="dc-valor"><?= htmlspecialchars($d['marca'] . ' ' . $d['modelo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Serial</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($d['serial']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Placa</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($d['placa']) ?></span></div>
            </div>
        </div>

        <!-- Ingreso -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-box-arrow-in-down"></i> Datos del ingreso</h2>
            <div class="detalle-grid">
                <div class="detalle-campo"><span class="dc-label">Dependencia</span><span class="dc-valor"><?= htmlspecialchars($d['dependencia']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Quien entrega</span><span class="dc-valor"><?= htmlspecialchars($d['quien_entrega']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Fecha de ingreso</span><span class="dc-valor"><?= date('d/m/Y H:i', strtotime($d['fecha_ingreso'])) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Falla reportada</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($d['motivo']))) ?></span></div>
            </div>
        </div>

        <!-- Diagnóstico técnico -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-cpu"></i> Diagnóstico técnico</h2>
            <div class="detalle-grid">
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Diagnóstico técnico</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($d['diagnostico_tecnico']))) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Procedimiento realizado</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($d['procedimiento']))) ?></span></div>
            </div>
        </div>

        <!-- Estado y trazabilidad -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-activity"></i> Estado y trazabilidad</h2>
            <div class="detalle-grid">
                <div class="detalle-campo">
                    <span class="dc-label">Estado actual</span>
                    <span class="dc-valor"><span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($d['estado']) ?></span></span>
                </div>
                <div class="detalle-campo"><span class="dc-label">Fecha de diagnóstico</span><span class="dc-valor"><?= $d['fecha_diagnostico'] ? date('d/m/Y', strtotime($d['fecha_diagnostico'])) : 'Sin especificar' ?></span></div>
                <div class="detalle-campo">
                    <span class="dc-label">Salida registrada</span>
                    <span class="dc-valor"><?= $salidaId ? 'Sí, ya tiene salida' : 'Aún no se ha registrado' ?></span>
                </div>
            </div>
        </div>

        <!-- Acciones -->
        <?php require_once __DIR__ . '/../../includes/detalle_evidencias.php'; renderEntradaEvidencias((int)$d['entrada_id']); ?>

        <div class="detalle-acciones">
            <a href="<?= BASE_URL ?>modulos/diagnosticos/generar_doc.php?id=<?= $d['id'] ?>" class="btn-primary-masti">
                <i class="bi bi-robot"></i> Generar diagnóstico con IA
            </a>
            <?php if ($salidaId): ?>
            <a href="<?= BASE_URL ?>modulos/salidas/editar.php?id=<?= $salidaId ?>" class="btn-outline-masti">
                <i class="bi bi-box-arrow-up-right"></i> Ver salida
            </a>
            <?php else: ?>
            <a href="<?= BASE_URL ?>modulos/salidas/crear.php?entrada_id=<?= $d['entrada_id'] ?>" class="btn-outline-masti">
                <i class="bi bi-box-seam"></i> Registrar salida
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>modulos/diagnosticos/editar.php?id=<?= $d['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-pencil-square"></i> Editar diagnóstico
            </a>
            <button type="button" class="btn-outline-masti" onclick="window.print()">
                <i class="bi bi-file-earmark-text"></i> Generar reporte
            </button>
            <a href="<?= BASE_URL ?>modulos/historial/index.php?tabla_origen=diagnosticos&registro_id=<?= $d['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-clock-history"></i> Historial de movimientos
            </a>
        </div>

    </div><!-- /.detalle-main -->

    <!-- Resumen -->
    <aside class="crear-resumen">
        <div class="resumen-header">
            <h3><i class="bi bi-layers" aria-hidden="true"></i> Resumen del diagnóstico</h3>
            <span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($d['estado']) ?></span>
        </div>
        <div class="resumen-preview">
            <div class="resumen-equipo-icon" aria-hidden="true"><i class="bi <?= $d['tipo'] === 'Portátil' ? 'bi-laptop' : 'bi-pc' ?>"></i></div>
            <div class="resumen-identidad"><span class="resumen-label">Código de entrada</span>
            <div class="resumen-codigo">
                <i class="bi bi-file-earmark-text" style="color:var(--blue-main)"></i>
                <span><?= htmlspecialchars($d['codigo']) ?></span>
            </div>
            <div class="mt-1">
                <span class="badge bg-light text-dark border" style="font-size:.72rem"><?= htmlspecialchars($d['tipo']) ?></span>
            </div>
            <div class="resumen-titulo"><?= htmlspecialchars($d['marca'] . ' ' . $d['modelo']) ?></div>
        </div>
        </div>
        <div class="resumen-campos">
            <div class="resumen-fila"><i class="bi bi-upc-scan"></i><span class="rk">Serial:</span><span class="rv"><?= htmlspecialchars($d['serial']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-shield-check"></i><span class="rk">Placa:</span><span class="rv"><?= htmlspecialchars($d['placa']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-building"></i><span class="rk">Dependencia:</span><span class="rv"><?= htmlspecialchars($d['dependencia']) ?></span></div>
            <?php if ($d['ticket_numero']): $urlTkR = urlTicketOsTicket($d['ticket_numero']); ?>
            <div class="resumen-fila"><i class="bi bi-ticket-detailed"></i><span class="rk">Ticket:</span><span class="rv"><?php if ($urlTkR): ?><a href="<?= htmlspecialchars($urlTkR) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($d['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($d['ticket_numero']) ?><?php endif; ?></span></div>
            <?php endif; ?>
            <div class="resumen-fila"><i class="bi bi-calendar3"></i><span class="rk">Ingresó:</span><span class="rv"><?= date('d/m/Y', strtotime($d['fecha_ingreso'])) ?></span></div>
        </div>
    </aside>
</div>



<?php include __DIR__ . '/../../includes/footer.php'; ?>
