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

$diagQ = $pdo->prepare('SELECT id, estado FROM diagnosticos WHERE entrada_id = ?');
$diagQ->execute([$id]);
$diag = $diagQ->fetch();

function nv(?string $v): string { return ($v !== null && trim($v) !== '') ? $v : 'Sin especificar'; }

$clMap = ['Pendiente'=>'badge-ent-pendiente','En revisión'=>'badge-ent-revision',
          'Recibido'=>'badge-ent-recibido','Entregado'=>'badge-ent-entregado'];
$clEstado = $clMap[$en['estado']] ?? 'badge-ent-pendiente';

$tituloPagina = 'Detalle de la entrada – MASTI';
$moduloActivo = 'entradas';

$detalleVista = 'entradas';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/entradas/index.php">Entradas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Detalle de la entrada</li>
    </ol>
</nav>

<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-box-arrow-in-down text-primary"></i> Detalle de la Entrada</h1>
        <p><?= htmlspecialchars($en['marca'] . ' ' . $en['modelo']) ?> · Código <?= htmlspecialchars($en['codigo']) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge-estado <?= $clEstado ?>" style="font-size:.85rem"><?= htmlspecialchars($en['estado']) ?></span>
        <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="btn-outline-masti">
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
                <div class="detalle-campo"><span class="dc-label">Código de entrada</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($en['codigo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Ticket</span><span class="dc-valor"><?php if ($en['ticket_numero']):
                    $urlTk = urlTicketOsTicket($en['ticket_numero']);
                ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($en['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($en['ticket_numero']) ?><?php endif; else: ?>Sin ticket asociado<?php endif; ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Tipo de equipo</span><span class="dc-valor"><?= htmlspecialchars($en['tipo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Marca / Modelo</span><span class="dc-valor"><?= htmlspecialchars($en['marca'] . ' ' . $en['modelo']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Serial</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($en['serial']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Placa</span><span class="dc-valor" style="font-family:monospace"><?= htmlspecialchars($en['placa']) ?></span></div>
            </div>
        </div>

        <!-- Remitente -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-person"></i> Remitente</h2>
            <div class="detalle-grid">
                <div class="detalle-campo"><span class="dc-label">Dependencia</span><span class="dc-valor"><?= htmlspecialchars($en['dependencia']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Quien entrega</span><span class="dc-valor"><?= htmlspecialchars($en['quien_entrega']) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Cargo</span><span class="dc-valor"><?= htmlspecialchars(nv($en['cargo'])) ?></span></div>
                <div class="detalle-campo"><span class="dc-label">Contacto</span><span class="dc-valor"><?= htmlspecialchars(nv($en['contacto'])) ?></span></div>
            </div>
        </div>

        <!-- Detalles del ingreso -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-chat-text"></i> Detalles del ingreso</h2>
            <div class="detalle-grid">
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Motivo de ingreso</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($en['motivo']))) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Accesorios entregados</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($en['accesorios']))) ?></span></div>
                <div class="detalle-campo detalle-campo-full"><span class="dc-label"><i class="bi bi-card-text" aria-hidden="true"></i> Observaciones</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($en['observaciones']))) ?></span></div>
            </div>
        </div>

        <!-- Estado y trazabilidad -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-activity"></i> Estado y trazabilidad</h2>
            <div class="detalle-grid">
                <div class="detalle-campo">
                    <span class="dc-label">Estado actual</span>
                    <span class="dc-valor"><span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($en['estado']) ?></span></span>
                </div>
                <div class="detalle-campo"><span class="dc-label">Fecha de ingreso</span><span class="dc-valor"><?= date('d/m/Y H:i', strtotime($en['fecha_ingreso'])) ?></span></div>
                <div class="detalle-campo">
                    <span class="dc-label">Diagnóstico técnico</span>
                    <span class="dc-valor"><?= $diag ? 'Creado (' . htmlspecialchars($diag['estado']) . ')' : 'Aún no se ha creado' ?></span>
                </div>
            </div>
        </div>

        <!-- Acciones -->
        <?php require_once __DIR__ . '/../../includes/detalle_evidencias.php'; renderEntradaEvidencias((int)$en['id']); ?>

        <div class="detalle-acciones">
            <?php if ($diag): ?>
            <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php?buscar=<?= urlencode($en['codigo']) ?>" class="btn-primary-masti">
                <i class="bi bi-wrench-adjustable"></i> Ver diagnóstico técnico
            </a>
            <?php else: ?>
            <button type="button" id="btn-enviar-diag" onclick="enviarADiagnostico(<?= $en['id'] ?>, this)" class="btn-primary-masti">
                <i class="bi bi-plus-circle"></i> Agregar a Diagnósticos Técnicos
            </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>modulos/entradas/editar.php?id=<?= $en['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-pencil-square"></i> Editar entrada
            </a>
            <button type="button" class="btn-outline-masti" onclick="window.print()">
                <i class="bi bi-file-earmark-text"></i> Generar reporte
            </button>
            <a href="<?= BASE_URL ?>modulos/historial/index.php?tabla_origen=entradas&registro_id=<?= $en['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-clock-history"></i> Historial de movimientos
            </a>
        </div>

    </div><!-- /.detalle-main -->

    <!-- Resumen -->
    <aside class="crear-resumen">
        <div class="resumen-header">
            <h3><i class="bi bi-layers" aria-hidden="true"></i> Resumen de la entrada</h3>
            <span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($en['estado']) ?></span>
        </div>
        <div class="resumen-preview">
            <div class="resumen-equipo-icon" aria-hidden="true"><i class="bi <?= $en['tipo'] === 'Portátil' ? 'bi-laptop' : 'bi-pc' ?>"></i></div>
            <div class="resumen-identidad"><span class="resumen-label">Código de entrada</span>
            <div class="resumen-codigo">
                <i class="bi bi-file-earmark-text" style="color:var(--blue-main)"></i>
                <span><?= htmlspecialchars($en['codigo']) ?></span>
            </div>
            <div class="mt-1">
                <span class="badge bg-light text-dark border" style="font-size:.72rem"><?= htmlspecialchars($en['tipo']) ?></span>
            </div>
            <div class="resumen-titulo"><?= htmlspecialchars($en['marca'] . ' ' . $en['modelo']) ?></div>
        </div>
        </div>
        <div class="resumen-campos">
            <div class="resumen-fila"><i class="bi bi-upc-scan"></i><span class="rk">Serial:</span><span class="rv"><?= htmlspecialchars($en['serial']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-shield-check"></i><span class="rk">Placa:</span><span class="rv"><?= htmlspecialchars($en['placa']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-building"></i><span class="rk">Dependencia:</span><span class="rv"><?= htmlspecialchars($en['dependencia']) ?></span></div>
            <div class="resumen-fila"><i class="bi bi-person"></i><span class="rk">Entrega:</span><span class="rv"><?= htmlspecialchars($en['quien_entrega']) ?></span></div>
            <?php if ($en['ticket_numero']): $urlTkR = urlTicketOsTicket($en['ticket_numero']); ?>
            <div class="resumen-fila"><i class="bi bi-ticket-detailed"></i><span class="rk">Ticket:</span><span class="rv"><?php if ($urlTkR): ?><a href="<?= htmlspecialchars($urlTkR) ?>" target="_blank" rel="noopener">#<?= htmlspecialchars($en['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($en['ticket_numero']) ?><?php endif; ?></span></div>
            <?php endif; ?>
            <div class="resumen-fila"><i class="bi bi-calendar3"></i><span class="rk">Ingresó:</span><span class="rv"><?= date('d/m/Y', strtotime($en['fecha_ingreso'])) ?></span></div>
        </div>
    </aside>
</div>



<script>
const CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ??= bin2hex(random_bytes(32))) ?>;

function enviarADiagnostico(id, btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Agregando…';
    const fd = new FormData();
    fd.append('id', id);
    fd.append('csrf_token', CSRF_TOKEN);
    fetch(`${BASE_URL}api/entradas.php?action=enviar_diagnostico`, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) throw new Error(data.error || 'No se pudo agregar');
            window.location.href = `${BASE_URL}modulos/diagnosticos/index.php?buscar=${encodeURIComponent(data.codigo)}`
                + (data.ya_existia ? '' : '&msg=creado');
        })
        .catch(err => {
            mostrarToast(err.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-plus-circle"></i> Agregar a Diagnósticos Técnicos';
        });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
