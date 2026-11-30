<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/insumos_helpers.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/insumos/index.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM insumos WHERE id = ?');
$stmt->execute([$id]);
$insumo = $stmt->fetch();
if (!$insumo) { header('Location: ' . BASE_URL . 'modulos/insumos/index.php'); exit; }

$errores = [];
[$capVal, $capUni] = capacidadParaFormulario((int)$insumo['capacidad_gb']);
$v = ['tipo' => $insumo['tipo'], 'marca' => $insumo['marca'], 'modelo' => $insumo['modelo'],
      'capacidad' => $capVal, 'unidad' => $capUni, 'serial' => $insumo['serial'], 'estado' => $insumo['estado']];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $errores[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $v = [
            'tipo'   => trim($_POST['tipo']   ?? ''),
            'marca'  => trim($_POST['marca']  ?? ''),
            'modelo' => trim($_POST['modelo'] ?? ''),
            'capacidad' => trim($_POST['capacidad'] ?? ''),
            'unidad' => trim($_POST['unidad'] ?? 'GB'),
            'serial' => trim($_POST['serial'] ?? ''),
            'estado' => trim($_POST['estado'] ?? ''),
        ];
        [$capacidadGb, $errCap] = validarCapacidad($v['capacidad'], $v['unidad']);
        if ($errCap) $errores[] = $errCap;
        if (!in_array($v['tipo'], ['SSD','HDD','NVMe'], true)) $errores[] = 'Selecciona un tipo de disco válido (SSD, HDD o NVMe).';
        if ($v['marca']  === '' || mb_strlen($v['marca'])  > 100) $errores[] = 'La marca es obligatoria (máx. 100 caracteres).';
        if ($v['modelo'] === '' || mb_strlen($v['modelo']) > 150) $errores[] = 'El modelo es obligatorio (máx. 150 caracteres).';
        if ($v['serial'] === '' || mb_strlen($v['serial']) > 100) $errores[] = 'El serial es obligatorio (máx. 100 caracteres).';
        if (!in_array($v['estado'], ['Bueno','Regular','Malo'], true)) $errores[] = 'Selecciona un estado válido (Bueno, Regular o Malo).';

        if (empty($errores)) {
            $dup = $pdo->prepare('SELECT id FROM insumos WHERE serial = ? AND id <> ?');
            $dup->execute([$v['serial'], $id]);
            if ($dup->fetch()) {
                $errores[] = 'Ya existe otro insumo registrado con ese serial.';
            } else {
                $pdo->prepare('UPDATE insumos SET tipo = ?, marca = ?, modelo = ?, capacidad_gb = ?, serial = ?, estado = ? WHERE id = ?')
                    ->execute([$v['tipo'], $v['marca'], $v['modelo'], $capacidadGb, $v['serial'], $v['estado'], $id]);
                registrarMovimiento('insumos', $id, 'EDITAR',
                    "Disco {$v['tipo']} {$v['marca']} {$v['modelo']} " . formatearCapacidad($capacidadGb) . " actualizado – serial {$v['serial']}");
                header('Location: ' . BASE_URL . 'modulos/insumos/index.php?msg=editado');
                exit;
            }
        }
    }
}

$tituloPagina = 'Editar disco – MASTI';
$moduloActivo = 'insumos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/insumos/index.php">Insumos</a></li>
        <li class="breadcrumb-item active">Editar disco</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square text-primary"></i> Editar disco</h1>
        <p>Actualiza los datos del disco registrado.</p>
    </div>
    <a href="<?= BASE_URL ?>modulos/insumos/index.php" class="btn-outline-masti">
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
    <?php $textoBoton = 'Guardar cambios'; include __DIR__ . '/_form.php'; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
