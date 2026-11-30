<?php
/**
 * Generar documento DOCX de diagnóstico técnico + ONLYOFFICE
 * Flujo: Datos equipo → Selección plantilla → Generar DOCX → ONLYOFFICE
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Generar Documento de Diagnóstico – MASTI';
$moduloActivo = 'diagnosticos';

$diagId = (int)($_GET['id'] ?? 0);
if (!$diagId) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();

// Datos del diagnóstico + equipo
$stmt = $pdo->prepare(
    'SELECT d.id, d.estado, d.diagnostico_tecnico, d.procedimiento,
            e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.estado AS estado_eq, e.dependencia, e.quien_entrega,
            e.motivo, e.codigo, e.ticket_numero, e.fecha_ingreso
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE d.id = ?'
);
$stmt->execute([$diagId]);
$diag = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$diag) {
    header('Location: index.php');
    exit;
}

// Datos del solicitante del ticket (nombre, cargo, oficina) para precargar
// las variables USUARIOFINAL / CARGO2 / OFICINA2 de la firma "Recibió".
$solicitanteTicket = datosSolicitanteOsTicket($diag['ticket_numero'] ?? null);

// Datos del agente que generó sesión en el inventario, para precargar
// USUARIOELA / CARGO1 / OFICINA1 de la firma "Elaboró" (es quien elabora el documento).
$agenteElabora = [
    'nombre'   => $_SESSION['usuario']     ?? '',
    'cargo'    => cargoAgente((int)($_SESSION['staff_id'] ?? 0)),
    'oficina'  => $_SESSION['dependencia'] ?? '',
];

// Plantillas disponibles
$plantillas = $pdo->query(
    "SELECT id, name, description, original_path, detected_fields, photo_slots
     FROM document_templates
     WHERE category = 'Diagnóstico' AND status = 'activa'
     ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Discos registrados en Insumos (para elegirlos en las tarjetas de disco del formulario)
require_once __DIR__ . '/../../includes/insumos_helpers.php';
$insumosJs = array_map(fn($r) => [
        'id'        => (int)$r['id'],
        'tipo'      => $r['tipo'],
        'marca'     => $r['marca'],
        'modelo'    => $r['modelo'],
        'capacidad' => formatearCapacidad((int)$r['capacidad_gb']),
        'serial'    => $r['serial'],
        'estado'    => $r['estado'],
        // Un disco solo puede usarse una vez: si ya tiene uso se informa dónde (el asistente lo bloquea)
        'uso'       => $r['uso_ticket'] === null ? null : [
            'diag'   => $r['uso_diag'] === null ? null : (int)$r['uso_diag'],
            'rol'    => $r['uso_rol'],
            'ticket' => $r['uso_ticket'],
            'placa'  => $r['uso_placa'],
        ],
    ],
    $pdo->query(
        "SELECT i.id, i.tipo, i.marca, i.modelo, i.capacidad_gb, i.serial, i.estado,
                u.diagnostico_id AS uso_diag, u.rol AS uso_rol, u.ticket AS uso_ticket, u.placa AS uso_placa
         FROM insumos i
         LEFT JOIN insumos_usos u ON u.insumo_id = i.id
         ORDER BY FIELD(i.tipo,'SSD','HDD','NVMe'), i.marca, i.modelo, i.capacidad_gb, i.serial"
    )->fetchAll(PDO::FETCH_ASSOC)
);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<style>
/* ── Wizard ── */
.ia-wizard{width:100%}
.ia-steps{display:flex;gap:0;margin-bottom:1.5rem;border-radius:.5rem;overflow:hidden;border:1px solid #BBF7D0}
.ia-step{flex:1;padding:.55rem .5rem;text-align:center;font-size:.72rem;font-weight:600;background:#F0FDF4;color:#15803D;border-right:1px solid #BBF7D0;cursor:default;transition:background .2s}
.ia-step:last-child{border-right:none}
.ia-step.activo{background:#16A34A;color:#fff}
.ia-step.completado{background:#DCFCE7;color:#14532D}
.ia-step .paso-num{display:block;font-size:1rem;font-weight:800}
.ia-card{background:#fff;border:1px solid #e2e8f0;border-radius:.75rem;padding:1.5rem;margin-bottom:1rem}
.ia-card-title{font-size:.9rem;font-weight:700;color:#0D3D2F;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem}
.equipo-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.5rem;margin-bottom:0}
@media (max-width:1100px){.equipo-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:520px){.equipo-grid{grid-template-columns:minmax(0,1fr)}}
.eq-dato{background:#F0FDF4;border:1px solid #BBF7D0;border-radius:.4rem;padding:.4rem .6rem}
.eq-dato .lbl{font-size:.65rem;font-weight:700;color:#15803D;text-transform:uppercase;letter-spacing:.03em}
.eq-dato .val{font-size:.82rem;color:#0D3D2F;font-weight:600;word-break:break-all}
.ia-textarea{width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.6rem .75rem;font-size:.82rem;line-height:1.5;resize:vertical;font-family:inherit;background:#FAFAFA;transition:border-color .2s}
.ia-textarea:focus{outline:none;border-color:#16A34A;background:#fff;box-shadow:0 0 0 3px #dcfce7}
.ia-spinner{display:none;flex-direction:column;align-items:center;gap:1rem;padding:2rem}
.ia-spinner .spin{width:48px;height:48px;border:4px solid #DCFCE7;border-top:4px solid #16A34A;border-radius:50%;animation:giro 1s linear infinite}
@keyframes giro{to{transform:rotate(360deg)}}
.ia-spinner .spin-msg{color:#15803D;font-size:.85rem;font-weight:600}
.oo-frame-wrap{width:100%;height:calc(100vh - 150px);min-height:680px;border:1px solid #e2e8f0;border-radius:.5rem;overflow:hidden;background:#f8fafc}
.oo-frame-wrap:fullscreen{height:100vh;min-height:0;border:none;border-radius:0}
#oo-container{width:100%;height:100%}
.paso-panel{display:none}
.paso-panel.visible{display:block}
.nav-btns{display:flex;gap:.75rem;justify-content:space-between;margin-top:1rem}
.tpl-card{border:2px solid #e2e8f0;border-radius:.5rem;padding:.75rem 1rem;cursor:pointer;transition:all .2s;background:#fff;user-select:none}
.tpl-card:hover{border-color:#16A34A;background:#F0FDF4}
.tpl-card.seleccionada{border-color:#16A34A;background:#DCFCE7;box-shadow:0 0 0 3px #bbf7d0}
.tpl-card input[type=radio]{display:none}
.tpl-nombre{font-size:.83rem;font-weight:700;color:#0D3D2F;margin-bottom:.25rem}
.tpl-desc{font-size:.72rem;color:#6b7280;line-height:1.4}
.tpl-badge{display:inline-flex;align-items:center;gap:.2rem;font-size:.65rem;font-weight:600;padding:.15rem .4rem;border-radius:999px;background:#DCFCE7;color:#15803D;margin-top:.35rem}
.tpl-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.75rem;padding:.25rem}
.slots-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem}
@media (min-width:1100px){.slots-grid{grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}}
.campo-preview{background:#F0FDF4;border-left:3px solid #16A34A;padding:.6rem .9rem;border-radius:0 .4rem .4rem 0;margin-bottom:.75rem}
.campo-preview .cp-titulo{font-size:.7rem;font-weight:700;color:#15803D;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem}
.aviso-ia{background:#FEFCE8;border:1px solid #FDE047;border-radius:.4rem;padding:.5rem .75rem;font-size:.75rem;color:#713F12;margin-bottom:1rem}
.comp-row{display:grid;grid-template-columns:2fr 1.5fr 1.5fr 1fr 1fr 1.5fr 1fr;gap:.4rem;margin-bottom:.4rem}
.comp-row input{border:1px solid #d1d5db;border-radius:.35rem;padding:.3rem .5rem;font-size:.75rem;background:#fff;width:100%;font-family:inherit}
.comp-row input:focus{outline:none;border-color:#16A34A;box-shadow:0 0 0 2px #dcfce7}
.comp-hdr{display:grid;grid-template-columns:2fr 1.5fr 1.5fr 1fr 1fr 1.5fr 1fr;gap:.4rem;margin-bottom:.25rem;font-size:.62rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.03em}
</style>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php"><i class="bi bi-house-door"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="index.php">Diagnósticos Técnicos</a></li>
        <li class="breadcrumb-item active">Generar documento</li>
    </ol>
</nav>

<div class="page-header" style="margin-bottom:.75rem">
    <div>
        <h1><i class="bi bi-file-earmark-word text-primary"></i> Generar Documento de Diagnóstico</h1>
        <p>Ticket <strong><?= htmlspecialchars($diag['codigo']) ?></strong> · <?= htmlspecialchars($diag['marca']) ?> <?= htmlspecialchars($diag['modelo']) ?></p>
    </div>
    <a href="index.php" class="btn-outline-masti"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<div class="ia-wizard">

    <!-- Indicador de pasos -->
    <div class="ia-steps">
        <div class="ia-step activo" id="ind-1"><span class="paso-num">1</span> Datos y plantilla</div>
        <div class="ia-step"        id="ind-2"><span class="paso-num">2</span> Documento</div>
    </div>

    <!-- PASO 1: Datos del equipo + plantilla + componentes -->
    <div class="paso-panel visible" id="paso-1">

        <!-- Información del equipo -->
        <div class="ia-card">
            <div class="ia-card-title"><i class="bi bi-pc-display"></i> Información del equipo</div>
            <div class="equipo-grid">
                <?php
                $camposEq = [
                    'Ticket'      => $diag['codigo'],
                    'Tipo'        => $diag['tipo'],
                    'Marca'       => $diag['marca'],
                    'Modelo'      => $diag['modelo'],
                    'Serial'      => $diag['serial'],
                    'Placa'       => $diag['placa'],
                    'Estado'      => $diag['estado_eq'],
                    'Dependencia' => $diag['dependencia'],
                ];
                foreach ($camposEq as $lbl => $val): ?>
                <div class="eq-dato">
                    <div class="lbl"><?= $lbl ?></div>
                    <div class="val"><?= htmlspecialchars($val ?: '—') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($diag['motivo']): ?>
            <div style="margin-top:.75rem;padding:.5rem .75rem;background:#FEF9C3;border-radius:.4rem;font-size:.78rem;color:#713F12">
                <strong>Falla reportada:</strong> <?= htmlspecialchars($diag['motivo']) ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Selección de plantilla -->
        <div class="ia-card">
            <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                <div class="ia-card-title mb-0"><i class="bi bi-file-earmark-word"></i> Seleccionar plantillas Word</div>
                <span id="contador-plantillas" style="font-size:.72rem;font-weight:600;color:#15803D;background:#DCFCE7;padding:.2rem .6rem;border-radius:999px;border:1px solid #BBF7D0">
                    Ninguna seleccionada
                </span>
            </div>
            <div style="font-size:.72rem;color:#6b7280;margin-bottom:.6rem">
                <i class="bi bi-info-circle me-1"></i><span id="hint-seleccion">Puedes seleccionar <strong>varias plantillas</strong> para generar todos los documentos en un solo clic.</span>
            </div>
            <?php if (empty($plantillas)): ?>
            <div class="alert alert-warning">No hay plantillas activas. Sube plantillas desde <strong>Plantillas Documentales</strong>.</div>
            <?php else: ?>
            <div class="tpl-grid" id="tpl-grid">
                <?php foreach ($plantillas as $p):
                    $nombre = $p['name'];
                    $badges = [];
                    $tieneComponentes = false;
                    if (stripos($nombre, 'COMPLETO') !== false || stripos($nombre, 'FORMATEO') !== false) {
                        $badges = ['Diagnóstico','Procedimiento','Concepto'];
                    } elseif (stripos($nombre, 'SIMPLE') !== false) {
                        $badges = ['Diagnóstico'];
                    } elseif (stripos($nombre, 'ESTÁNDAR') !== false || stripos($nombre, 'LABORATORIO') !== false) {
                        $badges = ['Diagnóstico','Procedimiento'];
                    } elseif (stripos($nombre, 'ESPECIFICACIONES') !== false) {
                        $badges = ['Especificaciones','Diagnóstico','Procedimiento'];
                    } else {
                        $badges = ['Diagnóstico'];
                    }
                    if (stripos($nombre, 'COMPLETO') !== false || stripos($nombre, 'ESPECIFICACIONES') !== false) {
                        $tieneComponentes = true;
                    }
                ?>
                <?php
                    $fieldsJson  = $p['detected_fields'] ?? null;
                    $fieldsArr   = $fieldsJson ? json_decode($fieldsJson, true) : [];
                    $fieldsData  = htmlspecialchars($fieldsJson ?? '[]', ENT_QUOTES);
                    $photoSlots  = (int)($p['photo_slots'] ?? 0);
                    // Campos automáticos conocidos (no necesitan input manual)
                    $camposAuto = ['TICKET','FECHA_LARGA','FECHA_CORTA','FECHA_HOY','DIA','MES','AÑO',
                                   'TIPO','MARCA','MODELO','SERIAL','PLACA','ESTADO','EQUIPO',
                                   'DEPENDENCIA','QUIEN_ENTREGA','MOTIVO'];
                    $camposManualesArr = array_values(array_filter($fieldsArr, fn($c) => !in_array($c, $camposAuto)));
                    $manualData = htmlspecialchars(json_encode($camposManualesArr), ENT_QUOTES);
                ?>
                <div class="tpl-card" data-id="<?= $p['id'] ?>"
                     data-comp="<?= $tieneComponentes ? '1' : '0' ?>"
                     data-fields="<?= $fieldsData ?>"
                     data-photos="<?= $photoSlots ?>"
                     data-manual="<?= $manualData ?>"
                     onclick="seleccionarPlantilla(<?= $p['id'] ?>, this)">
                    <div class="tpl-nombre"><i class="bi bi-file-word text-primary me-1"></i><?= htmlspecialchars($nombre) ?></div>
                    <?php if ($p['description']): ?>
                    <div class="tpl-desc"><?= htmlspecialchars($p['description']) ?></div>
                    <?php endif; ?>
                    <div style="margin-top:.35rem;display:flex;flex-wrap:wrap;gap:.25rem">
                        <?php foreach ($badges as $b): ?>
                        <span class="tpl-badge"><i class="bi bi-check2"></i> <?= $b ?></span>
                        <?php endforeach; ?>
                        <?php if ($tieneComponentes): ?>
                        <span class="tpl-badge" style="background:#DBEAFE;color:#1D4ED8"><i class="bi bi-table"></i> Tablas componentes</span>
                        <?php endif; ?>
                        <?php if ($fieldsArr): ?>
                        <span class="tpl-badge" style="background:#EDE9FE;color:#5B21B6"><i class="bi bi-braces"></i> <?= count($fieldsArr) ?> marcadores</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Panel: campos que se rellenarán automáticamente -->
        <div class="ia-card" id="card-campos" style="display:none">
            <div class="ia-card-title"><i class="bi bi-braces"></i> Campos que se rellenarán automáticamente</div>
            <div style="font-size:.73rem;color:#6b7280;margin-bottom:.6rem">
                Esta plantilla usa los siguientes marcadores. El sistema los reemplazará con los datos del diagnóstico al generar el documento.
            </div>
            <div id="lista-campos-detectados" style="display:flex;flex-wrap:wrap;gap:.3rem"></div>
            <div id="aviso-sin-escanear" style="display:none;font-size:.72rem;color:#9ca3af;font-style:italic">
                Esta plantilla no ha sido escaneada. Ve a
                <a href="<?= BASE_URL ?>modulos/plantillas/index.php" target="_blank">Plantillas Documentales</a>
                y usa el botón <strong>Escanear</strong> para detectar sus marcadores.
            </div>
        </div>

        <!-- Panel: fecha del documento (calendario) -->
        <div class="ia-card" id="card-fecha" style="display:none">
            <div class="ia-card-title"><i class="bi bi-calendar-event"></i> Fecha del documento</div>
            <div style="font-size:.73rem;color:#6b7280;margin-bottom:.75rem">
                Selecciona la fecha que se usará en las variables de fecha (día, mes, año).
            </div>
            <div style="display:flex;align-items:center;gap:.9rem;flex-wrap:wrap">
                <input type="date" id="fecha-doc" required
                    style="font-size:.9rem;padding:.45rem .7rem;border:1.5px solid #86EFAC;border-radius:.45rem;
                           background:#F0FDF4;color:#0D3D2F;outline:none;cursor:pointer"
                    onfocus="this.style.borderColor='#16A34A'" onblur="this.style.borderColor='#86EFAC'"
                    onchange="actualizarVistaFecha()">
                <span id="fecha-doc-vista" style="font-size:.85rem;font-weight:600;color:#15803D"></span>
                <button type="button" onclick="fechaHoy()"
                    style="font-size:.72rem;font-weight:700;color:#15803D;background:#fff;border:1px solid #86EFAC;
                           border-radius:.4rem;padding:.3rem .65rem;cursor:pointer">Hoy</button>
            </div>
        </div>

        <!-- Panel: campos manuales (firmas, cargos, etc.) -->
        <div class="ia-card" id="card-campos-manuales" style="display:none">
            <div class="ia-card-title"><i class="bi bi-pencil-square"></i> Datos adicionales del documento</div>
            <div style="font-size:.73rem;color:#6b7280;margin-bottom:.75rem">
                Estos campos no se obtienen del diagnóstico — complétalos antes de generar.
            </div>
            <div id="inputs-campos-manuales" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.6rem"></div>
        </div>

        <!-- Panel: subir fotos de evidencia -->
        <div class="ia-card" id="card-evidencias" style="display:none">
            <div class="ia-card-title"><i class="bi bi-camera"></i> Evidencias fotográficas</div>
            <div style="font-size:.73rem;color:#6b7280;margin-bottom:.75rem">
                Sube hasta <strong id="txt-num-fotos">6</strong> fotos. Se insertarán en orden en las
                celdas azules de la hoja de evidencias.
            </div>
            <div id="slots-evidencias" class="slots-grid"></div>
        </div>

        <!-- Componentes (condicional) -->
        <div class="ia-card" id="card-componentes" style="display:none">
            <div class="ia-card-title"><i class="bi bi-arrow-left-right"></i> Componentes reemplazados</div>
            <div class="aviso-ia" style="margin-bottom:1rem">
                <i class="bi bi-info-circle me-1"></i>
                Completa si hubo reemplazo físico de componentes. Estos datos llenan las tablas del documento. Deja en blanco si no aplica.
            </div>

            <div class="mb-3">
                <div class="cp-titulo"><i class="bi bi-arrow-up-circle me-1"></i> Unidad retirada</div>
                <div class="comp-hdr"><span>Tipo</span><span>Marca</span><span>Modelo</span><span>Capacidad</span><span>No. Placa</span><span>Serial / Referencia</span><span>Estado</span></div>
                <div id="rows-retirado">
                    <div class="comp-row">
                        <input type="text" placeholder="Ej: DISCO HDD"        data-campo="tipo"      data-tipo="retirado">
                        <input type="text" placeholder="Ej: WD BLUE"          data-campo="marca"     data-tipo="retirado">
                        <input type="text" placeholder="Ej: WD10JPVX"         data-campo="modelo"    data-tipo="retirado">
                        <input type="text" placeholder="Ej: 1 TB"             data-campo="capacidad" data-tipo="retirado">
                        <input type="text" placeholder="N/A"                  data-campo="placa"     data-tipo="retirado">
                        <input type="text" placeholder="Ej: WXK1A38ER57U"     data-campo="serial"    data-tipo="retirado">
                        <input type="text" placeholder="Ej: Lento"            data-campo="estado"    data-tipo="retirado">
                    </div>
                </div>
            </div>

            <div>
                <div class="cp-titulo"><i class="bi bi-arrow-down-circle me-1"></i> Unidad instalada</div>
                <div class="comp-hdr"><span>Tipo</span><span>Marca</span><span>Modelo</span><span>Capacidad</span><span>No. Placa</span><span>Serial / Referencia</span><span>Estado</span></div>
                <div id="rows-instalado">
                    <div class="comp-row">
                        <input type="text" placeholder="Ej: DISCO SSD"            data-campo="tipo"      data-tipo="instalado">
                        <input type="text" placeholder="Ej: SK HYNIX"             data-campo="marca"     data-tipo="instalado">
                        <input type="text" placeholder="Ej: PC711"                data-campo="modelo"    data-tipo="instalado">
                        <input type="text" placeholder="Ej: 512 GB"               data-campo="capacidad" data-tipo="instalado">
                        <input type="text" placeholder="N/A"                      data-campo="placa"     data-tipo="instalado">
                        <input type="text" placeholder="Ej: FDA5N677610605K2V"    data-campo="serial"    data-tipo="instalado">
                        <input type="text" placeholder="Instalado Nuevo"          data-campo="estado"    data-tipo="instalado">
                    </div>
                </div>
            </div>
        </div>

        <div class="nav-btns">
            <div></div>
            <button class="btn-primary-masti" id="btn-generar" onclick="generarDocumento()" disabled>
                <i class="bi bi-file-earmark-word"></i> <span id="btn-generar-txt">Selecciona una plantilla</span>
            </button>
        </div>
    </div>

    <!-- PASO 2: Progreso + Resultados + ONLYOFFICE -->
    <div class="paso-panel" id="paso-2">

        <!-- Barra de progreso (visible durante la generación) -->
        <div class="ia-card" id="seccion-progreso" style="display:none">
            <div class="ia-card-title"><i class="bi bi-hourglass-split"></i> Generando documentos...</div>
            <div style="background:#F0FDF4;border-radius:.5rem;height:10px;overflow:hidden;margin-bottom:.75rem">
                <div id="barra-progreso" style="height:100%;background:#16A34A;width:0%;transition:width .4s ease;border-radius:.5rem"></div>
            </div>
            <div id="texto-progreso" style="font-size:.78rem;color:#15803D;font-weight:600"></div>
        </div>

        <!-- Lista de resultados (visible después de generar) -->
        <div class="ia-card" id="seccion-resultados" style="display:none">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div class="ia-card-title mb-0"><i class="bi bi-check-circle text-success"></i> Documentos generados</div>
                <div class="d-flex gap-2">
                    <button class="btn-outline-masti btn-sm" onclick="irPaso(1)"><i class="bi bi-arrow-left"></i> Generar más</button>
                    <a href="index.php" class="btn-outline-masti btn-sm"><i class="bi bi-check-circle"></i> Finalizar</a>
                </div>
            </div>
            <div id="lista-resultados"></div>
        </div>

        <!-- ONLYOFFICE (visible solo para un único documento) -->
        <div id="seccion-onlyoffice" style="display:none">
            <div class="ia-card" style="padding:.75rem 1rem">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="ia-card-title mb-0"><i class="bi bi-file-earmark-word text-primary"></i> Documento generado — revisa y descarga</div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button class="btn-outline-masti btn-sm" onclick="irPaso(1)"><i class="bi bi-arrow-left"></i> Volver</button>
                        <button class="btn-outline-masti btn-sm" onclick="pantallaCompleta()"><i class="bi bi-arrows-fullscreen"></i> Pantalla completa</button>
                        <button class="btn-outline-masti btn-sm" onclick="descargarDocx()"><i class="bi bi-download"></i> Descargar DOCX</button>
                        <a id="btn-descargar-pdf-oo" href="#" download style="display:none;align-items:center;gap:.3rem;border-color:#DC2626;color:#DC2626" class="btn-outline-masti btn-sm">
                            <i class="bi bi-file-pdf"></i> Descargar PDF
                        </a>
                        <a href="index.php" class="btn-outline-masti btn-sm"><i class="bi bi-check-circle"></i> Finalizar</a>
                    </div>
                </div>
            </div>
            <div class="oo-frame-wrap">
                <div id="oo-container"></div>
            </div>
        </div>

    </div>

</div><!-- .ia-wizard -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script type="text/javascript" src="http://localhost:8888/web-apps/apps/api/documents/api.js"></script>
<script>
const DIAG_ID = <?= $diagId ?>;
const INSUMOS = <?= json_encode($insumosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
// Datos del solicitante del ticket (osTicket): precargan USUARIOFINAL/CARGO2/OFICINA2 en la firma "Recibió"
const SOLICITANTE_TICKET = <?= json_encode($solicitanteTicket, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
// Datos del agente de la sesión: precargan USUARIOELA/CARGO1/OFICINA1 en la firma "Elaboró"
const AGENTE_ELABORA = <?= json_encode($agenteElabora, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const PRELLENADO = {
    USUARIOFINAL: { fuente: SOLICITANTE_TICKET, prop: 'nombre',  nota: 'Tomado del ticket' },
    CARGO2:       { fuente: SOLICITANTE_TICKET, prop: 'cargo',   nota: 'Tomado del ticket' },
    OFICINA2:     { fuente: SOLICITANTE_TICKET, prop: 'oficina', nota: 'Tomado del ticket' },
    USUARIOELA:   { fuente: AGENTE_ELABORA,     prop: 'nombre',  nota: 'Tu usuario' },
    CARGO1:       { fuente: AGENTE_ELABORA,     prop: 'cargo',   nota: 'Tu cargo configurado' },
    OFICINA1:     { fuente: AGENTE_ELABORA,     prop: 'oficina', nota: 'Tu dependencia' },
};
// BASE_URL ya declarada en header.php
let plantillasSeleccionadas = []; // [{id, nombre, comp}]
let docEditor = null;
let docxUrl   = '';
let pdfUrl    = '';
let docId     = null;

// Por ahora se elige una sola plantilla. Poner en false para permitir varias a la vez
// (la generación múltiple sigue implementada).
const SELECCION_UNICA = true;
document.getElementById('hint-seleccion').innerHTML = SELECCION_UNICA
    ? 'Selecciona <strong>una plantilla</strong> para generar el documento.'
    : 'Puedes seleccionar <strong>varias plantillas</strong> para generar todos los documentos en un solo clic.';

// ── Selección de plantillas ──────────────────────────────
function seleccionarPlantilla(id, el) {
    const idx = plantillasSeleccionadas.findIndex(p => p.id === id);
    if (SELECCION_UNICA) {
        if (idx >= 0) return; // ya es la plantilla elegida: se mantiene hasta elegir otra
        plantillasSeleccionadas = [];
        document.querySelectorAll('.tpl-card.seleccionada').forEach(c => c.classList.remove('seleccionada'));
    }
    if (idx >= 0) {
        // Deseleccionar
        plantillasSeleccionadas.splice(idx, 1);
        el.classList.remove('seleccionada');
    } else {
        // Seleccionar
        plantillasSeleccionadas.push({
            id,
            nombre: el.querySelector('.tpl-nombre').textContent.trim(),
            comp: el.dataset.comp === '1',
        });
        el.classList.add('seleccionada');
    }
    actualizarContador();

    // Mostrar componentes si alguna plantilla seleccionada los requiere
    const hayComp = plantillasSeleccionadas.some(p => p.comp);
    document.getElementById('card-componentes').style.display = hayComp ? 'block' : 'none';

    // ── Campos detectados (marcadores automáticos) ────────
    const cardCampos  = document.getElementById('card-campos');
    const listaCampos = document.getElementById('lista-campos-detectados');
    const avisoSinEsc = document.getElementById('aviso-sin-escanear');
    const rawFields   = el.dataset.fields;
    let campos = [];
    try { campos = JSON.parse(rawFields || '[]'); } catch(e) { campos = []; }

    if (campos.length > 0) {
        cardCampos.style.display  = 'block';
        avisoSinEsc.style.display = 'none';
        listaCampos.style.display = 'flex';
        listaCampos.innerHTML = campos.map(c =>
            `<span style="display:inline-flex;align-items:center;font-size:.65rem;font-weight:700;
                padding:.15rem .45rem;border-radius:999px;background:#EDE9FE;color:#5B21B6;
                border:1px solid #DDD6FE;font-family:monospace;margin:.1rem">{{${c}}}</span>`
        ).join('');
    } else {
        cardCampos.style.display  = plantillasSeleccionadas.length > 0 ? 'block' : 'none';
        listaCampos.style.display = 'none';
        avisoSinEsc.style.display = plantillasSeleccionadas.length > 0 ? 'block' : 'none';
    }

    // ── Calendario: solo si la plantilla usa campos de fecha ──
    const camposFecha = ['DIA','MES','AÑO','FECHA_LARGA','FECHA_CORTA','FECHA_HOY'];
    const usaFecha = campos.some(c => camposFecha.includes(c));
    document.getElementById('card-fecha').style.display = usaFecha ? 'block' : 'none';
    if (usaFecha && !document.getElementById('fecha-doc').value) fechaHoy();

    // ── Campos manuales agrupados por sección de firma ───────
    const cardManuales = document.getElementById('card-campos-manuales');
    const inputsWrap   = document.getElementById('inputs-campos-manuales');
    let manuales = [];
    try { manuales = JSON.parse(el.dataset.manual || '[]'); } catch(e) { manuales = []; }

    if (manuales.length > 0) {
        cardManuales.style.display = 'block';

        // ── Definición de grupos ──────────────────────────────
        // Grupos de disco (sección técnica)
        const GRUPOS_DISCO = [
            { titulo:'Disco Original',  icon:'bi-hdd',         color:'#1D4ED8', bg:'#EFF6FF', brd:'#BFDBFE',
              rol:'Disco original', n:1,
              campos:[
                {k:'TIPODIS1',     l:'Tipo'},
                {k:'MARCADIS1',    l:'Marca'},
                {k:'MODELODIS1',   l:'Modelo'},
                {k:'CAPACIDADIS1', l:'Capacidad'},
                {k:'SERIALDIS1',   l:'Serial'},
                {k:'ESTADODIS1',   l:'Estado'},
              ]},
            { titulo:'Disco Instalado', icon:'bi-hdd-fill',    color:'#0F766E', bg:'#F0FDFA', brd:'#99F6E4',
              rol:'Disco instalado', n:2,
              campos:[
                {k:'TIPODIS2',     l:'Tipo'},
                {k:'MARCADIS2',    l:'Marca'},
                {k:'MODELODIS2',   l:'Modelo'},
                {k:'CAPACIDADIS2', l:'Capacidad'},
                {k:'SERIALDIS2',   l:'Serial'},
                {k:'ESTADODIS2',   l:'Estado'},
              ]},
        ];

        // Grupos de firma: Elaboró → Revisó → Aprobó → Recibió
        const GRUPOS_FIRMA = [
            { titulo:'Elaboró',  icon:'bi-pencil',       color:'#15803D', bg:'#F0FDF4', brd:'#86EFAC',
              campos:[{k:'USUARIOELA',l:'Nombre'},{k:'CARGO1',l:'Cargo'},{k:'OFICINA1',l:'Dependencia'}] },
            { titulo:'Revisó',   icon:'bi-eye',          color:'#15803D', bg:'#F0FDF4', brd:'#86EFAC',
              campos:[{k:'USUARIORE',l:'Nombre'},{k:'CARGO4',l:'Cargo'},{k:'OFICINA1',l:'Dependencia'}] },
            { titulo:'Aprobó',   icon:'bi-patch-check',  color:'#15803D', bg:'#F0FDF4', brd:'#86EFAC',
              campos:[{k:'USUARIOJEFE',l:'Nombre'},{k:'CARGO3',l:'Cargo'},{k:'OFICINA1',l:'Dependencia'}] },
            { titulo:'Recibió',  icon:'bi-person-check', color:'#15803D', bg:'#F0FDF4', brd:'#86EFAC',
              campos:[{k:'USUARIOFINAL',l:'Nombre'},{k:'CARGO2',l:'Cargo'},{k:'OFICINA2',l:'Dependencia'}] },
        ];

        const set = new Set(manuales);

        const escAttr = s => String(s).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));

        const inputEl = (k, l, placeholder, syncClass) => {
            // Campos autocompletables: USUARIOFINAL/CARGO2/OFICINA2 desde el ticket (osTicket),
            // USUARIOELA/CARGO1/OFICINA1 desde el agente que tiene la sesión iniciada en el inventario.
            const pre = PRELLENADO[k];
            const valorPre = (pre && pre.fuente) ? (pre.fuente[pre.prop] || '') : '';
            const nota = valorPre ? `<div style="font-size:.63rem;color:#15803D;margin-top:.15rem">
                    <i class="bi bi-magic"></i> ${pre.nota}</div>` : '';
            return `<div style="margin-bottom:.65rem">
                <label style="font-size:.67rem;font-weight:700;color:#374151;display:block;margin-bottom:.2rem;
                       text-transform:uppercase;letter-spacing:.04em">${l}</label>
                <input type="text" class="campo-manual-input${syncClass ? ' ' + syncClass : ''}" data-campo="${k}"
                    placeholder="${placeholder}" value="${escAttr(valorPre)}"
                    style="width:100%;font-size:.82rem;padding:.4rem .6rem;border:1px solid #d1d5db;
                           border-radius:.4rem;outline:none;background:#fff;box-sizing:border-box;
                           transition:border-color .15s"
                    onfocus="this.style.borderColor='#16A34A'" onblur="this.style.borderColor='#d1d5db'">
                ${nota}
            </div>`;
        };

        const escH = s => String(s).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));

        // Desplegable con los discos registrados en el módulo Insumos
        const selectorInsumo = (g) => {
            const estiloLbl = 'font-size:.67rem;font-weight:700;color:#374151;display:block;margin-bottom:.2rem;text-transform:uppercase;letter-spacing:.04em';
            if (INSUMOS.length === 0) {
                return `<div style="margin-bottom:.7rem;font-size:.72rem;color:#6B7280;background:#fff;border:1px dashed ${g.brd};border-radius:.4rem;padding:.4rem .6rem">
                    <i class="bi bi-info-circle"></i> No hay discos registrados en
                    <a href="${BASE_URL}modulos/insumos/index.php" target="_blank" style="color:${g.color};font-weight:600">Insumos</a>.
                </div>`;
            }
            // Disponibles primero. Un disco ya usado en otro diagnóstico (o con otro rol) queda bloqueado.
            const estadoDisco = d => {
                if (!d.uso) return { bloqueado: false, nota: '' };
                if (d.uso.diag === DIAG_ID && d.uso.rol === g.rol) return { bloqueado: false, nota: ' · ya registrado en este diagnóstico' };
                return { bloqueado: true, nota: ` · YA USADO (${d.uso.ticket}${d.uso.placa ? ' · placa ' + d.uso.placa : ''})` };
            };
            const ordenados = [...INSUMOS].sort((a, b) => estadoDisco(a).bloqueado - estadoDisco(b).bloqueado);
            const opciones = ordenados.map(d => {
                const e = estadoDisco(d);
                return `<option value="${d.id}"${e.bloqueado ? ' disabled data-bloqueado="1"' : ''}>${escH(d.tipo)} · ${escH(d.marca)} ${escH(d.modelo)} · ${escH(d.capacidad)} · ${escH(d.serial)}${escH(e.nota)}</option>`;
            }).join('');
            const disponibles = INSUMOS.filter(d => !estadoDisco(d).bloqueado).length;
            return `<div style="margin-bottom:.7rem;padding:.55rem .6rem;background:#fff;border:1.5px solid ${g.brd};border-radius:.45rem">
                <label style="${estiloLbl};color:${g.color}"><i class="bi bi-box-seam"></i> Elegir disco de Insumos</label>
                <select class="insumo-select" data-rol="${g.rol}" data-n="${g.n}" onchange="elegirInsumo(this)"
                    style="width:100%;font-size:.78rem;padding:.38rem .5rem;border:1px solid #d1d5db;border-radius:.4rem;background:#fff;box-sizing:border-box">
                    <option value="">— Sin elegir (escribir a mano) —</option>${opciones}
                </select>
                <div style="font-size:.66rem;color:#6B7280;margin-top:.25rem">Rellena tipo, marca, modelo, capacidad, serial y estado.
                    Un disco solo puede usarse una vez · ${disponibles} de ${INSUMOS.length} disponibles.</div>
            </div>`;
        };

        const renderGrupos = (grupos, ncols, classFiltro) => {
            const activos = grupos.filter(g => g.campos.some(c => set.has(c.k)));
            if (activos.length === 0) return '';
            let h = `<div style="display:grid;grid-template-columns:repeat(${ncols},minmax(0,1fr));gap:.85rem;width:100%">`;
            activos.forEach(g => {
                h += `<div style="border:1.5px solid ${g.brd};border-radius:.6rem;background:${g.bg};
                           padding:.85rem 1rem;min-width:0">
                    <div style="font-size:.75rem;font-weight:800;color:${g.color};margin-bottom:.7rem;
                         display:flex;align-items:center;gap:.35rem;text-transform:uppercase;letter-spacing:.05em;
                         border-bottom:1px solid ${g.brd};padding-bottom:.4rem">
                        <i class="bi ${g.icon}"></i> ${g.titulo}
                    </div>`;
                if (g.rol) h += selectorInsumo(g);
                g.campos.forEach(c => {
                    if (!set.has(c.k)) return;
                    const sync = (classFiltro && c.k === 'OFICINA1') ? 'sync-oficina1' : '';
                    h += inputEl(c.k, c.l, `{{${c.k}}}`, sync);
                });
                h += `</div>`;
            });
            h += `</div>`;
            return h;
        };

        // Calcular campos ya cubiertos por los grupos
        const todosGrupos = [...GRUPOS_DISCO, ...GRUPOS_FIRMA];
        const camposEnGrupo = new Set(todosGrupos.flatMap(g => g.campos.map(c => c.k)));
        const huerfanos = manuales.filter(c => !camposEnGrupo.has(c));

        let html = '';
        inputsWrap.style.display = 'block';

        // Sección discos (2 columnas, azul/teal)
        const htmlDiscos = renderGrupos(GRUPOS_DISCO, 2, false);
        if (htmlDiscos) {
            html += `<div style="margin-bottom:.85rem">
                <div style="font-size:.68rem;font-weight:700;color:#6B7280;text-transform:uppercase;
                     letter-spacing:.06em;margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem">
                    <i class="bi bi-hdd-stack"></i> Unidades de almacenamiento
                </div>${htmlDiscos}</div>`;
        }

        // Sección firmas (4 columnas, verde)
        const htmlFirmas = renderGrupos(GRUPOS_FIRMA, 4, true);
        if (htmlFirmas) {
            const sep = htmlDiscos
                ? `<div style="margin:1.1rem 0;border-top:2px dashed #E5E7EB;position:relative">
                       <span style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);
                             background:#F9FAFB;padding:0 .75rem;font-size:.65rem;font-weight:700;
                             color:#9CA3AF;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap">
                           ✦ Firmas del documento ✦
                       </span>
                   </div>`
                : `<div style="font-size:.68rem;font-weight:700;color:#6B7280;text-transform:uppercase;
                        letter-spacing:.06em;margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem">
                       <i class="bi bi-pen"></i> Firmas del documento
                   </div>`;
            html += sep + htmlFirmas;
        }

        // Campos sin clasificar
        if (huerfanos.length > 0) {
            html += `<div style="margin-top:.65rem;display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:.6rem">`;
            huerfanos.forEach(c => { html += inputEl(c, c, `{{${c}}}`); });
            html += `</div>`;
        }

        inputsWrap.innerHTML = html;

        // Sincronizar OFICINA1 entre las tarjetas de firma
        const oficina1Inputs = inputsWrap.querySelectorAll('.sync-oficina1');
        oficina1Inputs.forEach(inp => {
            inp.addEventListener('input', function() {
                oficina1Inputs.forEach(other => { if (other !== this) other.value = this.value; });
            });
        });
    } else {
        cardManuales.style.display = 'none';
    }

    // ── Slots de evidencia fotográfica ─────────────────────
    const cardEv  = document.getElementById('card-evidencias');
    const slotsWrap = document.getElementById('slots-evidencias');
    const numFotos  = parseInt(el.dataset.photos || '0', 10);

    if (numFotos > 0) {
        cardEv.style.display = 'block';
        document.getElementById('txt-num-fotos').textContent = numFotos;
        slotsWrap.innerHTML = Array.from({length: numFotos}, (_, i) =>
            `<div style="position:relative">
                <label id="slot-ev-${i}" style="cursor:pointer;border:2px dashed #BBF7D0;border-radius:.5rem;
                    background:#F0FDF4;display:flex;flex-direction:column;align-items:center;
                    justify-content:center;gap:.35rem;padding:.75rem;min-height:90px;height:100%;
                    box-sizing:border-box;transition:all .2s;margin:0"
                    onmouseover="this.style.borderColor='#16A34A'" onmouseout="this.style.borderColor='#BBF7D0'">
                    <img id="prev-ev-${i}" src="" alt=""
                         style="display:none;width:100%;max-height:75px;object-fit:cover;border-radius:.3rem">
                    <i id="icon-ev-${i}" class="bi bi-image text-success" style="font-size:1.4rem"></i>
                    <span style="font-size:.65rem;color:#6b7280;text-align:center">Foto ${i+1}</span>
                    <input type="file" name="evidencias[]" accept="image/*" style="display:none"
                           onchange="prevFoto(this,${i})">
                </label>
                <button type="button" id="quitar-ev-${i}" onclick="quitarFoto(${i})" title="Quitar foto"
                    style="display:none;position:absolute;top:6px;right:6px;width:24px;height:24px;padding:0;
                           border:none;border-radius:50%;background:#DC2626;color:#fff;font-size:.8rem;
                           line-height:1;align-items:center;justify-content:center;cursor:pointer;
                           box-shadow:0 1px 4px rgba(0,0,0,.3)">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>`
        ).join('');
    } else {
        cardEv.style.display = 'none';
    }
}

function prevFoto(input, idx) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img  = document.getElementById('prev-ev-' + idx);
        const icon = document.getElementById('icon-ev-' + idx);
        img.src = e.target.result;
        img.style.display = 'block';
        icon.style.display = 'none';
        document.getElementById('quitar-ev-' + idx).style.display = 'flex';
    };
    reader.readAsDataURL(input.files[0]);
}

// Rellena los campos de la tarjeta de disco con el disco elegido de Insumos
function elegirInsumo(sel) {
    const n = sel.dataset.n;
    const disco = INSUMOS.find(d => String(d.id) === sel.value) || null;
    const valores = disco
        ? { TIPODIS: disco.tipo, MARCADIS: disco.marca, MODELODIS: disco.modelo, CAPACIDADIS: disco.capacidad, SERIALDIS: disco.serial, ESTADODIS: disco.estado }
        : { TIPODIS: '', MARCADIS: '', MODELODIS: '', CAPACIDADIS: '', SERIALDIS: '', ESTADODIS: '' };

    // Al quitar la selección solo se limpian los campos que había rellenado el desplegable
    if (disco || sel.dataset.prev) {
        Object.entries(valores).forEach(([campo, valor]) => {
            const inp = document.querySelector(`#inputs-campos-manuales .campo-manual-input[data-campo="${campo}${n}"]`);
            if (inp) inp.value = valor;
        });
    }
    sel.dataset.prev = sel.value;

    // Un mismo disco no puede estar en las dos tarjetas a la vez
    const selects = [...document.querySelectorAll('#inputs-campos-manuales .insumo-select')];
    selects.forEach(s => {
        [...s.options].forEach(o => {
            // Bloqueado = ya usado en otro diagnóstico (no se reactiva) o elegido en la otra tarjeta
            o.disabled = o.dataset.bloqueado === '1' || (o.value !== '' && selects.some(x => x !== s && x.value === o.value));
        });
    });
}

function fechaHoy() {
    const h = new Date();
    const p = n => String(n).padStart(2, '0');
    document.getElementById('fecha-doc').value = `${h.getFullYear()}-${p(h.getMonth() + 1)}-${p(h.getDate())}`;
    actualizarVistaFecha();
}

function actualizarVistaFecha() {
    const v = document.getElementById('fecha-doc').value;
    const out = document.getElementById('fecha-doc-vista');
    if (!v) { out.textContent = ''; return; }
    const [y, m, d] = v.split('-').map(Number);
    const meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    out.textContent = `${d} de ${meses[m - 1]} de ${y}`;
}

function quitarFoto(idx) {
    const slot = document.getElementById('slot-ev-' + idx);
    const input = slot.querySelector('input[type="file"]');
    input.value = '';
    const img = document.getElementById('prev-ev-' + idx);
    img.removeAttribute('src');
    img.style.display = 'none';
    document.getElementById('icon-ev-' + idx).style.display = '';
    document.getElementById('quitar-ev-' + idx).style.display = 'none';
}

function actualizarContador() {
    const n   = plantillasSeleccionadas.length;
    const cnt = document.getElementById('contador-plantillas');
    const btn = document.getElementById('btn-generar');
    const txt = document.getElementById('btn-generar-txt');

    cnt.textContent = n === 0 ? 'Ninguna seleccionada'
        : n === 1 ? '1 plantilla seleccionada'
        : `${n} plantillas seleccionadas`;

    txt.textContent = n === 0 ? 'Selecciona una plantilla'
        : n === 1 ? 'Generar 1 documento'
        : `Generar ${n} documentos`;

    btn.disabled = n === 0;
}

// ── Navegación de pasos ───────────────────────────────────
function irPaso(n) {
    document.querySelectorAll('.paso-panel').forEach(p => p.classList.remove('visible'));
    document.getElementById('paso-' + n).classList.add('visible');
    document.querySelectorAll('.ia-step').forEach((el, i) => {
        el.classList.remove('activo', 'completado');
        if (i + 1 < n) el.classList.add('completado');
        else if (i + 1 === n) el.classList.add('activo');
    });
    window.scrollTo({top: 0, behavior: 'smooth'});
}

function pantallaCompleta() {
    const w = document.querySelector('.oo-frame-wrap');
    if (document.fullscreenElement) document.exitFullscreen();
    else if (w.requestFullscreen) w.requestFullscreen();
}

// ── Generación múltiple de DOCX ───────────────────────────
async function generarDocumento() {
    if (plantillasSeleccionadas.length === 0) {
        mostrarToast('Selecciona al menos una plantilla', 'error');
        return;
    }

    const btn  = document.getElementById('btn-generar');
    const txt  = document.getElementById('btn-generar-txt');
    btn.disabled = true;

    const compRet  = JSON.stringify(leerComponentes('retirado'));
    const compInst = JSON.stringify(leerComponentes('instalado'));
    const total    = plantillasSeleccionadas.length;

    // Pasar a paso 2 mostrando progreso
    irPaso(2);
    document.getElementById('seccion-progreso').style.display  = 'block';
    document.getElementById('seccion-resultados').style.display = 'none';
    document.getElementById('seccion-onlyoffice').style.display = 'none';
    document.getElementById('barra-progreso').style.width = '0%';

    const resultados = [];

    for (let i = 0; i < total; i++) {
        const tpl = plantillasSeleccionadas[i];
        const pct = Math.round((i / total) * 100);
        document.getElementById('barra-progreso').style.width = pct + '%';
        document.getElementById('texto-progreso').textContent =
            `(${i + 1}/${total}) Generando: ${tpl.nombre}...`;

        try {
            const fd = new FormData();
            fd.append('diagnostico_id', DIAG_ID);
            fd.append('template_id', tpl.id);
            fd.append('componentes_retirados',  compRet);
            fd.append('componentes_instalados', compInst);

            // Recoger campos manuales
            const camposObj = {};
            document.querySelectorAll('#inputs-campos-manuales .campo-manual-input').forEach(inp => {
                if (inp.dataset.campo) camposObj[inp.dataset.campo] = inp.value;
            });
            fd.append('custom_fields', JSON.stringify(camposObj));
            fd.append('fecha_doc', document.getElementById('fecha-doc').value);

            // Discos elegidos de Insumos (se registran como usados en este documento)
            const discosUsados = [...document.querySelectorAll('#inputs-campos-manuales .insumo-select')]
                .filter(s => s.value)
                .map(s => ({ rol: s.dataset.rol, insumo_id: parseInt(s.value, 10) }));
            fd.append('insumos_usados', JSON.stringify(discosUsados));

            // Recoger fotos de evidencia
            document.querySelectorAll('#slots-evidencias input[type="file"]').forEach(fin => {
                if (fin.files[0]) fd.append('evidencias[]', fin.files[0]);
            });

            const r    = await fetch(BASE_URL + 'api/generar_docx.php', { method: 'POST', body: fd });
            const data = await r.json();
            resultados.push({ tpl, data, ok: !!data.ok });
        } catch (e) {
            resultados.push({ tpl, data: { error: 'Error de conexión' }, ok: false });
        }
    }

    document.getElementById('barra-progreso').style.width = '100%';
    document.getElementById('texto-progreso').textContent = '¡Listo!';

    await new Promise(r => setTimeout(r, 400));
    document.getElementById('seccion-progreso').style.display = 'none';

    if (total === 1 && resultados[0].ok) {
        // Un solo documento → abrir en ONLYOFFICE directamente
        const d = resultados[0].data;
        docId   = d.doc_id;
        docxUrl = BASE_URL + d.path;
        pdfUrl  = d.pdf_ok ? BASE_URL + d.pdf_path : '';
        const btnPdfOO = document.getElementById('btn-descargar-pdf-oo');
        if (btnPdfOO) {
            btnPdfOO.style.display = pdfUrl ? 'inline-flex' : 'none';
            btnPdfOO.href = pdfUrl || '#';
        }
        document.getElementById('seccion-onlyoffice').style.display = 'block';
        iniciarOnlyOffice(d.doc_url, d.callback_url, d.doc_key, d.archivo);
    } else {
        // Múltiples → mostrar lista de resultados
        mostrarResultados(resultados);
        document.getElementById('seccion-resultados').style.display = 'block';
    }

    btn.disabled = false;
    txt.textContent = total === 1 ? 'Generar 1 documento' : `Generar ${total} documentos`;
}

function mostrarResultados(resultados) {
    const lista = document.getElementById('lista-resultados');
    const ok    = resultados.filter(r => r.ok).length;
    const fail  = resultados.length - ok;

    let html = `<div style="font-size:.78rem;color:#6b7280;margin-bottom:.75rem">
        <strong>${ok}</strong> generado${ok !== 1 ? 's' : ''} correctamente
        ${fail > 0 ? `· <span style="color:#dc2626">${fail} con error</span>` : ''}
    </div><div style="display:flex;flex-direction:column;gap:.5rem">`;

    resultados.forEach(r => {
        if (r.ok) {
            const d = r.data;
            const url    = BASE_URL + d.path;
            const pdfBtn = d.pdf_ok
                ? `<a href="${BASE_URL + d.pdf_path}" download class="btn-outline-masti btn-sm"
                      style="border-color:#DC2626;color:#DC2626">
                       <i class="bi bi-file-pdf"></i> PDF
                   </a>`
                : '';
            html += `<div style="display:flex;align-items:center;gap:.75rem;padding:.6rem .75rem;
                background:#F0FDF4;border:1px solid #BBF7D0;border-radius:.5rem;flex-wrap:wrap">
                <i class="bi bi-file-earmark-word text-success fs-5"></i>
                <div style="flex:1;min-width:0">
                    <div style="font-size:.8rem;font-weight:700;color:#0D3D2F;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        ${r.tpl.nombre}
                    </div>
                    <div style="font-size:.68rem;color:#6b7280">${d.archivo}</div>
                </div>
                <div style="display:flex;gap:.4rem;flex-shrink:0;flex-wrap:wrap">
                    <a href="${url}" download class="btn-outline-masti btn-sm">
                        <i class="bi bi-download"></i> DOCX
                    </a>
                    ${pdfBtn}
                    <button class="btn-primary-masti btn-sm" onclick="abrirEnOO('${d.doc_url}','${d.callback_url}','${d.doc_key}','${d.archivo}','${url}')">
                        <i class="bi bi-pencil-square"></i> Abrir en editor
                    </button>
                </div>
            </div>`;
        } else {
            html += `<div style="display:flex;align-items:center;gap:.75rem;padding:.6rem .75rem;
                background:#FEF2F2;border:1px solid #FECACA;border-radius:.5rem">
                <i class="bi bi-x-circle text-danger fs-5"></i>
                <div>
                    <div style="font-size:.8rem;font-weight:700;color:#7F1D1D">${r.tpl.nombre}</div>
                    <div style="font-size:.68rem;color:#dc2626">${r.data.error || 'Error desconocido'}</div>
                </div>
            </div>`;
        }
    });

    html += '</div>';
    lista.innerHTML = html;
}

function abrirEnOO(docUrl, callbackUrl, docKey, archivo, urlDescarga) {
    docxUrl = urlDescarga;
    document.getElementById('seccion-resultados').style.display  = 'none';
    document.getElementById('seccion-onlyoffice').style.display  = 'block';
    iniciarOnlyOffice(docUrl, callbackUrl, docKey, archivo);
    window.scrollTo({top: 0, behavior: 'smooth'});
}

// ── Leer componentes desde formulario ─────────────────────
function leerComponentes(tipo) {
    const rows = document.querySelectorAll(`#rows-${tipo} .comp-row`);
    const result = [];
    rows.forEach(row => {
        const obj = {};
        row.querySelectorAll('input').forEach(inp => { obj[inp.dataset.campo] = inp.value.trim(); });
        if (Object.values(obj).some(v => v)) result.push(obj);
    });
    return result;
}

// ── ONLYOFFICE ────────────────────────────────────────────
function iniciarOnlyOffice(docUrl, callbackUrl, docKey, fileName) {
    if (docEditor) { docEditor.destroyEditor(); docEditor = null; }

    docEditor = new DocsAPI.DocEditor('oo-container', {
        document: {
            fileType : 'docx',
            key      : docKey,
            title    : fileName,
            url      : docUrl,
            permissions: { edit: true, download: true, print: true }
        },
        documentType: 'word',
        editorConfig: {
            callbackUrl : callbackUrl,
            lang        : 'es',
            mode        : 'edit',
            user        : { id: 'masti-user', name: 'Gestión Informática' },
            customization: {
                autosave  : true,
                forcesave : false,
                logo      : { visible: false },
                compactHeader: true,
            }
        },
        height: '100%',
        width : '100%',
        events: {
            onReady: function() { console.log('ONLYOFFICE listo'); }
        }
    });
}

// ── Descargar DOCX ────────────────────────────────────────
function descargarDocx() {
    if (!docxUrl) { mostrarToast('Genera el documento primero', 'error'); return; }
    const a = document.createElement('a');
    a.href = docxUrl;
    a.download = '';
    a.click();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
