<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/insumos_helpers.php';

$tituloPagina = 'Insumos – MASTI';
$moduloActivo = 'insumos';

$pdo = getPDO();

// ── Filtros ───────────────────────────────────────────────
$buscar = trim($_GET['buscar'] ?? '');
$tipo   = $_GET['tipo'] ?? '';
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$porPag = max(5, min(50, (int)($_GET['por_pagina'] ?? 10)));

$where  = ['1=1'];
$params = [];
if ($buscar !== '') {
    $where[]  = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ?)';
    $like     = "%{$buscar}%";
    $params   = [$like, $like, $like];
}
if (in_array($tipo, ['SSD','HDD','NVMe'], true)) {
    $where[]  = 'tipo = ?';
    $params[] = $tipo;
} else {
    $tipo = '';
}
$whereSQL = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM insumos WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

$stmt = $pdo->prepare(
    "SELECT id, tipo, marca, modelo, capacidad_gb, serial, estado, creado_en,
            (SELECT u.ticket FROM insumos_usos u WHERE u.insumo_id = insumos.id LIMIT 1) AS uso_ticket,
            (SELECT u.placa  FROM insumos_usos u WHERE u.insumo_id = insumos.id LIMIT 1) AS uso_placa
     FROM insumos WHERE {$whereSQL}
     ORDER BY creado_en DESC, id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$insumos = $stmt->fetchAll();

$stats = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(tipo='SSD'),0)  AS ssd,
    COALESCE(SUM(tipo='HDD'),0)  AS hdd,
    COALESCE(SUM(tipo='NVMe'),0) AS nvme
    FROM insumos")->fetch();

function estiloTipoDisco(string $t): string {
    return match ($t) {
        'SSD'  => 'background:#DCFCE7;color:#15803D',
        'NVMe' => 'background:#EDE9FE;color:#6D28D9',
        'HDD'  => 'background:#FEF3C7;color:#B45309',
        default => 'background:#F3F4F6;color:#374151',
    };
}

function claseBadgeEstadoDisco(string $estado): string {
    return match ($estado) {
        'Bueno'   => 'badge-bueno',
        'Regular' => 'badge-regular',
        'Malo'    => 'badge-malo',
        default   => 'badge-regular',
    };
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';

$qs = fn(int $p) => '?buscar=' . urlencode($buscar) . '&tipo=' . urlencode($tipo) . "&pagina={$p}&por_pagina={$porPag}";
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Insumos</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-device-hdd text-primary"></i> Insumos</h1>
        <p>Registro de discos duros (SSD, HDD y NVMe) disponibles para los equipos.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/insumos/crear.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Registrar disco
    </a>
</div>

<?php $tabActiva = 'discos'; include __DIR__ . '/_tabs.php'; ?>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Disco registrado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertMsg').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Disco actualizado correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertMsg').remove()"></button>
</div>
<?php endif; ?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-device-hdd"></i></div>
        <div><div class="stat-label">Total de discos</div><div class="stat-value"><?= (int)$stats['total'] ?></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-device-ssd"></i></div>
        <div><div class="stat-label">SSD</div><div class="stat-value"><?= (int)$stats['ssd'] ?></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-hdd"></i></div>
        <div><div class="stat-label">HDD</div><div class="stat-value"><?= (int)$stats['hdd'] ?></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="bi bi-lightning-charge-fill"></i></div>
        <div><div class="stat-label">NVMe</div><div class="stat-value"><?= (int)$stats['nvme'] ?></div></div>
    </div>
</div>

<form id="filtroForm" method="GET" action="">
    <div class="filter-bar">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por marca, modelo o serial..." oninput="onSearch()">
        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach (['SSD','HDD','NVMe'] as $t): ?>
            <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">
        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/insumos/index.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Limpiar
        </a>
    </div>
</form>

<div class="table-section">
    <div class="table-header">
        <h2>Listado de discos</h2>
        <div class="dropdown">
            <button class="btn-primary-masti dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-file-earmark-arrow-down"></i> Exportar
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#" onclick="generarReporteInsumos('xlsx'); return false;">
                    <i class="bi bi-file-earmark-excel text-success"></i> Exportar Excel (XLSX)
                </a></li>
                <li><a class="dropdown-item" href="#" onclick="abrirModalPdfInsumos(); return false;">
                    <i class="bi bi-file-earmark-pdf text-danger"></i> Exportar PDF
                </a></li>
            </ul>
        </div>
    </div>
    <div class="table-meta">
        Mostrando <?= $total === 0 ? 0 : $offset + 1 ?> a <?= min($offset + $porPag, $total) ?> de <?= $total ?> registros
    </div>

    <div class="table-responsive">
        <table class="masti-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tipo</th>
                    <th>Marca</th>
                    <th>Modelo</th>
                    <th>Capacidad</th>
                    <th>Serial</th>
                    <th>Estado</th>
                    <th>Uso</th>
                    <th>Registrado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($insumos)): ?>
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        <?= $total === 0 && $buscar === '' && $tipo === '' ? 'Aún no hay discos registrados.' : 'No se encontraron discos.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($insumos as $i => $in): ?>
                <tr>
                    <td><?= $offset + $i + 1 ?></td>
                    <td>
                        <span class="badge-estado" style="<?= estiloTipoDisco($in['tipo']) ?>">
                            <i class="bi bi-device-hdd me-1"></i><?= htmlspecialchars($in['tipo']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($in['marca']) ?></td>
                    <td><?= htmlspecialchars($in['modelo']) ?></td>
                    <td style="white-space:nowrap;font-weight:600"><?= htmlspecialchars(formatearCapacidad((int)$in['capacidad_gb'])) ?></td>
                    <td style="font-family:monospace;font-size:.82rem"><?= htmlspecialchars($in['serial']) ?></td>
                    <td>
                        <span class="badge-estado <?= claseBadgeEstadoDisco($in['estado']) ?>"><?= htmlspecialchars($in['estado']) ?></span>
                    </td>
                    <td style="white-space:nowrap;font-size:.82rem">
                        <?php if ($in['uso_ticket'] !== null): ?>
                        <a href="<?= BASE_URL ?>modulos/insumos/usos.php?buscar=<?= urlencode($in['serial']) ?>"
                           class="badge-estado" style="background:#FEF3C7;color:#B45309;text-decoration:none"
                           title="Usado en el ticket <?= htmlspecialchars($in['uso_ticket']) ?>. Un disco solo puede usarse una vez.">
                            <i class="bi bi-clipboard2-check me-1"></i>Usado<?= $in['uso_placa'] !== '' ? ' · placa ' . htmlspecialchars($in['uso_placa']) : '' ?>
                        </a>
                        <?php else: ?>
                        <span class="badge-estado" style="background:#DCFCE7;color:#15803D">
                            <i class="bi bi-check-circle me-1"></i>Disponible
                        </span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.82rem"><?= date('d/m/Y', strtotime($in['creado_en'])) ?></td>
                    <td>
                        <a class="btn-action edit" title="Editar"
                           href="<?= BASE_URL ?>modulos/insumos/editar.php?id=<?= (int)$in['id'] ?>">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination-bar">
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $qs($pagina - 1) ?>">«</a>
                </li>
                <?php for ($p = max(1, $pagina - 2); $p <= min($totalPags, $pagina + 2); $p++): ?>
                <li class="page-item <?= $p === $pagina ? 'active' : '' ?>">
                    <a class="page-link" href="<?= $qs($p) ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagina >= $totalPags ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $qs($pagina + 1) ?>">»</a>
                </li>
            </ul>
        </nav>
        <div class="per-page">
            Mostrar
            <select onchange="location.href='?buscar=<?= urlencode($buscar) ?>&tipo=<?= urlencode($tipo) ?>&pagina=1&por_pagina='+this.value">
                <?php foreach ([5,10,15,25,50] as $n): ?>
                <option value="<?= $n ?>" <?= $n === $porPag ? 'selected' : '' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
            registros por página
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
