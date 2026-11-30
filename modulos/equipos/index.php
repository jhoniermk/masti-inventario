<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Equipos de la Oficina – MASTI';
$moduloActivo = 'equipos';

$pdo = getPDO();

// ── Parámetros de búsqueda y paginación ───────
$buscar  = trim($_GET['buscar'] ?? '');
$tipo    = $_GET['tipo']    ?? '';
$estado  = $_GET['estado']  ?? '';
$pagina  = max(1, (int)($_GET['pagina'] ?? 1));
$porPag  = max(5, min(50, (int)($_GET['por_pagina'] ?? 8)));

// ── Construcción de consulta con filtros ───────
$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ? OR placa LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like, $like]);
}
if ($tipo !== '') {
    $where[]  = 'tipo = ?';
    $params[] = $tipo;
}
if ($estado !== '') {
    $where[]  = 'estado = ?';
    $params[] = $estado;
}

$whereSQL = implode(' AND ', $where);

// ── Total registros ────────────────────────────
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM computadores WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

// ── Registros de la página ─────────────────────
$stmt = $pdo->prepare(
    "SELECT id, tipo, marca, modelo, serial, placa, estado
     FROM computadores WHERE {$whereSQL}
     ORDER BY id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$equipos = $stmt->fetchAll();

// ── Estadísticas tarjetas ──────────────────────
$statsQ = $pdo->query("SELECT
    COUNT(*) as total,
    SUM(estado IN ('Bueno','Regular')) as operativos,
    SUM(estado = 'En mantenimiento') as mantenimiento,
    SUM(estado = 'Fuera de servicio') as fuera_servicio
    FROM computadores")->fetch();

// Función para clase de badge
function claseBadge(string $estado): string {
    return match($estado) {
        'Bueno'            => 'badge-bueno',
        'Regular'          => 'badge-regular',
        'Malo'             => 'badge-malo',
        'En mantenimiento' => 'badge-mantenimiento',
        'Fuera de servicio'=> 'badge-servicio',
        default            => 'badge-regular',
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
        <li class="breadcrumb-item active">Equipos de la Oficina</li>
    </ol>
</nav>

<!-- Encabezado de página -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-person-badge text-primary"></i> Equipos de la Oficina</h1>
        <p>Registro, consulta y administración de los computadores de la oficina de Gestión Informática.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/equipos/crear.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Agregar computador
    </a>
</div>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertCreado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Computador registrado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertCreado').remove()"></button>
</div>
<?php endif; ?>

<!-- Tarjetas estadísticas -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-pc-display"></i></div>
        <div>
            <div class="stat-label">Total de equipos</div>
            <div class="stat-value"><?= (int)$statsQ['total'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Equipos operativos</div>
            <div class="stat-value"><?= (int)$statsQ['operativos'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-tools"></i></div>
        <div>
            <div class="stat-label">En mantenimiento</div>
            <div class="stat-value"><?= (int)$statsQ['mantenimiento'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div>
            <div class="stat-label">Fuera de servicio</div>
            <div class="stat-value"><?= (int)$statsQ['fuera_servicio'] ?></div>
        </div>
    </div>
</div>

<!-- Filtros de búsqueda -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por marca, modelo, serial o placa..."
               oninput="onSearch()">

        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach (['Torre','Portátil','Todo en Uno'] as $t): ?>
            <option value="<?= $t ?>" <?= $tipo===$t?'selected':'' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>

        <select name="estado" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <?php foreach (['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'] as $e): ?>
            <option value="<?= $e ?>" <?= $estado===$e?'selected':'' ?>><?= $e ?></option>
            <?php endforeach; ?>
        </select>

        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">

        <button type="submit" class="btn-primary-masti">
            <i class="bi bi-search"></i> Buscar
        </button>
        <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Limpiar
        </a>
    </div>
</form>

<!-- Tabla + panel de detalles -->
<div class="content-with-detail">

    <!-- Tabla principal -->
    <div class="content-main">
        <div class="table-section">
            <!-- Encabezado tabla -->
            <div class="table-header">
                <h2>Listado de computadores</h2>
                <div style="display:flex;gap:.5rem;align-items:center">
                    <div class="dropdown">
                        <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-file-earmark-text"></i> Generar reporte
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="#" onclick="generarReporte('pdf'); return false;">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i> Exportar PDF
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="#" onclick="generarReporte('excel'); return false;">
                                    <i class="bi bi-file-earmark-excel text-success"></i> Exportar Excel
                                </a>
                            </li>
                        </ul>
                    </div>
                    <button class="btn-primary-masti" onclick="abrirEnOO('equipos', this)">
                        <i class="bi bi-pencil-square"></i> Editar en ONLYOFFICE
                    </button>
                </div>
            </div>

            <!-- Meta: "mostrando X a Y de Z registros" -->
            <div class="table-meta">
                Mostrando <?= $total === 0 ? 0 : $offset+1 ?> a <?= min($offset+$porPag, $total) ?>
                de <?= $total ?> registros
            </div>

            <!-- Tabla -->
            <div class="table-responsive">
                <table class="masti-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tipo</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Serial</th>
                            <th>Placa</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($equipos)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No se encontraron computadores
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($equipos as $i => $eq): ?>
                        <tr data-id="<?= $eq['id'] ?>" onclick="mostrarDetalle(<?= $eq['id'] ?>)">
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= htmlspecialchars($eq['tipo']) ?></td>
                            <td><?= htmlspecialchars($eq['marca']) ?></td>
                            <td><?= htmlspecialchars($eq['modelo']) ?></td>
                            <td style="font-family:monospace"><?= htmlspecialchars($eq['serial']) ?></td>
                            <td style="font-family:monospace"><?= htmlspecialchars($eq['placa']) ?></td>
                            <td>
                                <span class="badge-estado <?= claseBadge($eq['estado']) ?>">
                                    <?= htmlspecialchars($eq['estado']) ?>
                                </span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <a class="btn-action" title="Ver detalles"
                                       href="<?= BASE_URL ?>modulos/equipos/detalle.php?id=<?= $eq['id'] ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a class="btn-action edit" title="Editar"
                                       href="<?= BASE_URL ?>modulos/equipos/editar.php?id=<?= $eq['id'] ?>">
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
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&tipo=<?= urlencode($tipo) ?>&estado=<?= urlencode($estado) ?>&pagina=<?= $pagina-1 ?>&por_pagina=<?= $porPag ?>">«</a>
                        </li>
                        <?php for ($p = max(1,$pagina-2); $p <= min($totalPags,$pagina+2); $p++): ?>
                        <li class="page-item <?= $p===$pagina?'active':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&tipo=<?= urlencode($tipo) ?>&estado=<?= urlencode($estado) ?>&pagina=<?= $p ?>&por_pagina=<?= $porPag ?>"><?= $p ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pagina>=$totalPags?'disabled':'' ?>">
                            <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&tipo=<?= urlencode($tipo) ?>&estado=<?= urlencode($estado) ?>&pagina=<?= $pagina+1 ?>&por_pagina=<?= $porPag ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <div class="per-page">
                    Mostrar
                    <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&tipo=<?= urlencode($tipo) ?>&estado=<?= urlencode($estado) ?>&pagina=1&por_pagina='+this.value">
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
            <h3>Detalle del equipo</h3>
        </div>
        <div class="detail-fields d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
            <i class="bi bi-cursor fs-2 mb-2"></i>
            <p style="font-size:.82rem">Haz clic en un computador para ver sus detalles aquí.</p>
        </div>
    </div>

</div><!-- /.content-with-detail -->


<?php
// Abrir detalle del primer equipo automáticamente
$primerID = !empty($equipos) ? $equipos[0]['id'] : 0;
$scriptExtra = $primerID ? "<script>document.addEventListener('DOMContentLoaded',()=>mostrarDetalle({$primerID}));</script>" : '';
include __DIR__ . '/../../includes/footer.php';
?>
