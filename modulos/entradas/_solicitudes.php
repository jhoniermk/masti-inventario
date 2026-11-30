<?php
/**
 * Vista "Solicitudes desde tickets" dentro del módulo Entradas por Diagnóstico.
 * Incluido desde index.php cuando $vista === 'solicitudes'.
 * Variables disponibles: $pdo, $solicitudes, $pendientesSolicitudes, $solEstado.
 */
function claseBadgeSolicitud(string $e): string {
    return match ($e) {
        'Pendiente'  => 'badge-sol-pendiente',
        'Aprobada'   => 'badge-sol-aprobada',
        'Rechazada'  => 'badge-sol-rechazada',
        default      => 'badge-sol-pendiente',
    };
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/entradas/index.php">Entradas por Diagnóstico</a></li>
        <li class="breadcrumb-item active">Solicitudes desde tickets</li>
    </ol>
</nav>

<!-- Encabezado -->
<div class="page-header">
    <div>
        <h1><i class="bi bi-ticket-detailed text-primary"></i> Solicitudes desde tickets</h1>
        <p>Equipos enviados desde osTicket en espera de ser aprobados o rechazados como entrada.</p>
    </div>
</div>

<!-- Pestañas -->
<div class="tabs-masti mb-3">
    <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="tab-masti">
        <i class="bi bi-box-arrow-in-down"></i> Entradas
    </a>
    <a href="<?= BASE_URL ?>modulos/entradas/index.php?vista=solicitudes" class="tab-masti active">
        <i class="bi bi-ticket-detailed"></i> Solicitudes desde tickets
        <?php if ($pendientesSolicitudes > 0): ?>
        <span class="tab-badge"><?= $pendientesSolicitudes ?></span>
        <?php endif; ?>
    </a>
</div>

<?php
$msg = $_GET['msg'] ?? '';
if ($msg === 'recibido'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertRecibido">
    <i class="bi bi-check-circle-fill"></i>
    <span>Ticket recibido. Queda pendiente de aprobación.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertRecibido').remove()"></button>
</div>
<?php elseif ($msg === 'datos_invalidos'): ?>
<div class="alert alert-danger d-flex align-items-center gap-2 mb-3" id="alertInvalido">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <span>El ticket enviado no traía los datos mínimos necesarios.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertInvalido').remove()"></button>
</div>
<?php elseif ($msg === 'rechazado'): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-3" id="alertRechazado">
    <i class="bi bi-check-circle-fill"></i>
    <span>Solicitud rechazada.</span>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('alertRechazado').remove()"></button>
</div>
<?php endif; ?>

<!-- Filtro por estado -->
<form method="GET" action="">
    <input type="hidden" name="vista" value="solicitudes">
    <div class="filter-bar" style="flex-wrap:wrap;gap:.5rem .75rem">
        <select name="sol_estado" onchange="this.form.submit()" style="min-width:180px">
            <option value="">Todos los estados</option>
            <?php foreach (['Pendiente','Aprobada','Rechazada'] as $e): ?>
            <option value="<?= $e ?>" <?= ($solEstado ?? '')===$e?'selected':'' ?>><?= $e ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary-masti"><i class="bi bi-search"></i> Filtrar</button>
        <a href="<?= BASE_URL ?>modulos/entradas/index.php?vista=solicitudes" class="btn-outline-masti"><i class="bi bi-x-circle"></i> Limpiar</a>
    </div>
</form>

<div class="table-section">
    <div class="table-header">
        <h2>Tickets enviados a inventario</h2>
    </div>

    <div class="table-responsive">
        <table class="masti-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Ticket</th>
                    <th>Asunto</th>
                    <th>Quien entrega</th>
                    <th>Contacto</th>
                    <th>Enviado por</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($solicitudes)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        No hay solicitudes de tickets
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($solicitudes as $i => $s): ?>
                <tr data-id="<?= $s['id'] ?>">
                    <td><?= $i + 1 ?></td>
                    <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($s['creado_en'])) ?></td>
                    <td style="font-family:monospace">#<?= htmlspecialchars($s['ticket_numero']) ?></td>
                    <td><?= htmlspecialchars($s['ticket_asunto']) ?></td>
                    <td><?= htmlspecialchars($s['quien_entrega']) ?></td>
                    <td><?= htmlspecialchars($s['contacto'] ?: '—') ?></td>
                    <td><?= htmlspecialchars($s['staff_nombre'] ?: '—') ?></td>
                    <td>
                        <span class="badge-estado <?= claseBadgeSolicitud($s['estado']) ?>" title="<?= $s['estado']==='Rechazada' ? htmlspecialchars($s['motivo_rechazo'] ?: '') : '' ?>">
                            <?= htmlspecialchars($s['estado']) ?>
                        </span>
                    </td>
                    <td onclick="event.stopPropagation()">
                        <?php if ($s['estado'] === 'Pendiente'): ?>
                        <div class="d-flex gap-1">
                            <a class="btn-action" title="Aprobar y registrar entrada"
                               href="<?= BASE_URL ?>modulos/entradas/crear.php?solicitud_id=<?= $s['id'] ?>">
                                <i class="bi bi-check-lg"></i>
                            </a>
                            <button class="btn-action" title="Rechazar" onclick="rechazarSolicitud(<?= $s['id'] ?>, this)">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <?php elseif ($s['estado'] === 'Aprobada' && $s['entrada_id']): ?>
                        <a class="btn-action edit" title="Ver entrada registrada"
                           href="<?= BASE_URL ?>modulos/entradas/editar.php?id=<?= $s['entrada_id'] ?>">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php else: ?>
                        <span class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($s['motivo_rechazo'] ?: 'Sin motivo') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const CSRF_TOKEN_SOL = <?= json_encode($_SESSION['csrf_token']) ?>;
let _solRechazarId = null;

function rechazarSolicitud(id, btn) {
    _solRechazarId = id;
    let modal = document.getElementById('_mastiRechazarModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = '_mastiRechazarModal';
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;box-shadow:0 20px 60px rgba(0,0,0,.18)">
                <div class="modal-header border-0 pb-0" style="background:#FEF2F2;padding:1.25rem 1.5rem .5rem">
                    <div class="d-flex align-items-center gap-2">
                        <span style="width:36px;height:36px;background:#FEE2E2;border-radius:10px;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-x-circle" style="color:#DC2626;font-size:1.2rem"></i>
                        </span>
                        <h6 class="mb-0 fw-bold" style="color:#132A40">Rechazar solicitud</h6>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <label class="form-label" style="font-size:.82rem">Motivo del rechazo (opcional)</label>
                    <textarea id="_solMotivoRechazo" class="form-control form-control-sm" rows="3"
                              placeholder="Ej: equipo duplicado, ya fue registrado manualmente..."></textarea>
                </div>
                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn-outline-masti" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" style="border-radius:8px" onclick="confirmarRechazo(this)">
                        <i class="bi bi-x-lg me-1"></i>Rechazar
                    </button>
                </div>
            </div>
        </div>`;
        document.body.appendChild(modal);
    }
    document.getElementById('_solMotivoRechazo').value = '';
    bootstrap.Modal.getOrCreateInstance(modal).show();
}

function confirmarRechazo(btn) {
    const motivo = document.getElementById('_solMotivoRechazo').value.trim();
    btn.disabled = true;
    const fd = new FormData();
    fd.append('id', _solRechazarId);
    fd.append('motivo', motivo);
    fd.append('csrf_token', CSRF_TOKEN_SOL);
    fetch(`${BASE_URL}api/solicitudes.php?action=rechazar`, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) throw new Error(data.error || 'No se pudo rechazar');
            window.location.href = `${BASE_URL}modulos/entradas/index.php?vista=solicitudes&msg=rechazado`;
        })
        .catch(err => {
            if (typeof mostrarToast === 'function') mostrarToast(err.message, 'error'); else alert(err.message);
            btn.disabled = false;
        });
}
</script>
