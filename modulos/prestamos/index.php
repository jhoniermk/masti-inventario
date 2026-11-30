<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Prestamos – MASTI';
$moduloActivo = 'prestamos';

$pdo = getPDO();

// ── Parametros filtro ───────────────────────────────────────────
$buscar    = trim($_GET['buscar']     ?? '');
$estadoFlt = $_GET['estado']          ?? '';
$tipoFlt   = $_GET['tipo']            ?? '';
$fecha     = $_GET['fecha']           ?? '';
$pagina    = max(1, (int)($_GET['pagina']     ?? 1));
$porPag    = max(5, min(50, (int)($_GET['por_pagina'] ?? 10)));

// ── Construccion de consulta ────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(p.codigo LIKE ? OR c.placa LIKE ? OR c.serial LIKE ? OR c.modelo LIKE ? OR p.persona_recibe LIKE ? OR p.dependencia_destino LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}
if ($estadoFlt !== '') {
    $where[]  = 'p.estado = ?';
    $params[] = $estadoFlt;
}
if ($tipoFlt !== '') {
    $where[]  = 'p.tipo = ?';
    $params[] = $tipoFlt;
}
if ($fecha !== '') {
    $where[]  = 'DATE(p.fecha_prestamo) = ?';
    $params[] = $fecha;
}

$whereSQL = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM prestamos p JOIN computadores c ON c.id = p.computador_id WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

$stmt = $pdo->prepare(
    "SELECT p.id, p.codigo, p.tipo, p.persona_recibe, p.fecha_prestamo,
            p.fecha_devolucion_prev, p.estado, p.estado_inicial,
            c.id AS computador_id, c.tipo AS equipo_tipo, c.marca, c.modelo, c.placa
     FROM prestamos p
     JOIN computadores c ON c.id = p.computador_id
     WHERE {$whereSQL}
     ORDER BY p.fecha_prestamo DESC, p.id DESC
     LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$prestamos = $stmt->fetchAll();

// ── Estadisticas (ENUM: 1=Activo 2=Devuelto 3=Vencido) ─────────
$statsQ = $pdo->query("SELECT
    SUM(estado = 1)                       AS activos,
    SUM(estado = 2)                       AS devueltos,
    SUM(estado = 3)                       AS vencidos,
    SUM(DATE(fecha_prestamo) = CURDATE()) AS hoy
    FROM prestamos")->fetch();

// ── Computadores con estado de prestamo activo ─────────────────
$computadoresQ = $pdo->query(
    "SELECT c.id, c.tipo AS equipo_tipo, c.marca, c.modelo, c.serial, c.placa, c.estado,
            p.id AS prestamo_id, p.codigo AS prestamo_codigo, p.estado AS prestamo_estado,
            p.persona_recibe, p.fecha_devolucion_prev
     FROM computadores c
     LEFT JOIN prestamos p ON p.computador_id = c.id AND p.estado = 'Activo'
     ORDER BY c.tipo, c.marca, c.modelo"
)->fetchAll();

// ── Helpers ─────────────────────────────────────────────────────
function claseBadgeCond(string $e): string {
    return match($e) {
        'Bueno'   => 'badge-cond-bueno',
        'Regular' => 'badge-cond-regular',
        'Malo'    => 'badge-cond-malo',
        default   => 'badge-cond-bueno',
    };
}
function iconBadgeCond(string $e): string {
    return match($e) {
        'Bueno'   => 'bi-check-circle-fill',
        'Regular' => 'bi-dash-circle-fill',
        'Malo'    => 'bi-x-circle-fill',
        default   => 'bi-check-circle-fill',
    };
}
function claseBadgePres(string $e): string {
    return match($e) {
        'Activo'   => 'badge-pres-activo',
        'Devuelto' => 'badge-pres-devuelto',
        'Vencido'  => 'badge-pres-vencido',
        default    => 'badge-pres-activo',
    };
}
function iconBadgePres(string $e): string {
    return match($e) {
        'Activo'   => 'bi-check-circle-fill',
        'Devuelto' => 'bi-arrow-return-left',
        'Vencido'  => 'bi-exclamation-circle-fill',
        default    => 'bi-check-circle-fill',
    };
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Prestamos</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-arrow-left-right text-primary"></i> Prestamos</h1>
        <p>Registro, control y seguimiento de los equipos entregados o recibidos en calidad de prestamo.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/prestamos/crear.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Registrar prestamo
    </a>
</div>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-check-circle-fill"></i><span>Prestamo registrado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="this.closest('.alert').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-check-circle-fill"></i><span>Prestamo actualizado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="this.closest('.alert').remove()"></button>
</div>
<?php endif; ?>

<!-- Stat cards -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon orange"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="stat-label">Prestamos activos</div>
            <div class="stat-value"><?= (int)($statsQ['activos'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-box-seam"></i></div>
        <div>
            <div class="stat-label">Devueltos</div>
            <div class="stat-value"><?= (int)($statsQ['devueltos'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.12);color:#DC2626"><i class="bi bi-exclamation-circle-fill"></i></div>
        <div>
            <div class="stat-label">Vencidos</div>
            <div class="stat-value"><?= (int)($statsQ['vencidos'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="bi bi-truck"></i></div>
        <div>
            <div class="stat-label">Prestamos del dia</div>
            <div class="stat-value"><?= (int)($statsQ['hoy'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filtros -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar" style="flex-wrap:wrap;gap:.5rem .75rem">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por codigo, dependencia, serial, placa o equipo..."
               style="min-width:280px;flex:1" oninput="onSearch()">

        <select name="estado" onchange="this.form.submit()" style="min-width:140px">
            <option value="">Todos los estados</option>
            <?php foreach (['Activo','Devuelto','Vencido'] as $est): ?>
            <option value="<?= $est ?>" <?= $estadoFlt===$est?'selected':'' ?>><?= $est ?></option>
            <?php endforeach; ?>
        </select>

        <select name="tipo" onchange="this.form.submit()" style="min-width:140px">
            <option value="">Tipo de prestamo</option>
            <option value="Entregado" <?= $tipoFlt==='Entregado'?'selected':'' ?>>Entregado</option>
            <option value="Recibido"  <?= $tipoFlt==='Recibido'?'selected':'' ?>>Recibido</option>
        </select>

        <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>"
               onchange="this.form.submit()" title="Fecha de prestamo"
               style="min-width:145px">

        <input type="hidden" name="pagina"     value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">

        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Limpiar</a>
    </div>
</form>

<!-- Tabla + Panel -->
<div class="content-with-detail">
    <div class="content-main">
        <div class="table-section">
            <div class="table-header">
                <h2><i class="bi bi-file-earmark-text me-1 text-primary" style="font-size:1rem"></i> Listado de prestamos</h2>
                <div style="display:flex;gap:.5rem;align-items:center">
                    <div class="dropdown">
                        <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="generarReportePrestamos('xlsx'); return false;">
                                <i class="bi bi-file-earmark-excel text-success"></i> Exportar XLSX
                            </a></li>
                        </ul>
                    </div>
                    <button class="btn-primary-masti" onclick="abrirEnOO('prestamos', this)">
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
                            <th>Tipo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Equipo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Modelo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Placa <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Recibe / Usa <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Estado equipo <i class="bi bi-arrow-down-up text-muted" style="font-size:.65rem"></i></th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($prestamos)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No se encontraron prestamos
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($prestamos as $i => $p): ?>
                        <tr data-id="<?= $p['id'] ?>" onclick="mostrarDetallePrestamo(<?= $p['id'] ?>)">
                            <td><?= $offset + $i + 1 ?></td>
                            <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($p['fecha_prestamo'])) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border" style="font-size:.72rem">
                                    <?= htmlspecialchars($p['tipo']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($p['equipo_tipo']) ?></td>
                            <td><?= htmlspecialchars($p['modelo']) ?></td>
                            <td style="font-family:monospace;font-size:.8rem"><?= htmlspecialchars($p['placa']) ?></td>
                            <td><?= htmlspecialchars($p['persona_recibe']) ?></td>
                            <td>
                                <span class="badge-estado <?= claseBadgeCond($p['estado_inicial']) ?>">
                                    <i class="bi <?= iconBadgeCond($p['estado_inicial']) ?> me-1"></i><?= htmlspecialchars($p['estado_inicial']) ?>
                                </span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <button class="btn-action" title="Ver detalles"
                                            onclick="mostrarDetallePrestamo(<?= $p['id'] ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a class="btn-action edit" title="Editar"
                                       href="<?= BASE_URL ?>modulos/prestamos/editar.php?id=<?= $p['id'] ?>">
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

            <!-- Paginacion -->
            <div class="pagination-bar">
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $pagina<=1?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&tipo=<?= urlencode($tipoFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina-1 ?>&por_pagina=<?= $porPag ?>">«</a>
                        </li>
                        <?php for ($pg = max(1,$pagina-2); $pg <= min($totalPags,$pagina+2); $pg++): ?>
                        <li class="page-item <?= $pg===$pagina?'active':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&tipo=<?= urlencode($tipoFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pg ?>&por_pagina=<?= $porPag ?>"><?= $pg ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pagina>=$totalPags?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&tipo=<?= urlencode($tipoFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina+1 ?>&por_pagina=<?= $porPag ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <div class="per-page">
                    Mostrar
                    <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estadoFlt) ?>&tipo=<?= urlencode($tipoFlt) ?>&fecha=<?= urlencode($fecha) ?>&pagina=1&por_pagina='+this.value">
                        <?php foreach ([5,10,15,25,50] as $n): ?>
                        <option value="<?= $n ?>" <?= $n===$porPag?'selected':'' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                    registros por pagina
                </div>
            </div>
        </div>

        <!-- Computadores de la Oficina -->
        <div class="table-section mt-3">
            <div class="table-header">
                <h2><i class="bi bi-pc-display me-1 text-primary" style="font-size:1rem"></i> Computadores de la Oficina</h2>
                <span class="text-muted" style="font-size:.8rem"><?= count($computadoresQ) ?> equipos en total</span>
            </div>
            <div class="row g-2 p-3">
                <?php foreach ($computadoresQ as $comp): ?>
                <?php
                    $disponible = empty($comp['prestamo_id']);
                    $iconoTipo  = match($comp['equipo_tipo']) {
                        'Portatil','Portátil' => 'bi-laptop',
                        'Todo en Uno'         => 'bi-display',
                        default               => 'bi-pc-display',
                    };
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-2 d-flex align-items-center gap-2" style="font-size:.82rem;background:var(--card-bg)">
                        <div style="width:36px;height:36px;border-radius:8px;background:<?= $disponible ? 'rgba(16,185,129,.1)' : 'rgba(249,115,22,.1)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            <i class="bi <?= $iconoTipo ?>" style="color:<?= $disponible ? '#059669' : '#EA580C' ?>;font-size:1rem"></i>
                        </div>
                        <div style="flex:1;min-width:0">
                            <div class="fw-semibold text-truncate"><?= htmlspecialchars($comp['marca'] . ' ' . $comp['modelo']) ?></div>
                            <div class="text-muted" style="font-family:monospace;font-size:.75rem"><?= htmlspecialchars($comp['placa']) ?></div>
                            <?php if (!$disponible): ?>
                            <div style="font-size:.72rem;color:#EA580C">
                                <i class="bi bi-person-fill me-1"></i><?= htmlspecialchars($comp['persona_recibe']) ?>
                                <?php if ($comp['fecha_devolucion_prev']): ?>
                                — devol. <?= date('d/m/Y', strtotime($comp['fecha_devolucion_prev'])) ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($disponible): ?>
                        <a href="<?= BASE_URL ?>modulos/prestamos/crear.php?computador_id=<?= $comp['id'] ?>"
                           class="btn-primary-masti" style="padding:.25rem .6rem;font-size:.75rem;white-space:nowrap"
                           title="Registrar prestamo">
                            <i class="bi bi-plus-lg"></i> Prestar
                        </a>
                        <?php else: ?>
                        <a href="<?= BASE_URL ?>modulos/prestamos/editar.php?id=<?= $comp['prestamo_id'] ?>"
                           class="btn-outline-masti" style="padding:.25rem .6rem;font-size:.75rem;white-space:nowrap"
                           title="Ver prestamo activo">
                            <i class="bi bi-eye"></i> Ver
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Panel lateral -->
    <div id="detailPanel">
        <div class="detail-header d-flex justify-content-between align-items-center">
            <h3>Detalle del prestamo</h3>
        </div>
        <div class="detail-fields d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
            <i class="bi bi-cursor fs-2 mb-2"></i>
            <p style="font-size:.82rem">Haz clic en un prestamo para ver sus detalles aqui.</p>
        </div>
    </div>
</div>

<script>
function mostrarDetallePrestamo(id) {
    fetch(`${BASE_URL}api/prestamos.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { mostrarToast(data.error, 'error'); return; }
            renderDetallePrestamo(data);
            document.querySelectorAll('.masti-table tbody tr').forEach(tr => {
                tr.classList.toggle('selected', tr.dataset.id == id);
            });
            const panel = document.getElementById('detailPanel');
            if (panel) panel.classList.add('show');
        })
        .catch(() => mostrarToast('Error al cargar detalles', 'error'));
}

function renderDetallePrestamo(d) {
    const dotMap = { 'Activo': 'ok', 'Devuelto': 'info', 'Vencido': 'bad' };
    const tipoDesc = d.tipo === 'Entregado' ? 'Entregado por la oficina' : 'Recibido en la oficina';
    const fmtFecha = (s) => s
        ? new Date(s + 'T00:00:00').toLocaleDateString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric'})
        : '—';
    const tipoEquipo = d.equipo_tipo || '';

    eqdPanel({
        eyebrow: 'Detalle del préstamo',
        icono:   'bi-arrow-left-right',
        estado:  d.estado,
        dot:     dotMap[d.estado] || 'ok',
        titulo:  `${d.marca} ${d.modelo}`,
        chips: [
            tipoEquipo ? { icono: EQD_ICONO_TIPO[tipoEquipo] || 'bi-pc-display', texto: tipoEquipo } : null,
            { icono: 'bi-tag',              texto: d.placa },
            { icono: 'bi-arrow-left-right', texto: d.codigo },
        ],
        secciones: [
            { titulo: 'Identificación', html: eqdLista([
                eqdFila('bi-upc-scan', 'Serial', d.serial, { copiable: true, mono: true }),
                eqdFila('bi-tag',      'Placa',  d.placa,  { copiable: true, mono: true }),
            ])},
            { titulo: 'Préstamo', html: eqdLista([
                eqdFila('bi-arrow-left-right', 'Tipo de préstamo', tipoDesc),
                d.dependencia_origen  ? eqdFila('bi-building',      'Dependencia origen',  d.dependencia_origen)  : '',
                d.dependencia_destino ? eqdFila('bi-building-fill', 'Dependencia destino', d.dependencia_destino) : '',
                d.persona_entrega     ? eqdFila('bi-person',        'Persona que entrega', d.persona_entrega)     : '',
                eqdFila('bi-person-check', 'Persona que recibe', d.persona_recibe),
            ])},
            { titulo: 'Fechas y estado', html: eqdLista([
                eqdFila('bi-calendar',       'Fecha de préstamo',           fmtFecha(d.fecha_prestamo)),
                eqdFila('bi-calendar-check', 'Fecha prevista de devolución', fmtFecha(d.fecha_devolucion_prev)),
                d.fecha_devolucion_real ? eqdFila('bi-calendar2-check', 'Fecha de devolución real', fmtFecha(d.fecha_devolucion_real)) : '',
                eqdFila('bi-shield-check',   'Estado inicial',              d.estado_inicial),
            ])},
            d.accesorios ? { titulo: 'Accesorios', html: eqdTiles([
                eqdTile('bi-paperclip', 'Accesorios', d.accesorios, true, true),
            ])} : null,
            d.observaciones ? { titulo: 'Observaciones', html: eqdNota(d.observaciones) } : null,
        ],
        acciones: `
            <a href="${BASE_URL}modulos/equipos/detalle.php?id=${d.computador_id}" class="btn-primary-masti">
                <i class="bi bi-eye"></i> Ver detalles del equipo
            </a>
            <a href="${BASE_URL}modulos/prestamos/editar.php?id=${d.id}" class="btn-outline-masti">
                <i class="bi bi-pencil"></i> Editar préstamo
            </a>`,
    });
}

document.addEventListener('DOMContentLoaded', () => {
    <?php if (!empty($prestamos)): ?>
    mostrarDetallePrestamo(<?= $prestamos[0]['id'] ?>);
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
