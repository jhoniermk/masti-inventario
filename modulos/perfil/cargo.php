<?php
/**
 * Cargo del agente (quien elabora los documentos de diagnóstico).
 * osTicket no guarda un puesto/cargo para el agente, solo nombre y
 * departamento, así que cada agente lo configura aquí una sola vez.
 * Se usa para precargar {{CARGO1}} en la firma "Elaboró".
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$staffId = (int)($_SESSION['staff_id'] ?? 0);
$errores = [];
$guardado = false;
$cargo = cargoAgente($staffId);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $errores[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $cargo = trim($_POST['cargo'] ?? '');
        if ($cargo === '' || mb_strlen($cargo) > 150) {
            $errores[] = 'Escribe tu cargo (máx. 150 caracteres).';
        } else {
            guardarCargoAgente($staffId, $cargo);
            $guardado = true;
        }
    }
}

$tituloPagina = 'Mi cargo – MASTI';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Mi cargo</li>
    </ol>
</nav>

<div class="page-header mb-3">
    <div>
        <h1><i class="bi bi-person-badge text-primary"></i> Mi cargo</h1>
        <p>Este cargo se usa para precargar la firma «Elaboró» al generar documentos de diagnóstico.</p>
    </div>
</div>

<?php if ($guardado): ?>
<div class="alert alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>Cargo guardado correctamente.</div>
<?php endif; ?>
<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<div class="table-section p-4" style="max-width:480px">
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['usuario'] ?? '') ?>" disabled>
        </div>
        <div class="mb-3">
            <label class="form-label">Dependencia</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['dependencia'] ?? '') ?>" disabled>
        </div>
        <div class="mb-3">
            <label class="form-label">Cargo</label>
            <input type="text" name="cargo" class="form-control" maxlength="150" required
                   placeholder="Ej: Técnico de Soporte" value="<?= htmlspecialchars($cargo) ?>">
        </div>

        <button type="submit" class="btn-primary-masti"><i class="bi bi-check2"></i> Guardar cargo</button>
    </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
