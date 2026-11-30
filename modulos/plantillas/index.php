<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Plantillas Documentales – MASTI';
$moduloActivo = 'plantillas';

$pdo = getPDO();

// ── Acción: eliminar plantilla ──────────────────────
$msg = '';
if (!empty($_POST['eliminar_id'])) {
    $eid = (int)$_POST['eliminar_id'];
    try {
        $nomQ = $pdo->prepare('SELECT name FROM document_templates WHERE id=?');
        $nomQ->execute([$eid]);
        $nomTpl = (string)$nomQ->fetchColumn();
        // Primero eliminar documentos generados (FK RESTRICT lo impediría)
        $pdo->prepare('DELETE FROM generated_documents WHERE template_id=?')->execute([$eid]);
        // Las FK ON DELETE CASCADE eliminan document_fields automáticamente
        $pdo->prepare('DELETE FROM document_templates WHERE id=?')->execute([$eid]);
        registrarMovimiento('document_templates', $eid, 'ELIMINAR', "Plantilla «{$nomTpl}» eliminada");
        $msg = 'ok:Plantilla eliminada correctamente.';
    } catch (Exception $e) {
        $msg = 'err:No se pudo eliminar la plantilla: ' . $e->getMessage();
    }
}

// ── Lista de plantillas ─────────────────────────────
$plantillas = $pdo->query(
    'SELECT t.*, COUNT(f.id) AS num_campos
     FROM document_templates t
     LEFT JOIN document_fields f ON f.template_id = t.id
     GROUP BY t.id
     ORDER BY t.created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Plantillas Documentales</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-file-earmark-word"></i> Plantillas Documentales</h1>
        <p class="page-subtitle">Diseña plantillas DOCX con campos configurables para generación de documentos.</p>
    </div>
    <div class="page-actions">
        <a href="subir.php" class="btn btn-primary-masti">
            <i class="bi bi-upload"></i> Nueva plantilla
        </a>
    </div>
</div>

<?php if ($msg): ?>
<?php [$tipo, $texto] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $tipo === 'ok' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($texto) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<style>
.ph-badge{display:inline-flex;align-items:center;gap:.2rem;font-size:.62rem;font-weight:700;
  padding:.15rem .45rem;border-radius:999px;background:#DCFCE7;color:#15803D;
  border:1px solid #BBF7D0;font-family:monospace;margin:.1rem}
.ph-badge.desconocido{background:#FEF9C3;color:#92400E;border-color:#FDE68A}
.ph-campos-wrap{display:flex;flex-wrap:wrap;gap:0;margin-top:.4rem;min-height:1.4rem}
.btn-escanear{font-size:.68rem;padding:.2rem .55rem;border:1px solid #BBF7D0;
  background:#F0FDF4;color:#15803D;border-radius:.35rem;cursor:pointer;transition:all .2s}
.btn-escanear:hover{background:#DCFCE7}
.btn-escanear.escaneando{opacity:.6;pointer-events:none}
</style>

<!-- Tarjetas de plantillas -->
<?php if (empty($plantillas)): ?>
<div class="empty-state-card text-center py-5">
    <i class="bi bi-file-earmark-word" style="font-size:3rem;color:var(--text-muted)"></i>
    <h5 class="mt-3 text-muted">No hay plantillas creadas</h5>
    <p class="text-muted small">Sube un archivo DOCX para comenzar a diseñar tu primera plantilla.</p>
    <a href="subir.php" class="btn btn-primary-masti mt-2">
        <i class="bi bi-upload"></i> Subir primera plantilla
    </a>
</div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($plantillas as $tpl): ?>
<?php
$statusMap = [
    'borrador' => ['bg-secondary',        'Borrador'],
    'activa'   => ['bg-success text-white','Activa'],
    'inactiva' => ['bg-warning text-dark', 'Inactiva'],
];
[$badgeClass, $badgeLabel] = $statusMap[$tpl['status']] ?? ['bg-secondary','—'];
$campos = $tpl['detected_fields'] ? json_decode($tpl['detected_fields'], true) : null;
?>
<div class="col-md-6 col-lg-4">
    <div class="card h-100 shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex align-items-start gap-2 mb-2">
                <i class="bi bi-file-earmark-word text-primary fs-4"></i>
                <div class="flex-grow-1">
                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($tpl['name']) ?></h6>
                    <span class="badge <?= $badgeClass ?> mt-1" style="font-size:.65rem"><?= $badgeLabel ?></span>
                </div>
            </div>
            <?php if ($tpl['description']): ?>
            <p class="text-muted small mb-2"><?= htmlspecialchars($tpl['description']) ?></p>
            <?php endif; ?>

            <!-- Campos {{PLACEHOLDER}} detectados -->
            <div style="border-top:1px solid #f0f0f0;padding-top:.5rem;margin-top:.4rem">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span style="font-size:.65rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em">
                        <i class="bi bi-braces me-1"></i>Marcadores {{CAMPO}}
                    </span>
                    <button class="btn-escanear" onclick="escanear(<?= $tpl['id'] ?>, this)"
                            title="Detectar marcadores en el DOCX">
                        <i class="bi bi-search"></i> Escanear
                    </button>
                </div>
                <div class="ph-campos-wrap" id="campos-<?= $tpl['id'] ?>">
                    <?php if ($campos): ?>
                        <?php foreach ($campos as $c): ?>
                        <span class="ph-badge">{{<?= htmlspecialchars($c) ?>}}</span>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <span style="font-size:.68rem;color:#9ca3af;font-style:italic">
                        Sin escanear — haz clic en <strong>Escanear</strong>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex gap-3 small text-muted mt-2">
                <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($tpl['created_at'])) ?></span>
                <?php if ($campos): ?>
                <span><i class="bi bi-braces"></i> <?= count($campos) ?> marcador<?= count($campos) != 1 ? 'es' : '' ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top d-flex gap-2">
            <a href="disenar.php?id=<?= $tpl['id'] ?>" class="btn btn-primary-masti btn-sm flex-fill">
                <i class="bi bi-pencil-square"></i> Diseñar
            </a>
            <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar esta plantilla y todos sus campos?')">
                <input type="hidden" name="eliminar_id" value="<?= $tpl['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash3"></i>
                </button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<script>
function escanear(tplId, btn) {
    btn.classList.add('escaneando');
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Escaneando...';
    const wrap = document.getElementById('campos-' + tplId);

    const fd = new FormData();
    fd.append('template_id', tplId);

    fetch(BASE_URL + 'api/escanear_plantilla.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            btn.classList.remove('escaneando');
            btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Re-escanear';
            if (!data.ok) {
                wrap.innerHTML = '<span style="font-size:.68rem;color:#dc2626">' + data.error + '</span>';
                return;
            }
            if (data.campos.length === 0) {
                wrap.innerHTML = '<span style="font-size:.68rem;color:#9ca3af;font-style:italic">No se encontraron marcadores {{CAMPO}} en esta plantilla</span>';
                return;
            }
            wrap.innerHTML = data.campos.map(c =>
                `<span class="ph-badge${c.conocido ? '' : ' desconocido'}" title="${c.descripcion}">{{${c.campo}}}</span>`
            ).join('');
        })
        .catch(() => {
            btn.classList.remove('escaneando');
            btn.innerHTML = '<i class="bi bi-search"></i> Escanear';
            wrap.innerHTML = '<span style="font-size:.68rem;color:#dc2626">Error de conexión</span>';
        });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
