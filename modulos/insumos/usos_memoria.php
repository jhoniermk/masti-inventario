<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/insumos_helpers.php';

$tituloPagina = 'RAMs usadas en diagnósticos – MASTI';
$moduloActivo = 'insumos';
$tabActiva    = 'usos_memoria';

$pdo = getPDO();

$buscar = trim($_GET['buscar'] ?? '');
$tipo   = in_array($_GET['tipo'] ?? '', ['DDR3','DDR4','DDR5'], true) ? $_GET['tipo'] : '';
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$porPag = max(5, min(50, (int)($_GET['por_pagina'] ?? 10)));

$where  = ['1=1'];
$params = [];
if ($buscar !== '') {
    $where[] = '(ticket LIKE ? OR placa LIKE ? OR marca LIKE ? OR modelo LIKE ? OR serial LIKE ? OR plantilla LIKE ? OR documento LIKE ?)';
    $like    = "%{$buscar}%";
    $params  = array_fill(0, 7, $like);
}
if ($tipo !== '') { $where[] = 'tipo_ddr = ?'; $params[] = $tipo; }
$whereSQL = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM memorias_ram_usos WHERE {$whereSQL}");
$stmtTotal->execute($params);
$total     = (int)$stmtTotal->fetchColumn();
$totalPags = max(1, (int)ceil($total / $porPag));
$pagina    = min($pagina, $totalPags);
$offset    = ($pagina - 1) * $porPag;

$stmt = $pdo->prepare(
    "SELECT id, memoria_id, tipo_ddr, marca, modelo, capacidad_gb, serial,
            diagnostico_id, ticket, placa, plantilla, documento, usuario, usado_en
     FROM memorias_ram_usos WHERE {$whereSQL}
     ORDER BY usado_en DESC, id DESC LIMIT {$porPag} OFFSET {$offset}"
);
$stmt->execute($params);
$usos = $stmt->fetchAll();

$stats = $pdo->query("SELECT COUNT(*) AS usos,
        COUNT(DISTINCT serial) AS memorias,
        COUNT(DISTINCT ticket) AS diagnosticos
    FROM memorias_ram_usos")->fetch();

function estiloTipoDdrUso(string $t): string {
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
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/insumos/memorias.php">Memorias RAM</a></li>
        <li class="breadcrumb-item active">RAMs usadas en diagnósticos</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-clipboard2-check text-primary"></i> RAMs usadas en diagnósticos</h1>
        <p>Registro de los módulos de RAM que se usaron en cada documento generado desde Diagnósticos Técnicos.</p>
    </div>
</div>

<?php include __DIR__ . '/_tabs.php'; ?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="bi bi-clipboard2-check"></i></div>
        <div><div class="stat-label">Usos registrados</div><div class="stat-value"><?= (int)$stats['usos'] ?></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-memory"></i></div>
        <div><div class="stat-label">Memorias usadas</div><div class="stat-value"><?= (int)$stats['memorias'] ?></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="bi bi-wrench-adjustable"></i></div>
        <div><div class="stat-label">Diagnósticos</div><div class="stat-value"><?= (int)$stats['diagnosticos'] ?></div></div>
    </div>
</div>

<form id="filtroForm" method="GET" action="">
    <div class="filter-bar">
        <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>"
               placeholder="Buscar por ticket, placa, serial, plantilla..." oninput="onSearch()">
        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach (['DDR3','DDR4','DDR5'] as $t): ?>
            <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="por_pagina" value="<?= $porPag ?>">
        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Buscar</button>
        <a href="<?= BASE_URL ?>modulos/insumos/usos_memoria.php" class="btn-outline-masti">
            <i class="bi bi-x-circle"></i> Limpiar
        </a>
    </div>
</form>

<div class="table-section">
    <div class="table-header">
        <h2>Uso de memorias RAM</h2>
    </div>
    <div class="table-meta">
        Mostrando <?= $total === 0 ? 0 : $offset + 1 ?> a <?= min($offset + $porPag, $total) ?> de <?= $total ?> registros
    </div>

    <div class="table-responsive">
        <table class="masti-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Ticket</th>
                    <th>Placa del equipo</th>
                    <th>Tipo</th>
                    <th>Memoria</th>
                    <th>Capacidad</th>
                    <th>Serial</th>
                    <th>Plantilla</th>
                    <th>Documento</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($usos)): ?>
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        <?= $total === 0 && $buscar === '' && $tipo === ''
                            ? 'Aún no se ha usado ninguna memoria RAM. Al generar un documento en Diagnósticos Técnicos y elegir una RAM de Insumos, aparecerá aquí.'
                            : 'No se encontraron registros.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($usos as $i => $u): ?>
                <tr>
                    <td><?= $offset + $i + 1 ?></td>
                    <td style="white-space:nowrap;font-size:.82rem">
                        <?= date('d/m/Y', strtotime($u['usado_en'])) ?><br>
                        <span class="text-muted"><?= date('H:i', strtotime($u['usado_en'])) ?></span>
                    </td>
                    <td style="font-weight:600;white-space:nowrap">
                        <?php if ($u['diagnostico_id']): ?>
                        <a href="<?= BASE_URL ?>modulos/diagnosticos/editar.php?id=<?= (int)$u['diagnostico_id'] ?>" style="color:#16A34A">
                            <?= htmlspecialchars($u['ticket']) ?>
                        </a>
                        <?php else: ?>
                            <?= htmlspecialchars($u['ticket']) ?>
                        <?php endif; ?>
                    </td>
                    <td style="font-family:monospace;font-size:.82rem;white-space:nowrap;font-weight:600">
                        <?= $u['placa'] !== '' ? htmlspecialchars($u['placa']) : '—' ?>
                    </td>
                    <td>
                        <span class="badge-estado" style="<?= estiloTipoDdrUso($u['tipo_ddr']) ?>">
                            <i class="bi bi-memory me-1"></i><?= htmlspecialchars($u['tipo_ddr']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($u['marca'] . ' ' . $u['modelo']) ?></td>
                    <td style="white-space:nowrap;font-weight:600"><?= (int)$u['capacidad_gb'] ?> GB</td>
                    <td style="font-family:monospace;font-size:.82rem"><?= htmlspecialchars($u['serial']) ?></td>
                    <td style="font-size:.84rem"><?= htmlspecialchars($u['plantilla']) ?></td>
                    <td style="font-size:.76rem;font-family:monospace;color:#6B7280" title="<?= htmlspecialchars($u['documento']) ?>">
                        <?= htmlspecialchars($u['documento']) ?>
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
