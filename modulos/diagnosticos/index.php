<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Diagnósticos Técnicos – MASTI';
$moduloActivo = 'diagnosticos';

$pdo = getPDO();

// ── Parámetros ──────────────────────────────────────
$buscar    = trim($_GET['buscar']      ?? '');
$estadoFlt = $_GET['estado']           ?? '';
$depFlt    = $_GET['dependencia']      ?? '';
$fecha     = $_GET['fecha']            ?? '';
$pagina    = max(1, (int)($_GET['pagina']     ?? 1));
$porPag    = max(5, min(50, (int)($_GET['por_pagina'] ?? 8)));

// ── Construcción de consulta ────────────────────────
$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(e.dependencia LIKE ? OR e.serial LIKE ? OR e.placa LIKE ? OR e.modelo LIKE ? OR e.codigo LIKE ? OR e.quien_entrega LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}
if ($estadoFlt !== '') {
    $where[]  = 'd.estado = ?';
    $params[] = $estadoFlt;
}
if ($depFlt !== '') {
    $where[]  = 'e.dependencia = ?';
    $params[] = $depFlt;
}
if ($fecha !== '') {
    $where[]  = 'DATE(e.fecha_ingreso) = ?';
    $params[] = $fecha;
}

$whereSQL = implode(' AND ', $where);

// ── Total ───────────────────────────────────────────
$stmtTotal = $pdo->prepare(
    "SELECT COUNT(*) FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE {$whereSQL}"
);
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

// ── Registros de la página ──────────────────────────
$stmt = $pdo->prepare(
    "SELECT d.id, d.entrada_id, d.estado, d.fecha_diagnostico,
            e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.dependencia, e.quien_entrega, e.fecha_ingreso
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE {$whereSQL}
     ORDER BY e.fecha_ingreso DESC, d.id DESC
     LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$diagnosticos = $stmt->fetchAll();

// ── Estadísticas (ENUM: 1=Pendiente 2=En diagnóstico 3=Finalizado 4=Con reparación)
$statsQ = $pdo->query("SELECT
    SUM(estado = 1) AS pendientes,
    SUM(estado = 2) AS en_diagnostico,
    SUM(estado = 3) AS finalizados,
    SUM(estado = 4) AS con_reparacion
    FROM diagnosticos")->fetch();

// ── Dependencias para filtro ────────────────────────
$dependencias = $pdo->query(
    "SELECT DISTINCT e.dependencia
     FROM diagnosticos d JOIN entradas e ON e.id = d.entrada_id
     ORDER BY e.dependencia"
)->fetchAll(PDO::FETCH_COLUMN);

// ── Helpers ─────────────────────────────────────────
function claseBadgeDiag(string $e): string {
    return match($e) {
        'Pendiente'      => 'badge-diag-pendiente',
        'En diagnóstico' => 'badge-diag-en-diag',
        'Finalizado'     => 'badge-diag-finalizado',
        'Con reparación' => 'badge-diag-reparacion',
        default          => 'badge-diag-pendiente',
    };
}

function iconBadgeDiag(string $e): string {
    return match($e) {
        'Pendiente'      => 'bi-file-earmark-text',
        'En diagnóstico' => 'bi-gear-fill',
        'Finalizado'     => 'bi-check-circle-fill',
        'Con reparación' => 'bi-wrench',
        default          => 'bi-file-earmark-text',
    };
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Diagnósticos Técnicos</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-wrench-adjustable text-primary"></i> Diagnósticos Técnicos</h1>
        <p>Registro, revisión y seguimiento del diagnóstico técnico de los computadores ingresados.</p>
    </div>
</div>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertCreado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Diagnóstico registrado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertCreado').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertEditado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Diagnóstico actualizado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertEditado').remove()"></button>
</div>
<?php endif; ?>

<!-- Tarjetas estadísticas -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon orange"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="stat-label">Pendientes</div>
            <div class="stat-value"><?= (int)($statsQ['pendientes'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-gear-fill"></i></div>
        <div>
            <div class="stat-label">En diagnóstico</div>
            <div class="stat-value"><?= (int)($statsQ['en_diagnostico'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Finalizados</div>
            <div class="stat-value"><?= (int)($statsQ['finalizados'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="bi bi-wrench"></i></div>
        <div>
            <div class="stat-label">Con reparación</div>
            <div class="stat-value"><?= (int)($statsQ['con_reparacion'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filtros -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar" style="flex-wrap:wrap;gap:.5rem .75rem">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por ticket, dependencia, serial, placa o equipo..."
               style="min-width:280px;flex:1"
               oninput="onSearch()">

        <select name="estado" onchange="this.form.submit()" style="min-width:155px">
            <option value="">Todos los estados</option>
            <?php foreach (['Pendiente','En diagnóstico','Finalizado','Con reparación'] as $est): ?>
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
        <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Limpiar</a>
    </div>
</form>

<!-- Tabla + Panel detalle -->
<div class="content-with-detail">

    <div class="content-main">
        <div class="table-section">
            <div class="table-header">
                <h2>Listado de diagnósticos</h2>
                <div style="display:flex;gap:.5rem;align-items:center">
                    <div class="dropdown">
                        <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="generarReporteDiagnosticos('xlsx'); return false;">
                                <i class="bi bi-file-earmark-excel text-success"></i> Exportar XLSX
                            </a></li>
                        </ul>
                    </div>
                    <button class="btn-primary-masti" onclick="abrirEnOO('diagnosticos', this)">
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
                            <th>Dependencia <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Quien entrega <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Equipo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Modelo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Placa <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Estado <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($diagnosticos)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No se encontraron diagnósticos
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($diagnosticos as $i => $d): ?>
                        <tr data-id="<?= $d['id'] ?>" onclick="mostrarDetalleDiag(<?= $d['id'] ?>)">
                            <td><?= $offset + $i + 1 ?></td>
                            <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($d['fecha_ingreso'])) ?></td>
                            <td><?php if ($d['ticket_numero']):
                                $urlTk = urlTicketOsTicket($d['ticket_numero']);
                            ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener" class="link-ticket" onclick="event.stopPropagation()">#<?= htmlspecialchars($d['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($d['ticket_numero']) ?><?php endif; else: ?><span class="text-muted">—</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($d['dependencia']) ?></td>
                            <td><?= htmlspecialchars($d['quien_entrega']) ?></td>
                            <td><?= htmlspecialchars($d['tipo']) ?></td>
                            <td><?= htmlspecialchars($d['modelo']) ?></td>
                            <td style="font-family:monospace;font-size:.8rem"><?= htmlspecialchars($d['placa']) ?></td>
                            <td>
                                <span class="badge-estado <?= claseBadgeDiag($d['estado']) ?>">
                                    <i class="bi <?= iconBadgeDiag($d['estado']) ?> me-1"></i><?= htmlspecialchars($d['estado']) ?>
                                </span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <a class="btn-action" title="Ver detalles"
                                       href="<?= BASE_URL ?>modulos/diagnosticos/detalle.php?id=<?= $d['id'] ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a class="btn-action edit" title="Editar"
                                       href="<?= BASE_URL ?>modulos/diagnosticos/editar.php?id=<?= $d['id'] ?>">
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
                        <?php foreach ([5,8,10,15,25,50] as $n): ?>
                        <option value="<?= $n ?>" <?= $n===$porPag?'selected':'' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                    registros por página
                </div>
            </div>
        </div>
    </div>

    <!-- Panel lateral de detalles -->
    <div id="detailPanel">
        <div class="detail-header d-flex justify-content-between align-items-center">
            <h3>Detalle del diagnóstico</h3>
        </div>
        <div class="detail-fields d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
            <i class="bi bi-cursor fs-2 mb-2"></i>
            <p style="font-size:.82rem">Haz clic en un diagnóstico para ver sus detalles aquí.</p>
        </div>
    </div>

</div>

<script>
function mostrarDetalleDiag(id) {
    fetch(`${BASE_URL}api/diagnosticos.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { mostrarToast(data.error, 'error'); return; }
            renderDetalleDiag(data);
            document.querySelectorAll('.masti-table tbody tr').forEach(tr => {
                tr.classList.toggle('selected', tr.dataset.id == id);
            });
            const panel = document.getElementById('detailPanel');
            if (panel) panel.classList.add('show');
        })
        .catch(() => mostrarToast('Error al cargar detalles', 'error'));
}

function renderDetalleDiag(d) {
    const dotMap = { 'Pendiente': 'warn', 'En diagnóstico': 'info', 'Finalizado': 'ok', 'Con reparación': 'warn' };
    const fechaFmt = d.fecha_ingreso
        ? new Date(d.fecha_ingreso).toLocaleString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})
        : '—';
    const fechaDiagFmt = d.fecha_diagnostico
        ? new Date(d.fecha_diagnostico + 'T00:00:00').toLocaleDateString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric'})
        : null;

    eqdPanel({
        eyebrow: 'Detalle del diagnóstico',
        icono:   'bi-clipboard2-pulse',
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
            { titulo: 'Ingreso', html: eqdLista([
                eqdFila('bi-building', 'Dependencia',   d.dependencia),
                eqdFila('bi-person',   'Quien entrega', d.quien_entrega),
                eqdFila('bi-calendar3','Fecha de ingreso', fechaFmt),
            ])},
            { titulo: 'Diagnóstico', html: eqdTiles([
                eqdTile('bi-exclamation-circle', 'Falla reportada', d.motivo, true, true),
                eqdTile('bi-cpu', 'Diagnóstico técnico', d.diagnostico_tecnico || '(sin diagnóstico aún)', true, true),
                d.procedimiento ? eqdTile('bi-tools', 'Procedimiento realizado', d.procedimiento, true, true) : '',
                fechaDiagFmt    ? eqdTile('bi-calendar-check', 'Fecha del diagnóstico', fechaDiagFmt, true) : '',
            ])},
        ],
        acciones: `
            <a href="${BASE_URL}modulos/diagnosticos/detalle.php?id=${d.id}" class="btn-primary-masti">
                <i class="bi bi-eye"></i> Ver detalles
            </a>
            <a href="${BASE_URL}modulos/diagnosticos/generar_doc.php?id=${d.id}" class="btn-outline-masti">
                <i class="bi bi-robot"></i> Generar diagnóstico con IA
            </a>
            ${d.tiene_salida
                ? `<a href="${BASE_URL}modulos/salidas/editar.php?id=${d.salida_id}" class="btn-outline-masti">
                       <i class="bi bi-box-arrow-up-right"></i> Ver salida
                   </a>`
                : `<a href="${BASE_URL}modulos/salidas/crear.php?entrada_id=${d.entrada_id}" class="btn-outline-masti">
                       <i class="bi bi-box-seam"></i> Registrar salida
                   </a>`}
            <a href="${BASE_URL}modulos/diagnosticos/editar.php?id=${d.id}" class="btn-outline-masti">
                <i class="bi bi-pencil"></i> Editar diagnóstico
            </a>`,
    });
}

document.addEventListener('DOMContentLoaded', () => {
    <?php if (!empty($diagnosticos)): ?>
    mostrarDetalleDiag(<?= $diagnosticos[0]['id'] ?>);
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
