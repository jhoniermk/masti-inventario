<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/insumos_helpers.php';

$tituloPagina = 'Memorias RAM – MASTI';
$moduloActivo = 'insumos';

$pdo = getPDO();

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
if (in_array($tipo, ['DDR3','DDR4','DDR5'], true)) {
    $where[]  = 'tipo_ddr = ?';
    $params[] = $tipo;
} else {
    $tipo = '';
}
$whereSQL = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM memorias_ram WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

$stmt = $pdo->prepare(
    "SELECT id, tipo_ddr, marca, modelo, capacidad_gb, serial, creado_en,
            (SELECT u.ticket FROM memorias_ram_usos u WHERE u.memoria_id = memorias_ram.id LIMIT 1) AS uso_ticket,
            (SELECT u.placa  FROM memorias_ram_usos u WHERE u.memoria_id = memorias_ram.id LIMIT 1) AS uso_placa
     FROM memorias_ram WHERE {$whereSQL}
     ORDER BY creado_en DESC, id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$memorias = $stmt->fetchAll();

$stats = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(tipo_ddr='DDR3'),0) AS ddr3,
    COALESCE(SUM(tipo_ddr='DDR4'),0) AS ddr4,
    COALESCE(SUM(tipo_ddr='DDR5'),0) AS ddr5
    FROM memorias_ram")->fetch();

function estiloTipoDdr(string $t): string {
    return match ($t) {
        'DDR3' => 'background:#FEF3C7;color:#B45309',
        'DDR4' => 'background:#DCFCE7;color:#15803D',
        'DDR5' => 'background:#EDE9FE;color:#6D28D9',
        default => 'background:#F3F4F6;color:#374151',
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
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/insumos/index.php">Insumos</a></li>
        <li class="breadcrumb-item active">Memorias RAM</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-memory text-primary"></i> Memorias RAM</h1>
        <p>Registro de módulos de memoria RAM (DDR3, DDR4 y DDR5) disponibles para los equipos.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/insumos/crear_memoria.php" class="btn-primary-masti">
        <i class="bi bi-plus-lg"></i> Registrar memoria RAM
    </a>
</div>

<?php $tabActiva = 'memorias'; include __DIR__ . '/_tabs.php'; ?>

<?php if (($_GET['msg'] ?? '') === 'creado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Memoria RAM registrada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertMsg').remove()"></button>
</div>
<?php elseif (($_GET['msg'] ?? '') === 'editado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertMsg">
    <i class="bi bi-check-circle-fill"></i><span>Memoria RAM actualizada correctamente.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertMsg').remove()"></button>
</div>
<?php endif; ?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-memory"></i></div>
        <div><div class="stat-label">Total de memorias</div><div class="stat-value"><?= (int)$stats['total'] ?></div></div>
    </div>
</div>

<form id="filtroForm" method="GET" action="">
    <div class="filter-bar">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por marca, modelo o serial..." oninput="onSearch()">
        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach (['DDR3','DDR4','DDR5'] as $t): ?>
            <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">
        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/insumos/memorias.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Limpiar
        </a>
    </div>
</form>

<div class="table-section">
    <div class="table-header">
        <h2>Listado de memorias RAM</h2>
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
                    <th>Uso</th>
                    <th>Registrado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($memorias)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        <?= $total === 0 && $buscar === '' && $tipo === '' ? 'Aún no hay memorias RAM registradas.' : 'No se encontraron memorias RAM.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($memorias as $i => $m): ?>
                <tr>
                    <td><?= $offset + $i + 1 ?></td>
                    <td>
                        <span class="badge-estado" style="<?= estiloTipoDdr($m['tipo_ddr']) ?>">
                            <i class="bi bi-memory me-1"></i><?= htmlspecialchars($m['tipo_ddr']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($m['marca']) ?></td>
                    <td><?= htmlspecialchars($m['modelo']) ?></td>
                    <td style="white-space:nowrap;font-weight:600"><?= (int)$m['capacidad_gb'] ?> GB</td>
                    <td style="font-family:monospace;font-size:.82rem"><?= htmlspecialchars($m['serial']) ?></td>
                    <td style="white-space:nowrap;font-size:.82rem">
                        <?php if ($m['uso_ticket'] !== null): ?>
                        <a href="<?= BASE_URL ?>modulos/insumos/usos_memoria.php?buscar=<?= urlencode($m['serial']) ?>"
                           class="badge-estado" style="background:#FEF3C7;color:#B45309;text-decoration:none"
                           title="Usada en el ticket <?= htmlspecialchars($m['uso_ticket']) ?>. Una RAM solo puede usarse una vez.">
                            <i class="bi bi-clipboard2-check me-1"></i>Usada<?= $m['uso_placa'] !== '' ? ' · placa ' . htmlspecialchars($m['uso_placa']) : '' ?>
                        </a>
                        <?php else: ?>
                        <span class="badge-estado" style="background:#DCFCE7;color:#15803D">
                            <i class="bi bi-check-circle me-1"></i>Disponible
                        </span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.82rem"><?= date('d/m/Y', strtotime($m['creado_en'])) ?></td>
                    <td>
                        <a class="btn-action edit" title="Editar"
                           href="<?= BASE_URL ?>modulos/insumos/editar_memoria.php?id=<?= (int)$m['id'] ?>">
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
