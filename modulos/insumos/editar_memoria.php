<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/insumos_helpers.php';

$pdo = getPDO();
$id  = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/insumos/memorias.php'); exit; }

$memoria = $pdo->prepare('SELECT * FROM memorias_ram WHERE id = ?');
$memoria->execute([$id]);
$memoria = $memoria->fetch();
if (!$memoria) { header('Location: ' . BASE_URL . 'modulos/insumos/memorias.php'); exit; }

$errores = [];
$v = [
    'tipo_ddr'    => $memoria['tipo_ddr'],
    'marca'       => $memoria['marca'],
    'modelo'      => $memoria['modelo'],
    'capacidad_gb'=> (string)$memoria['capacidad_gb'],
    'serial'      => $memoria['serial'],
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $errores[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $v = [
            'tipo_ddr'    => trim($_POST['tipo_ddr']    ?? ''),
            'marca'       => trim($_POST['marca']       ?? ''),
            'modelo'      => trim($_POST['modelo']      ?? ''),
            'capacidad_gb'=> trim($_POST['capacidad_gb']?? ''),
            'serial'      => trim($_POST['serial']      ?? ''),
        ];
        if (!in_array($v['tipo_ddr'], ['DDR3','DDR4','DDR5'], true)) $errores[] = 'Selecciona un tipo DDR válido.';
        if ($v['marca']  === '' || mb_strlen($v['marca'])  > 100) $errores[] = 'La marca es obligatoria (máx. 100 caracteres).';
        if ($v['modelo'] === '' || mb_strlen($v['modelo']) > 150) $errores[] = 'El modelo es obligatorio (máx. 150 caracteres).';
        if ($v['serial'] === '' || mb_strlen($v['serial']) > 100) $errores[] = 'El serial es obligatorio (máx. 100 caracteres).';
        $cap = (int)$v['capacidad_gb'];
        if ($cap < 1 || $cap > 256) $errores[] = 'La capacidad debe ser un número entre 1 y 256 GB.';

        if (empty($errores)) {
            $dup = $pdo->prepare('SELECT id FROM memorias_ram WHERE serial = ? AND id != ?');
            $dup->execute([$v['serial'], $id]);
            if ($dup->fetch()) {
                $errores[] = 'Ya existe otra memoria RAM registrada con ese serial.';
            } else {
                $pdo->prepare('UPDATE memorias_ram SET tipo_ddr=?, marca=?, modelo=?, capacidad_gb=?, serial=? WHERE id=?')
                    ->execute([$v['tipo_ddr'], $v['marca'], $v['modelo'], $cap, $v['serial'], $id]);
                registrarMovimiento('insumos', $id, 'EDITAR',
                    "Memoria RAM {$v['tipo_ddr']} {$v['marca']} {$v['modelo']} {$cap}GB actualizada – serial {$v['serial']}",
                    'Memoria RAM actualizada');
                header('Location: ' . BASE_URL . 'modulos/insumos/memorias.php?msg=editado');
                exit;
            }
        }
    }
}

$tituloPagina = 'Editar memoria RAM – MASTI';
$moduloActivo = 'insumos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/insumos/memorias.php">Memorias RAM</a></li>
        <li class="breadcrumb-item active">Editar memoria RAM</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-memory text-primary"></i> Editar memoria RAM</h1>
        <p>Modifica los datos del módulo de memoria RAM: <strong><?= htmlspecialchars($memoria['marca'] . ' ' . $memoria['modelo']) ?></strong></p>
    </div>
    <a href="<?= BASE_URL ?>modulos/insumos/memorias.php" class="btn-outline-masti">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<div class="table-section p-4" style="width:100%">
    <?php $textoBoton = 'Guardar cambios'; include __DIR__ . '/_form_memoria.php'; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
