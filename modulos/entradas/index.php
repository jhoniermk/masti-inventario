<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Entradas por Diagnóstico – MASTI';
$moduloActivo = 'entradas';

$pdo = getPDO();

$vista = ($_GET['vista'] ?? 'entradas') === 'solicitudes' ? 'solicitudes' : 'entradas';

$pendientesSolicitudes = (int)$pdo->query(
    "SELECT COUNT(*) FROM ticket_solicitudes WHERE estado = 'Pendiente'"
)->fetchColumn();

if ($vista === 'solicitudes') {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $solEstado = $_GET['sol_estado'] ?? '';
    $solWhere  = ['1=1'];
    $solParams = [];
    if ($solEstado !== '') {
        $solWhere[]  = 'estado = ?';
        $solParams[] = $solEstado;
    }
    $solWhereSQL = implode(' AND ', $solWhere);
    $stmtSol = $pdo->prepare(
        "SELECT id, ticket_numero, ticket_asunto, quien_entrega, contacto, estado,
                motivo_rechazo, entrada_id, staff_nombre, creado_en
         FROM ticket_solicitudes WHERE {$solWhereSQL}
         ORDER BY creado_en DESC LIMIT 100"
    );
    $stmtSol->execute($solParams);
    $solicitudes = $stmtSol->fetchAll();

    include __DIR__ . '/../../includes/header.php';
    include __DIR__ . '/../../includes/sidebar.php';
    include __DIR__ . '/../../includes/topbar.php';
    include __DIR__ . '/_solicitudes.php';
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

// ── Parámetros ──────────────────────────────────────
$buscar      = trim($_GET['buscar']      ?? '');
$estado      = $_GET['estado']           ?? '';
$dependencia = $_GET['dependencia']      ?? '';
$fecha       = $_GET['fecha']            ?? '';
$pagina      = max(1, (int)($_GET['pagina']     ?? 1));
$porPag      = max(5, min(50, (int)($_GET['por_pagina'] ?? 8)));

// ── Construcción de consulta ────────────────────────
$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(dependencia LIKE ? OR serial LIKE ? OR placa LIKE ? OR quien_entrega LIKE ? OR modelo LIKE ? OR codigo LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}
if ($estado !== '') {
    $where[]  = 'estado = ?';
    $params[] = $estado;
}
if ($dependencia !== '') {
    $where[]  = 'dependencia = ?';
    $params[] = $dependencia;
}
switch ($fecha) {
    case 'hoy':    $where[] = 'DATE(fecha_ingreso) = CURDATE()'; break;
    case 'semana': $where[] = 'fecha_ingreso >= DATE_SUB(NOW(), INTERVAL 7 DAY)'; break;
    case 'mes':    $where[] = 'fecha_ingreso >= DATE_SUB(NOW(), INTERVAL 30 DAY)'; break;
}

$whereSQL = implode(' AND ', $where);

// ── Total ───────────────────────────────────────────
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM entradas WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

// ── Registros de la página ──────────────────────────
$stmt = $pdo->prepare(
    "SELECT id, codigo, ticket_numero, tipo, marca, modelo, serial, placa,
            dependencia, quien_entrega, estado, fecha_ingreso
     FROM entradas WHERE {$whereSQL}
     ORDER BY fecha_ingreso DESC, id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$entradas = $stmt->fetchAll();

// ── Estadísticas (posición ENUM: 1=Pendiente 2=En revisión 3=Recibido 4=Entregado)
$statsQ = $pdo->query("SELECT
    SUM(DATE(fecha_ingreso) = CURDATE()) AS hoy,
    SUM(estado = 1)                      AS pendientes,
    SUM(estado = 2)                      AS en_revision,
    SUM(estado = 4)                      AS entregados
    FROM entradas")->fetch();

// ── Dependencias para filtro ────────────────────────
$dependencias = $pdo->query(
    "SELECT DISTINCT dependencia FROM entradas ORDER BY dependencia"
)->fetchAll(PDO::FETCH_COLUMN);

// ── Helper badge ────────────────────────────────────
function claseBadgeEntrada(string $e): string {
    return match($e) {
        'Pendiente'   => 'badge-ent-pendiente',
        'En revisión' => 'badge-ent-revision',
        'Recibido'    => 'badge-ent-recibido',
        'Entregado'   => 'badge-ent-entregado',
        default       => 'badge-ent-pendiente',
    };
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Entradas por Diagnóstico</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-box-arrow-in-down text-primary"></i> Entradas por Diagnóstico</h1>
        <p>Registro, recepción y seguimiento de los computadores que ingresan para revisión técnica.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/entradas/crear.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Registrar entrada
    </a>
</div>

<!-- Pestañas -->
<div class="tabs-masti mb-3">
    <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="tab-masti active">
        <i class="bi bi-box-arrow-in-down"></i> Entradas
    </a>
    <a href="<?= BASE_URL ?>modulos/entradas/index.php?vista=solicitudes" class="tab-masti">
        <i class="bi bi-ticket-detailed"></i> Solicitudes desde tickets
        <?php if ($pendientesSolicitudes > 0): ?>
        <span class="tab-badge"><?= $pendientesSolicitudes ?></span>
        <?php endif; ?>
    </a>
</div>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertCreado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Entrada registrada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertCreado').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertEditado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Entrada actualizada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertEditado').remove()"></button>
</div>
<?php endif; ?>

<!-- Tarjetas estadísticas -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-pc-display"></i></div>
        <div>
            <div class="stat-label">Ingresos del día</div>
            <div class="stat-value"><?= (int)($statsQ['hoy'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-clock"></i></div>
        <div>
            <div class="stat-label">Pendientes de diagnóstico</div>
            <div class="stat-value"><?= (int)($statsQ['pendientes'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-wrench-adjustable"></i></div>
        <div>
            <div class="stat-label">En revisión</div>
            <div class="stat-value"><?= (int)($statsQ['en_revision'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Entregados</div>
            <div class="stat-value"><?= (int)($statsQ['entregados'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filtros -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar" style="flex-wrap:wrap;gap:.5rem .75rem">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por dependencia, serial, placa o responsable..."
               style="min-width:260px;flex:1"
               oninput="onSearch()">

        <select name="estado" onchange="this.form.submit()" style="min-width:140px">
            <option value="">Todos los estados</option>
            <?php foreach (['Pendiente','En revisión','Recibido','Entregado'] as $e): ?>
            <option value="<?= $e ?>" <?= $estado===$e?'selected':'' ?>><?= $e ?></option>
            <?php endforeach; ?>
        </select>

        <select name="dependencia" onchange="this.form.submit()" style="min-width:190px">
            <option value="">Todas las dependencias</option>
            <?php foreach ($dependencias as $dep): ?>
            <option value="<?= htmlspecialchars($dep) ?>" <?= $dependencia===$dep?'selected':'' ?>><?= htmlspecialchars($dep) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="fecha" onchange="this.form.submit()" style="min-width:130px">
            <option value="">Todas las fechas</option>
            <option value="hoy"    <?= $fecha==='hoy'   ?'selected':'' ?>>Hoy</option>
            <option value="semana" <?= $fecha==='semana'?'selected':'' ?>>Esta semana</option>
            <option value="mes"    <?= $fecha==='mes'   ?'selected':'' ?>>Este mes</option>
        </select>

        <input type="hidden" name="pagina"     value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">

        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Limpiar</a>
    </div>
</form>

<!-- Tabla + Panel detalle -->
<div class="content-with-detail">

    <!-- Tabla principal -->
    <div class="content-main">
        <div class="table-section">
            <div class="table-header">
                <h2>Listado de entradas</h2>
                <div style="display:flex;gap:.5rem;align-items:center">
                    <div class="dropdown">
                        <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-file-earmark-text"></i> Generar reporte
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="#" onclick="generarReporteEntradas('pdf'); return false;">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i> Exportar PDF
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="#" onclick="generarReporteEntradas('excel'); return false;">
                                    <i class="bi bi-file-earmark-excel text-success"></i> Exportar Excel
                                </a>
                            </li>
                        </ul>
                    </div>
                    <button class="btn-primary-masti" onclick="abrirEnOO('entradas', this)">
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
                            <th>Fecha</th>
                            <th>Ticket</th>
                            <th>Dependencia</th>
                            <th>Quien entrega</th>
                            <th>Equipo</th>
                            <th>Modelo</th>
                            <th>Serial</th>
                            <th>Placa</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($entradas)): ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No se encontraron entradas
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($entradas as $i => $en): ?>
                        <tr data-id="<?= $en['id'] ?>" onclick="mostrarDetalleEntrada(<?= $en['id'] ?>)">
                            <td><?= $offset + $i + 1 ?></td>
                            <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($en['fecha_ingreso'])) ?></td>
                            <td><?php if ($en['ticket_numero']):
                                $urlTk = urlTicketOsTicket($en['ticket_numero']);
                            ?><?php if ($urlTk): ?><a href="<?= htmlspecialchars($urlTk) ?>" target="_blank" rel="noopener" class="link-ticket" onclick="event.stopPropagation()">#<?= htmlspecialchars($en['ticket_numero']) ?></a><?php else: ?>#<?= htmlspecialchars($en['ticket_numero']) ?><?php endif; else: ?><span class="text-muted">—</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($en['dependencia']) ?></td>
                            <td><?= htmlspecialchars($en['quien_entrega']) ?></td>
                            <td><?= htmlspecialchars($en['tipo']) ?></td>
                            <td><?= htmlspecialchars($en['modelo']) ?></td>
                            <td style="font-family:monospace"><?= htmlspecialchars($en['serial']) ?></td>
                            <td style="font-family:monospace"><?= htmlspecialchars($en['placa']) ?></td>
                            <td>
                                <span class="badge-estado <?= claseBadgeEntrada($en['estado']) ?>">
                                    <?= htmlspecialchars($en['estado']) ?>
                                </span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <a class="btn-action" title="Ver detalles"
                                       href="<?= BASE_URL ?>modulos/entradas/detalle.php?id=<?= $en['id'] ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a class="btn-action edit" title="Editar"
                                       href="<?= BASE_URL ?>modulos/entradas/editar.php?id=<?= $en['id'] ?>">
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
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estado) ?>&dependencia=<?= urlencode($dependencia) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina-1 ?>&por_pagina=<?= $porPag ?>">«</a>
                        </li>
                        <?php for ($p = max(1,$pagina-2); $p <= min($totalPags,$pagina+2); $p++): ?>
                        <li class="page-item <?= $p===$pagina?'active':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estado) ?>&dependencia=<?= urlencode($dependencia) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $p ?>&por_pagina=<?= $porPag ?>"><?= $p ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pagina>=$totalPags?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estado) ?>&dependencia=<?= urlencode($dependencia) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina+1 ?>&por_pagina=<?= $porPag ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <div class="per-page">
                    Mostrar
                    <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&estado=<?= urlencode($estado) ?>&dependencia=<?= urlencode($dependencia) ?>&fecha=<?= urlencode($fecha) ?>&pagina=1&por_pagina='+this.value">
                        <?php foreach ([5,8,10,15,25,50] as $n): ?>
                        <option value="<?= $n ?>" <?= $n===$porPag?'selected':'' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                    registros por página
                </div>
            </div>
        </div>
    </div><!-- /.content-main -->

    <!-- Panel lateral de detalles -->
    <div id="detailPanel">
        <div class="detail-header d-flex justify-content-between align-items-center">
            <h3>Detalle del ingreso</h3>
        </div>
        <div class="detail-fields d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
            <i class="bi bi-cursor fs-2 mb-2"></i>
            <p style="font-size:.82rem">Haz clic en una entrada para ver sus detalles aquí.</p>
        </div>
    </div>

</div><!-- /.content-with-detail -->

<script>
function mostrarDetalleEntrada(id) {
    fetch(`${BASE_URL}api/entradas.php?action=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { mostrarToast(data.error, 'error'); return; }
            renderDetalleEntrada(data);
            document.querySelectorAll('.masti-table tbody tr').forEach(tr => {
                tr.classList.toggle('selected', tr.dataset.id == id);
            });
            const panel = document.getElementById('detailPanel');
            if (panel) panel.classList.add('show');
        })
        .catch(() => mostrarToast('Error al cargar detalles', 'error'));
}

function renderDetalleEntrada(e) {
    const dotMap = { 'Pendiente': 'warn', 'En revisión': 'info', 'Recibido': 'ok', 'Entregado': 'neutral' };
    const fechaFmt = e.fecha_ingreso
        ? new Date(e.fecha_ingreso).toLocaleString('es-CO', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})
        : '—';

    eqdPanel({
        eyebrow: 'Detalle del ingreso',
        icono:   'bi-box-arrow-in-down',
        estado:  e.estado,
        dot:     dotMap[e.estado] || 'warn',
        titulo:  `${e.marca} ${e.modelo}`,
        chips: [
            { icono: EQD_ICONO_TIPO[e.tipo] || 'bi-pc-display', texto: e.tipo },
            { icono: 'bi-tag',              texto: e.placa },
            { icono: 'bi-ticket-detailed',  texto: e.codigo },
        ],
        secciones: [
            { titulo: 'Identificación', html: eqdLista([
                eqdFila('bi-upc-scan', 'Serial', e.serial, { copiable: true, mono: true }),
                eqdFila('bi-tag',      'Placa',  e.placa,  { copiable: true, mono: true }),
                e.ticket_numero ? eqdFila('bi-ticket-detailed', 'Ticket', e.ticket_url
                    ? `<a href="${e.ticket_url}" target="_blank" rel="noopener" class="link-ticket">#${esc(String(e.ticket_numero))}</a>`
                    : '#' + esc(String(e.ticket_numero)), { html: true }) : '',
            ])},
            { titulo: 'Remitente', html: eqdLista([
                eqdFila('bi-building', 'Dependencia',   e.dependencia),
                eqdFila('bi-person',   'Quien entrega', e.quien_entrega),
                e.cargo    ? eqdFila('bi-briefcase', 'Cargo',    e.cargo)    : '',
                e.contacto ? eqdFila('bi-telephone', 'Contacto', e.contacto) : '',
            ])},
            { titulo: 'Detalles del ingreso', html: eqdTiles([
                eqdTile('bi-chat-text', 'Motivo de ingreso', e.motivo, true, true),
                e.accesorios ? eqdTile('bi-paperclip', 'Accesorios', e.accesorios, true) : '',
            ])},
        ],
        meta: `Ingresó el ${fechaFmt}`,
        acciones: `
            <a href="${BASE_URL}modulos/entradas/detalle.php?id=${e.id}" class="btn-primary-masti">
                <i class="bi bi-eye"></i> Ver detalles
            </a>
            <button type="button" id="btn-enviar-diag" onclick="enviarADiagnostico(${e.id}, this)" class="btn-outline-masti">
                <i class="bi bi-plus-circle"></i> Agregar a Diagnósticos Técnicos
            </button>
            <a href="${BASE_URL}modulos/entradas/editar.php?id=${e.id}" class="btn-outline-masti">
                <i class="bi bi-pencil"></i> Editar entrada
            </a>`,
    });
}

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
            // Ir a la lista de Diagnósticos Técnicos filtrada por el ticket, para ver el registro
            window.location.href = `${BASE_URL}modulos/diagnosticos/index.php?buscar=${encodeURIComponent(data.codigo)}`
                + (data.ya_existia ? '' : '&msg=creado');
        })
        .catch(err => {
            mostrarToast(err.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-plus-circle"></i> Agregar a Diagnósticos Técnicos';
        });
}


document.addEventListener('DOMContentLoaded', () => {
    <?php if (!empty($entradas)): ?>
    mostrarDetalleEntrada(<?= $entradas[0]['id'] ?>);
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
