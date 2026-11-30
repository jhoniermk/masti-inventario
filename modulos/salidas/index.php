<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Salidas por Diagnóstico – MASTI';
$moduloActivo = 'salidas';

$pdo = getPDO();

// ── Parámetros ──────────────────────────────────────
$buscar    = trim($_GET['buscar']      ?? '');
$estadoFlt = $_GET['estado']           ?? '';
$depFlt    = $_GET['dependencia']      ?? '';
$fecha     = $_GET['fecha']            ?? '';
$pagina    = max(1, (int)($_GET['pagina']     ?? 1));
$porPag    = max(5, min(50, (int)($_GET['por_pagina'] ?? 10)));

// ── Construcción de consulta ────────────────────────
$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(e.dependencia LIKE ? OR e.serial LIKE ? OR e.placa LIKE ? OR e.modelo LIKE ? OR e.codigo LIKE ? OR s.persona_recibe LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}
if ($estadoFlt !== '') {
    $where[]  = 's.estado = ?';
    $params[] = $estadoFlt;
}
if ($depFlt !== '') {
    $where[]  = 's.dependencia_destino = ?';
    $params[] = $depFlt;
}
if ($fecha !== '') {
    $where[]  = 'DATE(s.fecha_salida) = ?';
    $params[] = $fecha;
}

$whereSQL = implode(' AND ', $where);

// ── Total ───────────────────────────────────────────
$stmtTotal = $pdo->prepare(
    "SELECT COUNT(*) FROM salidas s JOIN entradas e ON e.id = s.entrada_id WHERE {$whereSQL}"
);
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

// ── Registros ───────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT s.id, s.entrada_id, s.dependencia_destino, s.persona_recibe,
            s.fecha_salida, s.diagnostico_rel, s.estado,
            e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa
     FROM salidas s
     JOIN entradas e ON e.id = s.entrada_id
     WHERE {$whereSQL}
     ORDER BY s.fecha_salida DESC, s.id DESC
     LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$salidas = $stmt->fetchAll();

// ── Estadísticas (ENUM: 1=Pendiente 2=Listo para entregar 3=Entregado)
$statsQ = $pdo->query("SELECT
    SUM(estado = 1)                       AS pendientes,
    SUM(estado = 2)                       AS listos,
    SUM(estado = 3)                       AS entregados,
    SUM(DATE(fecha_salida) = CURDATE())   AS hoy
    FROM salidas")->fetch();

// ── Dependencias destino para filtro ────────────────
$dependencias = $pdo->query(
    "SELECT DISTINCT dependencia_destino FROM salidas ORDER BY dependencia_destino"
)->fetchAll(PDO::FETCH_COLUMN);

// ── Helpers ─────────────────────────────────────────
function claseBadgeSal(string $e): string {
    return match($e) {
        'Pendiente'           => 'badge-sal-pendiente',
        'Listo para entregar' => 'badge-sal-listo',
        'Entregado'           => 'badge-sal-entregado',
        default               => 'badge-sal-pendiente',
    };
}
function iconBadgeSal(string $e): string {
    return match($e) {
        'Pendiente'           => 'bi-clock',
        'Listo para entregar' => 'bi-box-seam',
        'Entregado'           => 'bi-check-circle-fill',
        default               => 'bi-clock',
    };
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Salidas por Diagnóstico</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-box-arrow-up-right text-primary"></i> Salidas por Diagnóstico</h1>
        <p>Registro, entrega y seguimiento de los computadores que salen después de revisión técnica.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/salidas/crear.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Registrar salida
    </a>
</div>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Salida registrada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="this.closest('.alert').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Salida actualizada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="this.closest('.alert').remove()"></button>
</div>
<?php endif; ?>

<!-- Stat cards -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon orange"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="stat-label">Pendientes de salida</div>
            <div class="stat-value"><?= (int)($statsQ['pendientes'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-box-seam"></i></div>
        <div>
            <div class="stat-label">Listos para entregar</div>
            <div class="stat-value"><?= (int)($statsQ['listos'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Entregados</div>
            <div class="stat-value"><?= (int)($statsQ['entregados'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="bi bi-truck"></i></div>
        <div>
            <div class="stat-label">Salidas del día</div>
            <div class="stat-value"><?= (int)($statsQ['hoy'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filtros -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar" style="flex-wrap:wrap;gap:.5rem .75rem">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por ticket, dependencia, serial, placa o equipo..."
               style="min-width:280px;flex:1" oninput="onSearch()">

        <select name="estado" onchange="this.form.submit()" style="min-width:170px">
            <option value="">Todos los estados</option>
            <?php foreach (['Pendiente','Listo para entregar','Entregado'] as $est): ?>
            <option value="<?= $est ?>" <?= $estadoFlt===$est?'selected':'' ?>><?= $est ?></option>
            <?php endforeach; ?>
        </select>

        <select name="dependencia" onchange="this.form.submit()" style="min-width:180px">
            <option value="">Todas las dependencias</option>
            <?php foreach ($dependencias as $dep): ?>
            <option value="<?= htmlspecialchars($dep) ?>" <?= $depFlt===$dep?'selected':'' ?>><?= htmlspecialchars($dep) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>"
               onchange="this.form.submit()" title="Seleccione una fecha"
               style="min-width:145px">

        <input type="hidden" name="pagina"     value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">

        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Limpiar</a>
    </div>
</form>

<!-- Tabla + Panel -->
<div class="content-with-detail">
    <div class="content-main">
        <div class="table-section">
            <div class="table-header">
                <h2><i class="bi bi-file-earmark-text me-1 text-primary" style="font-size:1rem"></i> Listado de salidas</h2>
                <div style="display:flex;gap:.5rem;align-items:center">
                    <div class="dropdown">
                        <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="generarReporteSalidas('xlsx'); return false;">
                                <i class="bi bi-file-earmark-excel text-success"></i> Exportar XLSX
                            </a></li>
                        </ul>
                    </div>
                    <button class="btn-primary-masti" onclick="abrirEnOO('salidas', this)">
                        <i class="bi bi-pencil-square"></i> Editar en ONLYOFFICE
                    </button>
                </div>
            </div>

            <div class="table-meta">
                Mostrando <?= $total === 0 ? 0 : $offset+1 ?> a <?= min($offset+$porPag, $total) ?>
                de <?= $total ?> registros
            </div>

            <div class="table-responsive">
                <table class="masti-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Fecha <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Ticket <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Dependencia destino <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Equipo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Modelo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Placa <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Estado final <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($salidas)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No se encontraron salidas
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salidas as $i => $s): ?>
                        <tr data-id="<?= $s['id'] ?>" onclick="mostrarDetalleSalida(<?= $s['id'] ?>)">
                            <td><?= $offset + $i + 1 ?></td>
                            <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($s['fecha_salida'])) ?></td>
                            <td><?php if ($s['ticket_numero']):
                                $urlTk = urlTicketOsTicket($s['ticket_numero']);
                            ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener" class="link-ticket" onclick="event.stopPropagation()">#<?= htmlspecialchars($s['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($s['ticket_numero']) ?><?php endif; else: ?><span class="text-muted">—</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($s['dependencia_destino']) ?></td>
                            <td><?= htmlspecialchars($s['tipo']) ?></td>
                            <td><?= htmlspecialchars($s['modelo']) ?></td>
                            <td style="font-family:monospace;font-size:.8rem"><?= htmlspecialchars($s['placa']) ?></td>
                            <td>
                                <span class="badge-estado <?= claseBadgeSal($s['estado']) ?>">
                                    <i class="bi <?= iconBadgeSal($s['estado']) ?> me-1"></i><?= htmlspecialchars($s['estado']) ?>
                                </span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <a class="btn-action" title="Ver detalles"
                                       href="<?= BASE_URL ?>modulos/salidas/detalle.php?id=<?= $s['id'] ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a class="btn-action edit" title="Editar"
                                       href="<?= BASE_URL ?>modulos/salidas/editar.php?id=<?= $s['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div class="pagination-bar">
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $pagina<=1?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&dependencia=<?= urlencode($depFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina-1 ?>&por_pagina=<?= $porPag ?>">«</a>
                        </li>
                        <?php for ($p = max(1,$pagina-2); $p <= min($totalPags,$pagina+2); $p++): ?>
                        <li class="page-item <?= $p===$pagina?'active':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&dependencia=<?= urlencode($depFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $p ?>&por_pagina=<?= $porPag ?>"><?= $p ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pagina>=$totalPags?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&dependencia=<?= urlencode($depFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina+1 ?>&por_pagina=<?= $porPag ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <div class="per-page">
                    Mostrar
                    <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&dependencia=<?= urlencode($depFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=1&por_pagina='+this.value">
                        <?php foreach ([5,10,15,25,50] as $n): ?>
                        <option value="<?= $n ?>" <?= $n===$porPag?'selected':'' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                    registros por página
                </div>
            </div>
        </div>
    </div>

    <!-- Panel lateral -->
    <div id="detailPanel">
        <div class="detail-header d-flex justify-content-between align-items-center">
            <h3>Detalle de la salida</h3>
        </div>
        <div class="detail-fields d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
            <i class="bi bi-cursor fs-2 mb-2"></i>
            <p style="font-size:.82rem">Haz clic en una salida para ver sus detalles aquí.</p>
        </div>
    </div>
</div>

<script>
function mostrarDetalleSalida(id) {
    fetch(`${BASE_URL}api/salidas.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { mostrarToast(data.error, 'error'); return; }
            renderDetalleSalida(data);
            document.querySelectorAll('.masti-table tbody tr').forEach(tr => {
                tr.classList.toggle('selected', tr.dataset.id == id);
            });
            const panel = document.getElementById('detailPanel');
            if (panel) panel.classList.add('show');
        })
        .catch(() => mostrarToast('Error al cargar detalles', 'error'));
}

function renderDetalleSalida(d) {
    const dotMap = { 'Pendiente': 'warn', 'Listo para entregar': 'info', 'Entregado': 'ok' };
    const fechaSalFmt = d.fecha_salida
        ? new Date(d.fecha_salida + 'T00:00:00').toLocaleDateString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric'})
        : '—';

    eqdPanel({
        eyebrow: 'Detalle de la salida',
        icono:   'bi-box-arrow-up-right',
        estado:  d.estado,
        dot:     dotMap[d.estado] || 'warn',
        titulo:  `${d.marca} ${d.modelo}`,
        chips: [
            { icono: EQD_ICONO_TIPO[d.tipo] || 'bi-pc-display', texto: d.tipo },
            { icono: 'bi-tag',             texto: d.placa },
            { icono: 'bi-hash',            texto: d.codigo },
        ],
        secciones: [
            { titulo: 'Identificación', html: eqdLista([
                eqdFila('bi-upc-scan', 'Serial', d.serial, { copiable: true, mono: true }),
                eqdFila('bi-tag',      'Placa',  d.placa,  { copiable: true, mono: true }),
                d.ticket_numero ? eqdFila('bi-ticket-detailed', 'Ticket', d.ticket_url
                    ? `<a href="${d.ticket_url}" target="_blank" rel="noopener" class="link-ticket">#${esc(String(d.ticket_numero))}</a>`
                    : '#' + esc(String(d.ticket_numero)), { html: true }) : '',
            ])},
            { titulo: 'Entrega', html: eqdLista([
                eqdFila('bi-building',       'Dependencia destino', d.dependencia_destino),
                eqdFila('bi-person-check',   'Persona que recibe',  d.persona_recibe),
                d.cargo_recibe    ? eqdFila('bi-briefcase', 'Cargo', d.cargo_recibe) : '',
                eqdFila('bi-calendar-check', 'Fecha de salida',     fechaSalFmt),
                d.diagnostico_rel ? eqdFila('bi-cpu', 'Diagnóstico relacionado', d.diagnostico_rel) : '',
            ])},
            d.accesorios_entregados ? { titulo: 'Accesorios entregados', html: eqdTiles([
                eqdTile('bi-paperclip', 'Accesorios', d.accesorios_entregados, true, true),
            ])} : null,
            d.observaciones ? { titulo: 'Observaciones', html: eqdNota(d.observaciones) } : null,
        ],
        acciones: `
            <a href="${BASE_URL}modulos/salidas/detalle.php?id=${d.id}" class="btn-primary-masti">
                <i class="bi bi-eye"></i> Ver detalles
            </a>
            <a href="${BASE_URL}modulos/salidas/editar.php?id=${d.id}" class="btn-outline-masti">
                <i class="bi bi-pencil"></i> Editar salida
            </a>`,
    });
}

document.addEventListener('DOMContentLoaded', () => {
    <?php if (!empty($salidas)): ?>
    mostrarDetalleSalida(<?= $salidas[0]['id'] ?>);
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
