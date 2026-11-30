<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$pdo     = getPDO();
$errores = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$totalEntradas  = (int)$pdo->query('SELECT COUNT(*) FROM entradas')->fetchColumn();
$codigoAuto     = 'TK-' . date('Y') . '-' . str_pad($totalEntradas + 1, 3, '0', STR_PAD_LEFT);
$hoy            = date('Y-m-d');

$dependenciasList = [
    'Administración','Almacén','Biblioteca','Bienestar Universitario',
    'Departamento de Sistemas','Dirección Académica','Facultad de Ciencias Económicas',
    'Facultad de Ciencias Naturales','Facultad de Ingeniería',
    'Oficina de Gestión Informática','Planeación','Rectoría',
    'Registros y Control','Talento Humano','Tesorería',
    'Vicerrectoría Académica','Vicerrectoría Administrativa',
];
$accesoriosList = ['Cargador','Mouse','Teclado','Maletín','Cable de poder','Otros'];

// Datos precargados al aprobar una solicitud de ticket (ver modulos/entradas/_solicitudes.php).
$pfSolicitudId  = 0;
$pfTicket       = '';
$pfQuienEntrega = '';
$pfContacto     = '';
$pfMotivo       = '';
$pfObservaciones = '';

$solicitudIdGet = (int)($_GET['solicitud_id'] ?? 0);
if ($solicitudIdGet > 0) {
    $solQ = $pdo->prepare("SELECT * FROM ticket_solicitudes WHERE id = ? AND estado = 'Pendiente'");
    $solQ->execute([$solicitudIdGet]);
    $sol = $solQ->fetch();
    if ($sol) {
        $pfSolicitudId   = (int)$sol['id'];
        $pfTicket        = $sol['ticket_numero'];
        $pfQuienEntrega  = $sol['quien_entrega'];
        $pfContacto      = $sol['contacto'] ?? '';
        $pfMotivo        = "[Ticket #{$pfTicket}] " . $sol['ticket_asunto'];
        $pfObservaciones = "Equipo reportado desde osTicket, ticket #{$pfTicket}.";
        $codigoAuto      = $pfTicket;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $fechaIngRaw   = trim($_POST['fecha_ingreso']  ?? '');
        $dependencia   = trim($_POST['dependencia']    ?? '');
        $quienEntrega  = trim($_POST['quien_entrega']  ?? '');
        $cargo         = trim($_POST['cargo']          ?? '');
        $contacto      = trim($_POST['contacto']       ?? '');
        $tipo          = trim($_POST['tipo']           ?? '');
        $marca         = trim($_POST['marca']          ?? '');
        $modelo        = trim($_POST['modelo']         ?? '');
        $serial        = trim($_POST['serial']         ?? '');
        $placaRaw      = trim($_POST['placa']          ?? '');
        $placa         = str_starts_with($placaRaw, '118-') ? $placaRaw : '118-' . $placaRaw;
        $estado        = trim($_POST['estado']         ?? 'Pendiente');
        $motivo        = trim($_POST['motivo']         ?? '');
        $observaciones = trim($_POST['observaciones']  ?? '');
        $accPost       = is_array($_POST['accesorios'] ?? null) ? $_POST['accesorios'] : [];
        $accSel        = array_values(array_intersect($accPost, $accesoriosList));
        $accesorios    = implode(', ', $accSel);

        // Si la entrada viene de una solicitud de ticket, el código es el número de ticket de osTicket.
        $solicitudIdPost  = (int)($_POST['solicitud_id'] ?? 0);
        $ticketCodigoPost = null;
        if ($solicitudIdPost > 0) {
            $solPostQ = $pdo->prepare("SELECT ticket_numero FROM ticket_solicitudes WHERE id = ? AND estado = 'Pendiente'");
            $solPostQ->execute([$solicitudIdPost]);
            $ticketCodigoPost = $solPostQ->fetchColumn() ?: null;
        }

        if ($fechaIngRaw !== '') {
            $dt       = DateTime::createFromFormat('Y-m-d', $fechaIngRaw);
            $fechaIng = $dt ? $dt->format('Y-m-d') . ' ' . date('H:i:s') : date('Y-m-d H:i:s');
        } else {
            $fechaIng = date('Y-m-d H:i:s');
        }

        $tiposValidos   = ['Torre','Portátil','Todo en Uno'];
        $estadosValidos = ['Pendiente','En revisión','Recibido','Entregado'];
        $marcasValidas  = ['HP','Dell','Lenovo','Acer','Asus','Apple','Samsung','Toshiba','MSI','Huawei','Otra'];

        if (!in_array($tipo,  $tiposValidos,  true)) $errores[] = 'Tipo de equipo inválido.';
        if (!in_array($marca, $marcasValidas, true)) $errores[] = 'Marca inválida.';
        if ($modelo       === '') $errores[] = 'El modelo es obligatorio.';
        if ($serial       === '') $errores[] = 'El serial es obligatorio.';
        if (!preg_match('/^118-[0-9]{5}$/', $placa)) $errores[] = 'La placa debe tener el formato 118-00000.';
        if ($dependencia  === '') $errores[] = 'La dependencia es obligatoria.';
        if ($quienEntrega === '') $errores[] = 'El nombre de quien entrega es obligatorio.';
        if ($cargo        === '') $errores[] = 'El cargo es obligatorio.';
        if ($contacto     === '') $errores[] = 'El contacto es obligatorio.';
        if ($motivo       === '') $errores[] = 'El motivo de ingreso es obligatorio.';
        if (!in_array($estado, $estadosValidos, true)) $estado = 'Pendiente';

        if (empty($errores)) {
            if ($ticketCodigoPost !== null) {
                $codigo = $ticketCodigoPost;
                $dupQ   = $pdo->prepare('SELECT COUNT(*) FROM entradas WHERE codigo = ?');
                $dupQ->execute([$codigo]);
                $dupCount = (int)$dupQ->fetchColumn();
                if ($dupCount > 0) {
                    $codigo .= '-R' . ($dupCount + 1);
                }
            } else {
                $totalNuevo = (int)$pdo->query('SELECT COUNT(*) FROM entradas')->fetchColumn();
                $codigo     = 'TK-' . date('Y') . '-' . str_pad($totalNuevo + 1, 3, '0', STR_PAD_LEFT);
            }
            $ins = $pdo->prepare(
                'INSERT INTO entradas
                 (codigo,ticket_numero,tipo,marca,modelo,serial,placa,dependencia,quien_entrega,cargo,contacto,motivo,accesorios,observaciones,estado,fecha_ingreso)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $ins->execute([$codigo,$ticketCodigoPost,$tipo,$marca,$modelo,$serial,$placa,
                           $dependencia,$quienEntrega,$cargo,$contacto,
                           $motivo,$accesorios,$observaciones,$estado,$fechaIng]);
            $nuevaEntradaId = (int)$pdo->lastInsertId();
            registrarMovimiento('entradas', $nuevaEntradaId, 'CREAR', "Nueva entrada {$codigo} registrada");

            if ($solicitudIdPost > 0) {
                $upd = $pdo->prepare(
                    "UPDATE ticket_solicitudes SET estado = 'Aprobada', entrada_id = ?
                     WHERE id = ? AND estado = 'Pendiente'"
                );
                $upd->execute([$nuevaEntradaId, $solicitudIdPost]);
                if ($upd->rowCount() > 0) {
                    registrarMovimiento('ticket_solicitudes', $solicitudIdPost, 'APROBAR', "Solicitud aprobada y registrada como entrada {$codigo}");
                }
            }

            header('Location: ' . BASE_URL . 'modulos/entradas/index.php?msg=creado');
            exit;
        }
    }
}

$tituloPagina = 'Registrar entrada – MASTI';
$moduloActivo = 'entradas';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<style>
/* ── Wizard de pasos ─────────────────────────────── */
.step-wiz{display:flex;align-items:flex-start;padding:1.5rem 2rem 1.25rem;background:#fff;border:1px solid var(--border);border-radius:12px;margin-bottom:1.25rem}
.step-wiz-item{display:flex;flex-direction:column;align-items:center;flex:1;position:relative}
.step-wiz-item+.step-wiz-item::before{content:'';position:absolute;left:calc(-50% + 18px);right:calc(50% + 18px);top:17px;height:2px;background:#e2e8f0;z-index:0}
.step-wiz-item.done+.step-wiz-item::before{background:var(--blue-main)}
.step-wiz-num{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;z-index:1;background:#e2e8f0;color:#64748b;border:2px solid #e2e8f0;transition:.25s}
.step-wiz-item.active .step-wiz-num,.step-wiz-item.done .step-wiz-num{background:var(--blue-main);color:#fff;border-color:var(--blue-main)}
.step-wiz-label{font-size:.73rem;text-align:center;margin-top:.5rem;color:#94a3b8;font-weight:500;line-height:1.3}
.step-wiz-item.active .step-wiz-label,.step-wiz-item.done .step-wiz-label{color:var(--blue-main);font-weight:600}

/* ── Layout ──────────────────────────────────────── */
.reg-layout{display:grid;grid-template-columns:1fr 340px;gap:1.25rem;align-items:start}
@media(max-width:920px){.reg-layout{grid-template-columns:1fr}}

/* ── Sección card ────────────────────────────────── */
.sec-card{background:#fff;border:1px solid var(--border);border-radius:12px;padding:1.5rem;margin-bottom:1rem}
.sec-hdr{display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem;padding-bottom:.75rem;border-bottom:2px solid var(--border)}
.sec-num{width:30px;height:30px;border-radius:50%;background:var(--blue-main);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0}
.sec-title{font-size:1rem;font-weight:700;color:var(--blue-main)}

/* ── Campos con ícono ────────────────────────────── */
.iw{position:relative}
.iw>.bi{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem;pointer-events:none;z-index:2}
.iw>.form-control,.iw>.form-select{padding-left:2.25rem}
.iw-ta>.bi{top:.65rem;transform:none}
.iw-ta>textarea{padding-left:2.25rem}

/* ── Placa ───────────────────────────────────────── */
.placa-wrap{display:flex;align-items:stretch}
.placa-pre{background:#f1f5f9;border:1px solid #d1d5db;border-right:none;padding:0 .75rem;border-radius:6px 0 0 6px;font-weight:700;font-size:.82rem;color:#64748b;display:flex;align-items:center;white-space:nowrap}
.placa-input{border-radius:0 6px 6px 0!important;flex:1}
.placa-ok{font-size:.73rem;color:#16a34a;margin-top:.2rem;display:none}
.placa-ok.show{display:block}

/* ── Accesorios checkboxes ───────────────────────── */
.acc-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem}
@media(max-width:600px){.acc-grid{grid-template-columns:repeat(2,1fr)}}
.acc-item{display:flex;align-items:center;gap:.5rem;padding:.5rem .75rem;border:1.5px solid var(--border);border-radius:8px;cursor:pointer;transition:.15s;user-select:none}
.acc-item:hover{border-color:var(--blue-main);background:rgba(37,99,235,.04)}
.acc-item.checked{border-color:var(--blue-main);background:rgba(37,99,235,.07)}
.acc-item input[type=checkbox]{display:none}
.acc-ico{font-size:.95rem;color:#94a3b8;transition:.15s}
.acc-item.checked .acc-ico{color:var(--blue-main)}
.acc-lbl{font-size:.82rem;font-weight:500}

/* ── Contador de caracteres ──────────────────────── */
.char-cnt{font-size:.72rem;color:#94a3b8;text-align:right;margin-top:.2rem}
.char-cnt.warn{color:#dc2626}

/* ── Botones de acción ───────────────────────────── */
.form-act{display:flex;gap:.75rem;justify-content:flex-end;margin-top:.25rem}

/* ── Panel resumen (derecha) ─────────────────────── */
.res-card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;position:sticky;top:80px}
.res-head{display:flex;justify-content:space-between;align-items:center;padding:1rem 1.25rem;border-bottom:1px solid var(--border)}
.res-head h3{font-size:.9rem;font-weight:700;margin:0}
.res-img{text-align:center;padding:1rem 1rem .5rem}
.res-img img{max-width:110px;border-radius:8px}
.res-code{text-align:center;font-weight:700;font-size:.88rem;color:var(--blue-main);margin:.25rem 0}
.res-name{text-align:center;font-size:.84rem;font-weight:600;color:var(--text);padding:0 1rem .5rem}
.res-badge-wrap{text-align:center;margin-bottom:.75rem}
.res-fields{padding:0 1rem 1rem}
.res-row{display:grid;grid-template-columns:125px 1fr;align-items:start;gap:.2rem;font-size:.77rem;padding:.28rem 0;border-bottom:1px solid #f8fafc}
.res-row:last-child{border-bottom:none}
.res-key{color:#94a3b8;font-weight:500}
.res-val{font-weight:600;word-break:break-word;color:var(--text)}
.res-val.empty{color:#94a3b8;font-style:italic;font-weight:400}
.res-acc-row{display:flex;justify-content:space-between;font-size:.76rem;padding:.18rem 0;border-bottom:1px solid #f8fafc}
.res-acc-row:last-child{border-bottom:none}
.res-acc-si{color:var(--blue-main);font-weight:600}
.res-acc-no{color:#94a3b8}
</style>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/entradas/index.php">Entradas por Diagnóstico</a></li>
    <li class="breadcrumb-item active">Registrar entrada</li>
  </ol>
</nav>

<?php $volverUrl = BASE_URL . 'modulos/entradas/index.php' . ($pfSolicitudId > 0 ? '?vista=solicitudes' : ''); ?>

<!-- Encabezado -->
<div class="page-header">
  <div>
    <h1><i class="bi bi-box-arrow-in-down text-primary"></i> Registrar entrada</h1>
    <p>
      <?php if ($pfSolicitudId > 0): ?>
        Aprobando la solicitud del ticket <strong>#<?= htmlspecialchars($pfTicket) ?></strong>: complete los datos del equipo para registrar la entrada.
      <?php else: ?>
        Formulario de recepción de computadores que ingresan para revisión técnica.
      <?php endif; ?>
    </p>
  </div>
  <a href="<?= $volverUrl ?>" class="btn-outline-masti">
    <i class="bi bi-arrow-left"></i> Volver al listado
  </a>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger mb-3">
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <?= implode('<br>', array_map('htmlspecialchars', $errores)) ?>
</div>
<?php endif; ?>

<!-- Wizard de pasos -->
<div class="step-wiz">
  <div class="step-wiz-item active" id="sw1">
    <div class="step-wiz-num">1</div>
    <div class="step-wiz-label">Información del ingreso</div>
  </div>
  <div class="step-wiz-item" id="sw2">
    <div class="step-wiz-num">2</div>
    <div class="step-wiz-label">Información del computador</div>
  </div>
  <div class="step-wiz-item" id="sw3">
    <div class="step-wiz-num">3</div>
    <div class="step-wiz-label">Motivo y accesorios</div>
  </div>
</div>

<form method="POST" id="regForm">
  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
  <input type="hidden" name="solicitud_id" value="<?= $pfSolicitudId ?>">

  <div class="reg-layout">
    <!-- ── Columna izquierda ── -->
    <div>

      <!-- Sección 1: Información del ingreso -->
      <div class="sec-card">
        <div class="sec-hdr">
          <div class="sec-num">1</div>
          <span class="sec-title">Información del ingreso</span>
        </div>
        <div class="row g-3">
          <?php if ($pfSolicitudId > 0): ?>
          <div class="col-md-4">
            <label class="form-label">Ticket</label>
            <div class="iw">
              <i class="bi bi-ticket-detailed"></i>
              <input type="text" class="form-control form-control-sm" value="#<?= htmlspecialchars($pfTicket) ?>" readonly
                     style="background:#F8FAFC;font-weight:600;color:var(--blue-main)">
            </div>
          </div>
          <?php endif; ?>
          <div class="col-md-4">
            <label class="form-label">Fecha de ingreso</label>
            <div class="iw">
              <i class="bi bi-calendar3"></i>
              <input type="date" name="fecha_ingreso" id="fi_fecha" class="form-control form-control-sm"
                     value="<?= $hoy ?>" onchange="actualizarResumen()">
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Dependencia de procedencia <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-building"></i>
              <select name="dependencia" id="fi_dep" class="form-select form-select-sm" required onchange="actualizarResumen()">
                <option value="">Seleccione una dependencia</option>
                <?php foreach ($dependenciasList as $dep): ?>
                <option><?= htmlspecialchars($dep) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Quien entrega <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-person"></i>
              <input type="text" name="quien_entrega" id="fi_quien" class="form-control form-control-sm"
                     value="<?= htmlspecialchars($pfQuienEntrega) ?>"
                     placeholder="Nombre completo" required oninput="actualizarResumen()">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Cargo <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-person-badge"></i>
              <input type="text" name="cargo" id="fi_cargo" class="form-control form-control-sm"
                     placeholder="Auxiliar administrativo" required oninput="actualizarResumen()">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Contacto <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-telephone"></i>
              <input type="text" name="contacto" id="fi_contacto" class="form-control form-control-sm"
                     value="<?= htmlspecialchars($pfContacto) ?>"
                     placeholder="312 555 0182" required oninput="actualizarResumen()">
            </div>
          </div>
        </div>
      </div>

      <!-- Sección 2: Información del computador -->
      <div class="sec-card">
        <div class="sec-hdr">
          <div class="sec-num">2</div>
          <span class="sec-title">Información del computador</span>
        </div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Tipo de equipo <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-pc-display"></i>
              <select name="tipo" id="fi_tipo" class="form-select form-select-sm" required onchange="actualizarResumen()">
                <option value="">Seleccione el tipo</option>
                <option>Torre</option>
                <option>Portátil</option>
                <option>Todo en Uno</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Marca <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-bookmark"></i>
              <select name="marca" id="fi_marca" class="form-select form-select-sm" required onchange="actualizarResumen()">
                <option value="">Seleccione la marca</option>
                <?php foreach (['HP','Dell','Lenovo','Acer','Asus','Apple','Samsung','Toshiba','MSI','Huawei','Otra'] as $m): ?>
                <option><?= $m ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Modelo <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-box"></i>
              <input type="text" name="modelo" id="fi_modelo" class="form-control form-control-sm"
                     placeholder="Ej: ProBook 440 G8" required oninput="actualizarResumen()">
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Serial / Referencia <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-upc-scan"></i>
              <input type="text" name="serial" id="fi_serial" class="form-control form-control-sm"
                     placeholder="Ej: 5CD1234ABC" required oninput="actualizarResumen()">
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">No. de placa <span class="text-danger">*</span></label>
            <div class="placa-wrap">
              <span class="placa-pre">118-</span>
              <input type="text" name="placa" id="fi_placa" class="form-control form-control-sm placa-input"
                     placeholder="00000" maxlength="5" pattern="[0-9]{5}" inputmode="numeric"
                     title="Ingresa 5 dígitos" required oninput="onPlaca(this)">
            </div>
            <div class="placa-ok" id="placaOk">
              <i class="bi bi-check-circle-fill me-1"></i>Formato correcto (118-<span id="placaVal"></span>)
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Estado de recepción <span class="text-danger">*</span></label>
            <div class="iw">
              <i class="bi bi-activity"></i>
              <select name="estado" id="fi_estado" class="form-select form-select-sm" onchange="actualizarResumen()">
                <option value="Pendiente" selected>Pendiente</option>
                <option value="En revisión">En revisión</option>
                <option value="Recibido">Recibido</option>
                <option value="Entregado">Entregado</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- Sección 3: Motivo y accesorios -->
      <div class="sec-card">
        <div class="sec-hdr">
          <div class="sec-num">3</div>
          <span class="sec-title">Motivo y accesorios</span>
        </div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Motivo de ingreso <span class="text-danger">*</span></label>
            <div class="iw iw-ta">
              <i class="bi bi-chat-text"></i>
              <textarea name="motivo" id="fi_motivo" class="form-control form-control-sm" rows="3"
                        required maxlength="500"
                        placeholder="Describa el motivo por el cual ingresa el equipo..."
                        oninput="onMotivo(this)"><?= htmlspecialchars($pfMotivo) ?></textarea>
            </div>
            <div class="char-cnt"><span id="motivoCnt"><?= mb_strlen($pfMotivo) ?></span>/500</div>
          </div>
          <div class="col-12">
            <label class="form-label">Accesorios recibidos</label>
            <?php
            $accIcons = [
                'Cargador'       => 'bi-plug',
                'Mouse'          => 'bi-mouse2',
                'Teclado'        => 'bi-keyboard',
                'Maletín'        => 'bi-briefcase',
                'Cable de poder' => 'bi-lightning',
                'Otros'          => 'bi-three-dots',
            ];
            ?>
            <div class="acc-grid" id="accGrid">
              <?php foreach ($accesoriosList as $acc): ?>
              <label class="acc-item" onclick="toggleAcc(this)">
                <input type="checkbox" name="accesorios[]" value="<?= htmlspecialchars($acc) ?>">
                <i class="bi <?= $accIcons[$acc] ?? 'bi-box' ?> acc-ico"></i>
                <span class="acc-lbl"><?= htmlspecialchars($acc) ?></span>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label">Observaciones</label>
            <div class="iw iw-ta">
              <i class="bi bi-pencil-square"></i>
              <textarea name="observaciones" id="fi_obs" class="form-control form-control-sm" rows="2"
                        placeholder="Ingrese observaciones adicionales..."
                        oninput="actualizarResumen()"><?= htmlspecialchars($pfObservaciones) ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Botones -->
      <div class="form-act">
        <a href="<?= $volverUrl ?>" class="btn-outline-masti">
          <i class="bi bi-x"></i> Cancelar
        </a>
        <button type="button" class="btn-outline-masti" onclick="guardarBorrador()">
          <i class="bi bi-floppy"></i> Guardar borrador
        </button>
        <button type="submit" class="btn-primary-masti">
          <i class="bi bi-check2"></i> Registrar entrada
        </button>
      </div>

    </div><!-- /columna izquierda -->

    <!-- ── Panel Resumen ── -->
    <div>
      <div class="res-card">
        <div class="res-head">
          <h3>Resumen del ingreso</h3>
          <span class="badge-estado badge-ent-pendiente" id="resBadgeEstado">Pendiente</span>
        </div>
        <div class="res-img">
          <img src="<?= BASE_URL ?>assets/img/laptop.png" alt="Equipo"
               onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 80 60%22%3E%3Crect width=%2280%22 height=%2252%22 rx=%225%22 fill=%22%23e2e8f0%22/%3E%3Crect x=%228%22 y=%228%22 width=%2264%22 height=%2236%22 rx=%223%22 fill=%22%2394a3b8%22/%3E%3Crect x=%2220%22 y=%2252%22 width=%2240%22 height=%228%22 rx=%224%22 fill=%22%23cbd5e1%22/%3E%3C/svg%3E'">
        </div>
        <div class="res-code">
          <i class="bi bi-ticket-detailed me-1" style="font-size:.78rem"></i><?= htmlspecialchars($codigoAuto) ?>
        </div>
        <div class="res-badge-wrap">
          <span class="badge bg-light text-dark border" id="resTipoBadge" style="font-size:.71rem">—</span>
        </div>
        <div class="res-name" id="resNombre">—</div>
        <div class="res-fields" id="resFields"></div>
      </div>
    </div>

  </div><!-- /.reg-layout -->
</form>

<script>
const ACC_LIST = <?= json_encode($accesoriosList, JSON_UNESCAPED_UNICODE) ?>;
const BADGE_MAP = {
    'Pendiente':   'badge-ent-pendiente',
    'En revisión': 'badge-ent-revision',
    'Recibido':    'badge-ent-recibido',
    'Entregado':   'badge-ent-entregado',
};

if (typeof esc !== 'function') {
    function esc(s) { const d = document.createElement('div'); d.textContent = String(s ?? ''); return d.innerHTML; }
}
function g(id)  { return document.getElementById(id); }
function gv(id) { return (g(id)?.value ?? '').trim(); }

function onPlaca(inp) {
    inp.value = inp.value.replace(/\D/g, '').slice(0, 5);
    const ok = g('placaOk');
    if (inp.value.length === 5) {
        g('placaVal').textContent = inp.value;
        ok.classList.add('show');
    } else {
        ok.classList.remove('show');
    }
    actualizarResumen();
}

function onMotivo(ta) {
    const n = ta.value.length;
    const cnt = g('motivoCnt');
    cnt.textContent = n;
    cnt.parentElement.classList.toggle('warn', n >= 480);
    actualizarResumen();
}

function toggleAcc(lbl) {
    event.preventDefault();
    const cb = lbl.querySelector('input[type=checkbox]');
    cb.checked = !cb.checked;
    lbl.classList.toggle('checked', cb.checked);
    actualizarResumen();
}

function rv(v, emptyTxt) {
    return v
        ? `<span class="res-val">${esc(v)}</span>`
        : `<span class="res-val empty">${esc(emptyTxt || '—')}</span>`;
}

function actualizarResumen() {
    const tipo     = gv('fi_tipo');
    const marca    = gv('fi_marca');
    const modelo   = gv('fi_modelo');
    const serial   = gv('fi_serial');
    const placaNum = gv('fi_placa');
    const placa    = placaNum.length === 5 ? '118-' + placaNum : '';
    const dep      = gv('fi_dep');
    const quien    = gv('fi_quien');
    const cargo    = gv('fi_cargo');
    const contacto = gv('fi_contacto');
    const motivo   = gv('fi_motivo');
    const fecha    = gv('fi_fecha');
    const estado   = gv('fi_estado') || 'Pendiente';
    const accChk   = [...document.querySelectorAll('#accGrid input[type=checkbox]:checked')].map(c => c.value);

    // Estado badge (header del panel)
    const badge = g('resBadgeEstado');
    badge.className  = 'badge-estado ' + (BADGE_MAP[estado] || 'badge-ent-pendiente');
    badge.textContent = estado;

    // Tipo badge
    g('resTipoBadge').textContent = tipo || '—';

    // Nombre del equipo
    g('resNombre').textContent = (marca && modelo) ? `${marca} ${modelo}` : (marca || modelo || '—');

    // Fecha formateada
    let fechaFmt = '—';
    if (fecha) {
        const d = new Date(fecha + 'T00:00:00');
        fechaFmt = d.toLocaleDateString('es-CO', { day: '2-digit', month: '2-digit', year: 'numeric' });
    }

    const estadoBadge = `<span class="badge-estado ${BADGE_MAP[estado] || 'badge-ent-pendiente'}">${esc(estado)}</span>`;

    const accRows = ACC_LIST.map(a =>
        `<div class="res-acc-row">
           <span>${esc(a)}</span>
           <span class="${accChk.includes(a) ? 'res-acc-si' : 'res-acc-no'}">${accChk.includes(a) ? 'Sí' : 'No'}</span>
         </div>`
    ).join('');

    g('resFields').innerHTML = `
        <div class="res-row"><span class="res-key">Tipo de equipo:</span>${rv(tipo)}</div>
        <div class="res-row"><span class="res-key">Marca / Modelo:</span>${rv((marca && modelo) ? `${marca} ${modelo}` : '')}</div>
        <div class="res-row"><span class="res-key">Placa:</span>${rv(placa)}</div>
        <div class="res-row"><span class="res-key">Serial:</span>${rv(serial)}</div>
        <div class="res-row"><span class="res-key">Dependencia:</span>${rv(dep, 'Seleccione una dependencia')}</div>
        <div class="res-row"><span class="res-key">Quien entrega:</span>${rv(quien, 'Nombre completo')}</div>
        <div class="res-row"><span class="res-key">Cargo:</span>${rv(cargo)}</div>
        <div class="res-row"><span class="res-key">Contacto:</span>${rv(contacto)}</div>
        <div class="res-row"><span class="res-key">Fecha de ingreso:</span>${rv(fechaFmt)}</div>
        <div class="res-row"><span class="res-key">Estado de recepción:</span><span class="res-val">${estadoBadge}</span></div>
        <div class="res-row"><span class="res-key">Motivo de ingreso:</span>${rv(motivo, 'Sin motivo registrado')}</div>
        <div class="res-row" style="display:block">
            <span class="res-key" style="display:block;margin-bottom:.35rem">Accesorios:</span>
            ${accRows}
        </div>
    `;

    actualizarPasos();
}

function actualizarPasos() {
    const s1 = gv('fi_dep') && gv('fi_quien') && gv('fi_cargo') && gv('fi_contacto');
    const s2 = gv('fi_tipo') && gv('fi_marca') && gv('fi_modelo') && gv('fi_serial') && gv('fi_placa').length === 5;
    const s3 = gv('fi_motivo');

    ['sw1','sw2','sw3'].forEach(id => g(id)?.classList.remove('active','done'));

    if (s1 && s2 && s3) {
        ['sw1','sw2','sw3'].forEach(id => g(id)?.classList.add('done'));
    } else if (s1 && s2) {
        g('sw1')?.classList.add('done');
        g('sw2')?.classList.add('done');
        g('sw3')?.classList.add('active');
    } else if (s1) {
        g('sw1')?.classList.add('done');
        g('sw2')?.classList.add('active');
    } else {
        g('sw1')?.classList.add('active');
    }
}

function guardarBorrador() {
    const datos = {
        fecha: gv('fi_fecha'), dep: gv('fi_dep'), quien: gv('fi_quien'),
        cargo: gv('fi_cargo'), contacto: gv('fi_contacto'), tipo: gv('fi_tipo'),
        marca: gv('fi_marca'), modelo: gv('fi_modelo'), serial: gv('fi_serial'),
        placa: gv('fi_placa'), estado: gv('fi_estado'), motivo: gv('fi_motivo'),
        obs: gv('fi_obs'),
        acc: [...document.querySelectorAll('#accGrid input[type=checkbox]:checked')].map(c => c.value),
    };
    try { localStorage.setItem('masti_borrador_entrada', JSON.stringify(datos)); } catch (e) {}
    if (typeof mostrarToast === 'function') {
        mostrarToast('Borrador guardado correctamente.', 'success');
    } else {
        alert('Borrador guardado.');
    }
}

function cargarBorrador() {
    try {
        const raw = localStorage.getItem('masti_borrador_entrada');
        if (!raw) return;
        const d = JSON.parse(raw);
        const setv = (id, v) => { if (v && g(id)) g(id).value = v; };
        setv('fi_fecha', d.fecha); setv('fi_dep', d.dep); setv('fi_quien', d.quien);
        setv('fi_cargo', d.cargo); setv('fi_contacto', d.contacto); setv('fi_tipo', d.tipo);
        setv('fi_marca', d.marca); setv('fi_modelo', d.modelo); setv('fi_serial', d.serial);
        setv('fi_estado', d.estado); setv('fi_motivo', d.motivo); setv('fi_obs', d.obs);
        if (d.placa) { const p = g('fi_placa'); if (p) { p.value = d.placa; onPlaca(p); } }
        if (d.motivo) onMotivo(g('fi_motivo'));
        if (d.acc?.length) {
            document.querySelectorAll('#accGrid .acc-item').forEach(lbl => {
                const cb = lbl.querySelector('input');
                if (d.acc.includes(cb?.value)) { cb.checked = true; lbl.classList.add('checked'); }
            });
        }
        actualizarResumen();
    } catch (e) {}
}

document.getElementById('regForm')?.addEventListener('submit', () => {
    try { localStorage.removeItem('masti_borrador_entrada'); } catch (e) {}
});

document.addEventListener('DOMContentLoaded', () => {
    cargarBorrador();
    actualizarResumen();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
