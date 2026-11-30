<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$entradaId = (int)($_GET['entrada_id'] ?? 0);
$pdo       = getPDO();

if ($entradaId <= 0) {
    header('Location: ' . BASE_URL . 'modulos/entradas/index.php');
    exit;
}

// Cargar la entrada
$stmtE = $pdo->prepare('SELECT * FROM entradas WHERE id = ?');
$stmtE->execute([$entradaId]);
$en = $stmtE->fetch();
if (!$en) {
    header('Location: ' . BASE_URL . 'modulos/entradas/index.php');
    exit;
}

// Si ya existe un diagnóstico para esta entrada, redirigir a editar
$stmtD = $pdo->prepare('SELECT id FROM diagnosticos WHERE entrada_id = ?');
$stmtD->execute([$entradaId]);
$diagExistente = $stmtD->fetchColumn();
if ($diagExistente) {
    header('Location: ' . BASE_URL . 'modulos/diagnosticos/editar.php?id=' . $diagExistente);
    exit;
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $diagTecnico   = trim($_POST['diagnostico_tecnico'] ?? '');
        $procedimiento = trim($_POST['procedimiento']       ?? '');
        $estado        = trim($_POST['estado']              ?? 'Pendiente');
        $fechaDiag     = trim($_POST['fecha_diagnostico']   ?? '');

        $estadosValidos = ['Pendiente','En diagnóstico','Finalizado','Con reparación'];
        if (!in_array($estado, $estadosValidos, true)) $errores[] = 'Estado inválido.';
        if ($fechaDiag !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDiag)) {
            $errores[] = 'Formato de fecha inválido.';
        }
        if ($fechaDiag === '') $fechaDiag = null;

        if (empty($errores)) {
            $ins = $pdo->prepare(
                'INSERT INTO diagnosticos (entrada_id, diagnostico_tecnico, procedimiento, estado, fecha_diagnostico)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute([$entradaId, $diagTecnico ?: null, $procedimiento ?: null, $estado, $fechaDiag]);
            $nuevoId = (int)$pdo->lastInsertId();
            registrarMovimiento('diagnosticos', $nuevoId, 'CREAR', "Diagnóstico creado para entrada {$en['codigo']}");
            header('Location: ' . BASE_URL . 'modulos/diagnosticos/index.php?msg=creado');
            exit;
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tituloPagina = 'Registrar diagnóstico – MASTI';
$moduloActivo = 'diagnosticos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<style>
.crdiag-layout{display:grid;grid-template-columns:1fr 300px;gap:1.5rem;align-items:start}
.sec-card{background:var(--card-bg);border:1.5px solid var(--border);border-radius:12px;padding:1.25rem 1.5rem;margin-bottom:1.25rem}
.sec-hdr{display:flex;align-items:center;gap:.6rem;margin-bottom:1rem;padding-bottom:.5rem;border-bottom:1px solid var(--border)}
.sec-num{width:22px;height:22px;border-radius:50%;background:var(--blue-main);color:#fff;font-size:.7rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sec-title{font-size:.88rem;font-weight:600;color:var(--text-dark)}
.en-card{background:var(--card-bg);border:1.5px solid var(--border);border-radius:12px;padding:1.25rem;position:sticky;top:80px}
.en-row{display:flex;align-items:flex-start;gap:.5rem;padding:.35rem 0;border-bottom:1px solid var(--border);font-size:.8rem}
.en-row:last-child{border-bottom:none}
.en-k{color:var(--text-muted);min-width:120px;flex-shrink:0}
.en-v{color:var(--text-dark);font-weight:500;word-break:break-word}
.char-cnt{font-size:.73rem;color:var(--text-muted);text-align:right}
.char-cnt.warn{color:#EF4444}
@media(max-width:860px){.crdiag-layout{grid-template-columns:1fr}.en-card{position:static}}
</style>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/diagnosticos/index.php">Diagnósticos Técnicos</a></li>
        <li class="breadcrumb-item active">Registrar diagnóstico</li>
    </ol>
</nav>

<div class="page-header">
    <div>
        <h1><i class="bi bi-clipboard2-plus text-primary"></i> Registrar diagnóstico</h1>
        <p>Entrada: <strong><?= htmlspecialchars($en['codigo']) ?></strong> – <?= htmlspecialchars($en['marca'] . ' ' . $en['modelo']) ?></p>
    </div>
    <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<div class="crdiag-layout">

    <!-- Formulario -->
    <div>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="sec-card">
                <div class="sec-hdr">
                    <span class="sec-num">1</span>
                    <span class="sec-title"><i class="bi bi-cpu me-1"></i>Diagnóstico técnico</span>
                </div>
                <div class="mb-2">
                    <label class="form-label" style="font-size:.83rem">Descripción del diagnóstico</label>
                    <textarea name="diagnostico_tecnico" id="txtDiag" class="form-control form-control-sm"
                              rows="4" maxlength="1000"
                              placeholder="Describe la falla encontrada, componentes revisados y observaciones técnicas..."
                              oninput="cntCh(this,'cntDiag')"><?= htmlspecialchars($_POST['diagnostico_tecnico'] ?? '') ?></textarea>
                    <div class="char-cnt" id="cntDiag">0/1000</div>
                </div>
            </div>

            <div class="sec-card">
                <div class="sec-hdr">
                    <span class="sec-num">2</span>
                    <span class="sec-title"><i class="bi bi-tools me-1"></i>Procedimiento y resultado</span>
                </div>
                <div class="mb-3">
                    <label class="form-label" style="font-size:.83rem">Procedimiento realizado</label>
                    <textarea name="procedimiento" id="txtProc" class="form-control form-control-sm"
                              rows="3" maxlength="1000"
                              placeholder="Describe las acciones realizadas para solucionar o mitigar la falla..."
                              oninput="cntCh(this,'cntProc')"><?= htmlspecialchars($_POST['procedimiento'] ?? '') ?></textarea>
                    <div class="char-cnt" id="cntProc">0/1000</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.83rem">Estado <span class="text-danger">*</span></label>
                        <select name="estado" class="form-select form-select-sm" required>
                            <?php foreach (['Pendiente','En diagnóstico','Finalizado','Con reparación'] as $est): ?>
                            <option value="<?= $est ?>" <?= ($_POST['estado'] ?? 'Pendiente')===$est?'selected':'' ?>><?= $est ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.83rem">Fecha del diagnóstico</label>
                        <input type="date" name="fecha_diagnostico" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($_POST['fecha_diagnostico'] ?? date('Y-m-d')) ?>">
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="btn-outline-masti">
                    <i class="bi bi-x"></i> Cancelar
                </a>
                <button type="submit" class="btn-primary-masti">
                    <i class="bi bi-floppy"></i> Guardar diagnóstico
                </button>
            </div>
        </form>
    </div>

    <!-- Panel info de la entrada -->
    <div class="en-card">
        <div style="text-align:center;margin-bottom:1rem">
            <img src="<?= BASE_URL ?>assets/img/laptop.png" alt="Equipo"
                 style="max-width:72px;opacity:.6" onerror="this.style.display='none'">
            <div style="font-size:.82rem;font-weight:700;color:var(--blue-main);margin-top:.4rem">
                <i class="bi bi-ticket-detailed me-1"></i><?= htmlspecialchars($en['codigo']) ?>
            </div>
            <div style="font-size:.78rem;margin-top:.2rem;font-weight:600">
                <?= htmlspecialchars($en['marca'] . ' ' . $en['modelo']) ?>
            </div>
        </div>
        <div class="en-row"><span class="en-k">Tipo:</span><span class="en-v"><?= htmlspecialchars($en['tipo']) ?></span></div>
        <div class="en-row"><span class="en-k">Serial:</span><span class="en-v" style="font-family:monospace"><?= htmlspecialchars($en['serial']) ?></span></div>
        <div class="en-row"><span class="en-k">Placa:</span><span class="en-v" style="font-family:monospace"><?= htmlspecialchars($en['placa']) ?></span></div>
        <div class="en-row"><span class="en-k">Dependencia:</span><span class="en-v"><?= htmlspecialchars($en['dependencia']) ?></span></div>
        <div class="en-row"><span class="en-k">Quien entrega:</span><span class="en-v"><?= htmlspecialchars($en['quien_entrega']) ?></span></div>
        <div class="en-row"><span class="en-k">Fecha ingreso:</span><span class="en-v"><?= date('d/m/Y', strtotime($en['fecha_ingreso'])) ?></span></div>
        <div class="en-row" style="align-items:flex-start">
            <span class="en-k">Falla reportada:</span>
            <span class="en-v"><?= htmlspecialchars($en['motivo']) ?></span>
        </div>
    </div>
</div>

<script>
function cntCh(ta, elId) {
    const el = document.getElementById(elId);
    if (el) { el.textContent = ta.value.length + '/1000'; el.classList.toggle('warn', ta.value.length > 950); }
}
document.addEventListener('DOMContentLoaded', () => {
    cntCh(document.getElementById('txtDiag'), 'cntDiag');
    cntCh(document.getElementById('txtProc'), 'cntProc');
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
