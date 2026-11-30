<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Historial de Movimientos – MASTI';
$moduloActivo = 'historial';

$pdo = getPDO();

// ── Filtros ───────────────────────────────────────────────
$buscar  = trim($_GET['buscar']  ?? '');
$modulo  = $_GET['modulo']  ?? '';
$tipo    = $_GET['tipo']    ?? '';
$fecha   = $_GET['fecha']   ?? '';
$tablaOrigen = trim($_GET['tabla_origen'] ?? '');
$registroId  = (int)($_GET['registro_id'] ?? 0);
$pagina  = max(1, (int)($_GET['pagina']    ?? 1));
$porPag  = max(5, min(50, (int)($_GET['por_pagina'] ?? 10)));

$where  = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[]  = '(m.descripcion LIKE ? OR m.codigo LIKE ? OR m.usuario LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($modulo !== '') {
    $where[]  = 'm.modulo = ?';
    $params[] = $modulo;
}
if ($tipo !== '') {
    $where[]  = 'm.tipo_movimiento = ?';
    $params[] = $tipo;
}
if ($fecha !== '') {
    $where[]  = 'DATE(m.fecha) = ?';
    $params[] = $fecha;
}
if ($tablaOrigen !== '' && $registroId > 0) {
    $where[]  = 'm.tabla_origen = ? AND m.registro_id = ?';
    $params[] = $tablaOrigen;
    $params[] = $registroId;
}

$whereSQL = implode(' AND ', $where);

// ── Total registros ────────────────────────────────────────
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM movimientos m WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

// ── Registros de la pagina ─────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT m.id, m.codigo, m.modulo, m.tipo_movimiento, m.estado, m.tipo_accion,
            m.tabla_origen, m.registro_id, m.descripcion, m.usuario, m.ip, m.fecha
     FROM movimientos m WHERE {$whereSQL}
     ORDER BY m.fecha DESC, m.id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$movimientos = $stmt->fetchAll();

// ── Estadisticas ───────────────────────────────────────────
$stats = $pdo->query("SELECT
    COUNT(*) AS total,
    SUM(estado = 'Completado') AS completados,
    SUM(estado = 'Pendiente') AS pendientes,
    SUM(DATE(fecha) = CURDATE()) AS hoy,
    COUNT(DISTINCT tabla_origen) AS modulos_activos
    FROM movimientos")->fetch();

// ── Listas para filtros ────────────────────────────────────
$modulosDisp    = $pdo->query("SELECT DISTINCT modulo FROM movimientos WHERE modulo IS NOT NULL ORDER BY modulo")->fetchAll(PDO::FETCH_COLUMN);
$tiposDisp      = $pdo->query("SELECT DISTINCT tipo_movimiento FROM movimientos WHERE tipo_movimiento IS NOT NULL ORDER BY tipo_movimiento")->fetchAll(PDO::FETCH_COLUMN);

// ── Helpers ────────────────────────────────────────────────
function classBadgeMov(string $modulo): string {
    return match($modulo) {
        'Prestamos'    => 'badge-mov-prestamo',
        'Diagnosticos' => 'badge-mov-diag',
        'Salidas'      => 'badge-mov-salida',
        'Equipos'      => 'badge-mov-equipo',
        'Entradas'     => 'badge-mov-entrada',
        'Plantillas', 'Documentos', 'Reportes' => 'badge-mov-diag',
        default        => 'badge-mov-equipo',
    };
}

function classBadgeTipoAcc(string $accion): string {
    return match($accion) {
        'CREAR'    => 'badge-acc-crear',
        'EDITAR'   => 'badge-acc-editar',
        'ELIMINAR' => 'badge-acc-eliminar',
        'VER'      => 'badge-acc-ver',
        default    => 'badge-acc-crear',
    };
}

function iconModulo(string $modulo): string {
    return match($modulo) {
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

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Historial de Movimientos</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-clock-history text-primary"></i> Historial de Movimientos</h1>
        <p>Registro completo de todas las acciones realizadas sobre los equipos y módulos del sistema.</p>
    </div>
</div>

<!-- Tarjetas estadísticas -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-clock-history"></i></div>
        <div>
            <div class="stat-label">Total movimientos</div>
            <div class="stat-value"><?= (int)$stats['total'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-label">Completados</div>
            <div class="stat-value"><?= (int)$stats['completados'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-hourglass-split"></i></div>
        <div>
            <div class="stat-label">Pendientes</div>
            <div class="stat-value"><?= (int)$stats['pendientes'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="bi bi-calendar-check"></i></div>
        <div>
            <div class="stat-label">Hoy</div>
            <div class="stat-value"><?= (int)$stats['hoy'] ?></div>
        </div>
    </div>
</div>

<!-- Filtros -->
<form id="filtroForm" method="GET" action="">
    <div class="filter-bar">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por código, descripción o usuario..."
               oninput="onSearch()">

        <select name="modulo" onchange="this.form.submit()">
            <option value="">Todos los módulos</option>
            <?php foreach ($modulosDisp as $m): ?>
            <option value="<?= htmlspecialchars($m) ?>" <?= $modulo===$m?'selected':'' ?>>
                <?= htmlspecialchars($m) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach ($tiposDisp as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= $tipo===$t?'selected':'' ?>>
                <?= htmlspecialchars($t) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>"
               onchange="this.form.submit()" title="Filtrar por fecha">

        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">

        <button type="submit" class="btn-primary-masti">
            <i class="bi bi-search"></i> Buscar
        </button>
        <a href="<?= BASE_URL ?>modulos/historial/index.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Limpiar
        </a>
    </div>
</form>

<!-- Tabla de movimientos -->
<div class="table-section">
    <div class="table-header">
        <h2>Registro de movimientos</h2>
        <div style="display:flex;gap:.5rem;align-items:center">
            <div class="dropdown">
                <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="#" onclick="generarReporteHistorial('xlsx'); return false;">
                        <i class="bi bi-file-earmark-excel text-success"></i> Exportar XLSX
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="table-meta">
        Mostrando <?= $total===0 ? 0 : $offset+1 ?> a <?= min($offset+$porPag, $total) ?>
        de <?= $total ?> registros
    </div>

    <div class="table-responsive">
        <table class="masti-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>Módulo</th>
                    <th>Tipo de movimiento</th>
                    <th>Descripción</th>
                    <th>Usuario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        No se encontraron movimientos
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($movimientos as $i => $mov): ?>
                <tr class="hist-row" onclick="location.href='<?= BASE_URL ?>modulos/historial/detalle.php?id=<?= $mov['id'] ?>'" style="cursor:pointer">
                    <td><?= $offset + $i + 1 ?></td>
                    <td style="font-family:monospace;font-weight:600;color:#16A34A">
                        <?= htmlspecialchars($mov['codigo'] ?? 'MV-?') ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.82rem">
                        <?= date('d/m/Y', strtotime($mov['fecha'])) ?><br>
                        <span class="text-muted"><?= date('H:i', strtotime($mov['fecha'])) ?></span>
                    </td>
                    <td>
                        <span class="badge-estado <?= classBadgeMov($mov['modulo'] ?? '') ?>">
                            <i class="bi <?= iconModulo($mov['modulo'] ?? '') ?> me-1"></i>
                            <?= htmlspecialchars($mov['modulo'] ?? $mov['tabla_origen']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($mov['tipo_movimiento'] ?? $mov['tipo_accion']) ?></td>
                    <td style="max-width:260px;font-size:.82rem">
                        <span title="<?= htmlspecialchars($mov['descripcion'] ?? '') ?>">
                            <?= htmlspecialchars(mb_substr($mov['descripcion'] ?? '', 0, 70)) ?>
                            <?= mb_strlen($mov['descripcion'] ?? '') > 70 ? '…' : '' ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge-estado badge-mov-equipo">
                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($mov['usuario'] ?? 'sistema') ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge-estado <?= $mov['estado']==='Completado' ? 'badge-acc-crear' : 'badge-acc-editar' ?>">
                            <i class="bi <?= $mov['estado']==='Completado' ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?> me-1"></i>
                            <?= htmlspecialchars($mov['estado']) ?>
                        </span>
                    </td>
                    <td onclick="event.stopPropagation()">
                        <a href="<?= BASE_URL ?>modulos/historial/detalle.php?id=<?= $mov['id'] ?>"
                           class="btn-action" title="Ver detalle completo">
                            <i class="bi bi-eye"></i>
                        </a>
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
                    <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&modulo=<?= urlencode($modulo) ?>&tipo=<?= urlencode($tipo) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina-1 ?>&por_pagina=<?= $porPag ?>">«</a>
                </li>
                <?php for ($p = max(1,$pagina-2); $p <= min($totalPags,$pagina+2); $p++): ?>
                <li class="page-item <?= $p===$pagina?'active':'' ?>">
                    <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&modulo=<?= urlencode($modulo) ?>&tipo=<?= urlencode($tipo) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $p ?>&por_pagina=<?= $porPag ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagina>=$totalPags?'disabled':'' ?>">
                    <a class="page-link" href="?buscar=<?= urlencode($buscar) ?>&modulo=<?= urlencode($modulo) ?>&tipo=<?= urlencode($tipo) ?>&fecha=<?= urlencode($fecha) ?>&pagina=<?= $pagina+1 ?>&por_pagina=<?= $porPag ?>">»</a>
                </li>
            </ul>
        </nav>
        <div class="per-page">
            Mostrar
            <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&modulo=<?= urlencode($modulo) ?>&tipo=<?= urlencode($tipo) ?>&fecha=<?= urlencode($fecha) ?>&pagina=1&por_pagina='+this.value">
                <?php foreach ([5,10,15,25,50] as $n): ?>
                <option value="<?= $n ?>" <?= $n===$porPag?'selected':'' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
            registros por página
        </div>
    </div>
</div>

<?php
$scriptExtra = '';
include __DIR__ . '/../../includes/footer.php';
?>
