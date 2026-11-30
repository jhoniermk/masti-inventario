<?php
/**
 * Genera el "Manual de Usuario" (MASTI Inventario + osTicket) a partir de
 * la plantilla institucional oficial (assets/plantillas/plantilla_usuario.docx).
 *
 * Igual que en generar_manual_instalacion.php: no se toca el encabezado, el
 * pie de página ni el título de la plantilla — solo se agrega contenido al
 * final del cuerpo del documento (antes de <w:sectPr>), y luego se convierte
 * a PDF con LibreOffice.
 *
 * Uso (CLI):  php scripts/generar_manual_usuario.php
 */

$root    = dirname(__DIR__);
$tplPath = $root . '/assets/plantillas/plantilla_usuario.docx';
$imgDir  = $root . '/assets/manual_usuario/img/';
$outDir  = $root . '/storage/docs/generados/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);

$docName = 'manual_usuario_masti_osticket.docx';
$pdfName = 'manual_usuario_masti_osticket.pdf';
$docPath = $outDir . $docName;
$pdfPath = $outDir . $pdfName;

// ═══════════════════════════════════════════════════════════
//  Helpers OOXML — texto en negro, negrilla para lo importante
// ═══════════════════════════════════════════════════════════
function xesc(string $s): string {
    return htmlspecialchars($s, ENT_XML1, 'UTF-8');
}

function rPr(array $o = []): string {
    $font = $o['font'] ?? 'Calibri';
    $size = $o['size'] ?? 22; // medios puntos (22 = 11pt)
    $color = $o['color'] ?? '000000';
    $xml  = '<w:rPr><w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '" w:cs="' . $font . '"/>';
    if (!empty($o['bold']))   $xml .= '<w:b/>';
    if (!empty($o['italic'])) $xml .= '<w:i/>';
    $xml .= '<w:color w:val="' . $color . '"/>';
    $xml .= '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>';
    return $xml;
}

function runXml(string $text, array $o = []): string {
    return '<w:r>' . rPr($o) . '<w:t xml:space="preserve">' . xesc($text) . '</w:t></w:r>';
}

function pPrXml(array $o = []): string {
    $xml = '<w:pPr>';
    if (!empty($o['pageBreak'])) $xml .= '<w:pageBreakBefore/>';
    $before = $o['before'] ?? null;
    $after  = $o['after']  ?? 120;
    $xml .= '<w:spacing' . ($before !== null ? ' w:before="' . $before . '"' : '') . ' w:after="' . $after . '" w:line="276" w:lineRule="auto"/>';
    if (!empty($o['keepNext'])) $xml .= '<w:keepNext/>';
    if (!empty($o['indent']))   $xml .= '<w:ind w:left="' . $o['indent'] . '"/>';
    if (!empty($o['align']))    $xml .= '<w:jc w:val="' . $o['align'] . '"/>';
    if (!empty($o['pBdr']) && is_array($o['pBdr'])) {
        $xml .= '<w:pBdr>';
        foreach ($o['pBdr'] as $side => $color) {
            $xml .= '<w:' . $side . ' w:val="single" w:sz="12" w:space="6" w:color="' . $color . '"/>';
        }
        $xml .= '</w:pBdr>';
    }
    if (!empty($o['shd'])) $xml .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['shd'] . '"/>';
    $xml .= '</w:pPr>';
    return $xml;
}

function p(string $text, array $o = []): string {
    return '<w:p>' . pPrXml($o) . runXml($text, $o) . '</w:p>';
}

function pMixed(array $segments, array $o = []): string {
    $runs = '';
    foreach ($segments as $seg) $runs .= runXml($seg[0], $seg[1] ?? []);
    return '<w:p>' . pPrXml($o) . $runs . '</w:p>';
}

function emptyP(int $after = 120): string {
    return '<w:p><w:pPr><w:spacing w:after="' . $after . '"/></w:pPr></w:p>';
}

// ── Títulos y texto (todo en negro; la negrilla marca lo importante) ──
function h1(string $num, string $title): string {
    return p($num . '. ' . mb_strtoupper($title, 'UTF-8'), [
        'font' => 'Century Gothic', 'bold' => true, 'size' => 32,
        'before' => 0, 'after' => 240, 'pageBreak' => true, 'keepNext' => true,
        'pBdr' => ['bottom' => '16A34A'],
    ]);
}

function h2(string $title): string {
    return p($title, [
        'font' => 'Century Gothic', 'bold' => true, 'size' => 24,
        'before' => 200, 'after' => 120, 'keepNext' => true,
    ]);
}

function h3(string $title): string {
    return p($title, [
        'bold' => true, 'size' => 22, 'before' => 140, 'after' => 80, 'keepNext' => true,
    ]);
}

function body(string $text): string {
    return p($text, ['size' => 22, 'align' => 'both', 'after' => 140]);
}

// Párrafo con partes en negrilla: $parts = [["texto", true/false], ...]
function bodyB(array $parts, array $extra = []): string {
    $segs = [];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, array_merge(['align' => 'both', 'after' => 140], $extra));
}

function bullet(string $text, bool $bold = false): string {
    return pMixed([
        ['•  ', ['size' => 22, 'bold' => true]],
        [$text, ['size' => 22, 'bold' => $bold]],
    ], ['indent' => 360, 'after' => 80, 'align' => 'both']);
}

function bulletB(array $parts): string {
    $segs = [['•  ', ['size' => 22, 'bold' => true]]];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, ['indent' => 360, 'after' => 80, 'align' => 'both']);
}

function step(string $n, string $text): string {
    return pMixed([
        ["Paso {$n}: ", ['bold' => true, 'size' => 22]],
        [$text, ['size' => 22]],
    ], ['after' => 100, 'align' => 'both']);
}

function stepB(string $n, array $parts): string {
    $segs = [["Paso {$n}: ", ['bold' => true, 'size' => 22]]];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, ['after' => 100, 'align' => 'both']);
}

function codeLine(string $text): string {
    return p($text, ['font' => 'Courier New', 'size' => 20, 'shd' => 'F1F5F3', 'after' => 40, 'indent' => 200]);
}

function callout(string $label, string $text, string $bg = 'EAF7EF', string $bar = '16A34A'): string {
    return pMixed([
        ["{$label}: ", ['bold' => true, 'size' => 22]],
        [$text, ['size' => 22]],
    ], ['pBdr' => ['left' => $bar], 'shd' => $bg, 'indent' => 200, 'after' => 160, 'before' => 80, 'align' => 'both']);
}

function caption(string $text): string {
    return p($text, ['italic' => true, 'size' => 18, 'after' => 220, 'align' => 'center']);
}

function imageXml(string $relId, int $wEmu, int $hEmu, int $picId, string $name): string {
    $drawing = '<w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
        . '<wp:extent cx="' . $wEmu . '" cy="' . $hEmu . '"/>'
        . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
        . '<wp:docPr id="' . $picId . '" name="' . xesc($name) . '"/>'
        . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
        . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
        . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:nvPicPr><pic:cNvPr id="' . $picId . '" name="' . xesc($name) . '"/><pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . $relId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $wEmu . '" cy="' . $hEmu . '"/></a:xfrm>'
        . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
        . '<a:ln w="9525"><a:solidFill><a:srgbClr val="D9E2E8"/></a:solidFill></a:ln>'
        . '</pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing>';
    return '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr><w:r>' . $drawing . '</w:r></w:p>';
}

// ═══════════════════════════════════════════════════════════
//  Imágenes a insertar
// ═══════════════════════════════════════════════════════════
$imagenes = [
    'equipos_nuevo_paso1'     => ['01_equipos_nuevo_paso1.jpg', 5029200, 4419410],
    'equipos_nuevo_lleno'     => ['02_equipos_nuevo_lleno.jpg', 5029200, 4350258],
    'equipos_nuevo_lleno2'    => ['03_equipos_nuevo_lleno2.jpg', 5029200, 4350258],
    'equipos_nuevo_resumen'   => ['04_equipos_nuevo_resumen.jpg', 5029200, 4350258],
    'entradas_nuevo_vacio'    => ['05_entradas_nuevo_vacio.jpg', 5029200, 4419410],
    'entradas_nuevo_lleno'    => ['06_entradas_nuevo_lleno.jpg', 5029200, 4350258],
    'entradas_solicitudes'    => ['07_entradas_solicitudes_tickets.jpg', 5029200, 4350258],
    'diagnostico_detalle'     => ['08_diagnostico_detalle.jpg', 5029200, 4419410],
    'diagnostico_editar'      => ['09_diagnostico_editar.jpg', 5029200, 3771900],
    'salidas_nuevo_vacio'     => ['10_salidas_nuevo_vacio.jpg', 5029200, 3828479],
    'salidas_nuevo_lleno'     => ['11_salidas_nuevo_lleno.jpg', 5029200, 3828479],
    'prestamos_nuevo_vacio'   => ['12_prestamos_nuevo_vacio.jpg', 5029200, 3828479],
    'prestamos_nuevo_lleno'   => ['13_prestamos_nuevo_lleno.jpg', 5029200, 3828479],
    'insumos_inicio'          => ['14_insumos_inicio.jpg', 5029200, 3828479],
    'insumos_listado'         => ['15_insumos_listado.jpg', 5029200, 3828479],
    'insumos_exportar'        => ['16_insumos_exportar.jpg', 5029200, 3771900],
    'insumos_registrar_disco' => ['17_insumos_registrar_disco.jpg', 5029200, 3771900],
    'plantillas_listado'      => ['18_plantillas_listado.jpg', 5029200, 3828479],
    'plantillas_nueva'        => ['19_plantillas_nueva.jpg', 5029200, 3828479],
    'header_masti'            => ['20_header_masti.png', 5029200, 534353],
    'masti_panel_inicio'      => ['21_masti_panel_inicio.jpg', 5029200, 3828479],
    'masti_historial'         => ['22_masti_historial.jpg', 5029200, 3828479],
    'osticket_dashboard'      => ['23_osticket_dashboard.jpg', 5029200, 3771900],
    'osticket_nuevo_ticket'   => ['24_osticket_nuevo_ticket.jpg', 5029200, 3828479],
];

$relIds = [];
$picIdCounter = 100;
$i = 0;
foreach ($imagenes as $key => $def) {
    $i++;
    $relIds[$key] = ['rid' => 'rId' . (300 + $i), 'picId' => ++$picIdCounter];
}

function img(string $key): string {
    global $imagenes, $relIds;
    [$file, $w, $h] = $imagenes[$key];
    $r = $relIds[$key];
    return imageXml($r['rid'], $w, $h, $r['picId'], $file);
}

// ═══════════════════════════════════════════════════════════
//  Contenido del manual
// ═══════════════════════════════════════════════════════════
$contenido = '';

$contenido .= body('Este documento explica, paso a paso y con capturas de pantalla reales, cómo usar en el día a día el sistema MASTI Inventario integrado con la mesa de ayuda osTicket: cómo se recibe una solicitud, cómo se registra un equipo, cómo se diagnostica, cómo se entrega de vuelta, y cómo se consultan insumos, préstamos e historial. Está dirigido al personal de la Oficina de Gestión Informática que opera el sistema todos los días.');

// ── 1. Acceso al sistema ──────────────────────────────────
$contenido .= h1('1', 'Acceso al sistema');
$contenido .= bodyB([['MASTI Inventario no tiene una pantalla de inicio de sesión propia: ', false], ['se accede siempre desde el panel de agentes de osTicket', true], ['. Todo comienza cuando un usuario de la universidad reporta un problema, y termina cuando un agente de soporte atiende ese reporte desde osTicket y abre MASTI con un clic.', false]]);

$contenido .= h2('1.1 El usuario solicita soporte');
$contenido .= body('Cualquier persona de la universidad puede reportar un problema sin necesidad de cuenta, desde el portal público de la mesa de ayuda, pestaña "Abrir un nuevo Ticket".');
$contenido .= img('osticket_nuevo_ticket');
$contenido .= caption('Formulario público "Abrir un nuevo Ticket" de osTicket, donde cualquier usuario reporta una falla.');
$contenido .= callout('Nota', 'Este formulario es de osTicket, no de MASTI; se muestra aquí porque es el punto de partida del flujo de trabajo completo: la solicitud que llega como ticket es la misma que luego se convierte en una entrada de diagnóstico en MASTI.');

$contenido .= h2('1.2 El agente inicia sesión en osTicket');
$contenido .= step('1', 'El agente de soporte entra al panel de agentes (http://localhost/osticket/scp/) con su usuario y contraseña institucional.');
$contenido .= img('osticket_dashboard');
$contenido .= caption('Panel de agentes de osTicket, con la bandeja de tickets abiertos.');

$contenido .= h2('1.3 Abrir MASTI Inventario');
$contenido .= step('2', 'En la barra superior del panel, hacer clic en el enlace "MASTI Inventario".');
$contenido .= img('header_masti');
$contenido .= caption('Enlace "MASTI Inventario" en la barra superior del panel de agentes.');
$contenido .= bodyB([['MASTI se abre ', false], ['ya autenticado con el mismo agente', true], [', sin pedir una contraseña nueva, y muestra el Panel de Inicio.', false]]);
$contenido .= img('masti_panel_inicio');
$contenido .= caption('Panel de Inicio de MASTI: resumen general y accesos rápidos a los módulos.');

// ── 2. Registrar un equipo nuevo ──────────────────────────
$contenido .= h1('2', 'Registrar un equipo nuevo (Equipos de la Oficina)');
$contenido .= body('Este módulo lleva el inventario de los computadores propios de la Oficina de Gestión Informática (no los equipos de otras dependencias que solo pasan por diagnóstico). Se usa para dar de alta un computador nuevo que ingresa al parque de la oficina.');
$contenido .= h2('2.1 Abrir el formulario');
$contenido .= step('1', 'En el menú lateral, entrar a "Equipos de la Oficina" y hacer clic en "Agregar computador".');
$contenido .= img('equipos_nuevo_paso1');
$contenido .= caption('Formulario "Agregar computador": información básica (tipo, marca, modelo, serial, placa).');
$contenido .= h2('2.2 Completar la información básica');
$contenido .= bodyB([['Paso 2: ', true], ['Seleccionar el ', false], ['tipo de equipo', true], [' (Torre, Portátil o Todo en Uno), la ', false], ['marca', true], [' y escribir el ', false], ['modelo', true], ['.', false]]);
$contenido .= bodyB([['Paso 3: ', true], ['Escribir el ', false], ['serial', true], [' tal como aparece físicamente en el equipo, y el ', false], ['número de placa', true], [' institucional en el formato 118-00000 (el sistema valida el formato en tiempo real).', false]]);
$contenido .= img('equipos_nuevo_lleno');
$contenido .= caption('Información básica completa: tipo, marca, modelo, serial y placa.');
$contenido .= h2('2.3 Especificaciones técnicas y sistema');
$contenido .= step('4', 'Completar procesador, memoria RAM y almacenamiento (obligatorios), y opcionalmente gráficos, pantalla, conectividad, sistema operativo, versión y licencia.');
$contenido .= img('equipos_nuevo_lleno2');
$contenido .= caption('Especificaciones técnicas y datos de sistema operativo del equipo.');
$contenido .= h2('2.4 Revisar el resumen y guardar');
$contenido .= bodyB([['A la derecha del formulario, el panel ', false], ['"Resumen del equipo"', true], [' muestra en tiempo real cómo quedará el registro, incluyendo el código que el sistema asignará automáticamente (por ejemplo EQ-2026-011).', false]]);
$contenido .= img('equipos_nuevo_resumen');
$contenido .= caption('Resumen en vivo del equipo antes de guardar, con el código autogenerado.');
$contenido .= step('5', 'Revisar que los datos del resumen sean correctos y hacer clic en "Guardar equipo" al final del formulario.');

// ── 3. Recibir un equipo para diagnóstico ─────────────────
$contenido .= h1('3', 'Recibir un equipo para diagnóstico (Entradas por Diagnóstico)');
$contenido .= body('Este es el módulo que se usa con más frecuencia: registra cada computador que llega a soporte técnico para revisión, ya sea porque alguien lo trae directamente o porque llegó como ticket desde osTicket.');
$contenido .= h2('3.1 Registrar una entrada manual');
$contenido .= step('1', 'En "Entradas por Diagnóstico", hacer clic en "Registrar entrada".');
$contenido .= img('entradas_nuevo_vacio');
$contenido .= caption('Formulario "Registrar entrada", con el panel de resumen en blanco a la derecha.');
$contenido .= step('2', 'Completar la dependencia de procedencia, quién entrega el equipo, su cargo y contacto; luego el tipo, marca, modelo, serial y placa del computador.');
$contenido .= img('entradas_nuevo_lleno');
$contenido .= caption('Entrada completa: el panel de la derecha ya muestra el resumen con el código de ticket asignado.');
$contenido .= callout('Importante', 'El "Estado de recepción" queda en "Pendiente" al registrar la entrada; se actualiza después, desde el módulo de Diagnósticos Técnicos.');
$contenido .= h2('3.2 Recibir una solicitud que llegó como ticket');
$contenido .= bodyB([['Cuando un usuario reporta una falla desde el portal de osTicket (sección 1.1), esa solicitud aparece en la pestaña ', false], ['"Solicitudes desde tickets"', true], [' de este mismo módulo, en espera de ser aprobada o rechazada como entrada real de diagnóstico.', false]]);
$contenido .= img('entradas_solicitudes');
$contenido .= caption('Pestaña "Solicitudes desde tickets": tickets de osTicket en espera de convertirse en una entrada de diagnóstico.');
$contenido .= bulletB([['Aprobada: ', true], ['el ticket se convierte en una entrada real, visible en la pestaña "Entradas".', false]]);
$contenido .= bulletB([['Rechazada: ', true], ['se registra un motivo (por ejemplo, "equipo de prueba, no corresponde a un ingreso real") y no se crea ninguna entrada.', false]]);

// ── 4. Diagnóstico técnico ────────────────────────────────
$contenido .= h1('4', 'Realizar el diagnóstico técnico (Diagnósticos Técnicos)');
$contenido .= body('Una vez que el equipo tiene una entrada registrada, el técnico documenta aquí la falla encontrada y el procedimiento que realizó para solucionarla.');
$contenido .= h2('4.1 Ver el detalle de un diagnóstico');
$contenido .= step('1', 'En "Diagnósticos Técnicos", hacer clic en "Ver detalles" sobre cualquier fila del listado.');
$contenido .= img('diagnostico_detalle');
$contenido .= caption('Detalle del diagnóstico: identificación del equipo, datos del ingreso y estado actual.');
$contenido .= bodyB([['Esta pantalla reúne todo lo que se sabe del caso: el equipo, de qué dependencia vino, quién lo entregó, la falla reportada (tomada del ticket si aplica), y si ya tiene una salida registrada.', false]]);
$contenido .= h2('4.2 Completar el diagnóstico');
$contenido .= step('2', 'Hacer clic en "Editar diagnóstico" y describir la falla encontrada y el procedimiento realizado; luego cambiar el "Estado" (Pendiente, En revisión, Reparado, etc.) y la fecha del diagnóstico.');
$contenido .= img('diagnostico_editar');
$contenido .= caption('Formulario de edición: descripción del diagnóstico, procedimiento, estado y fecha.');
$contenido .= step('3', 'Hacer clic en "Guardar cambios".');
$contenido .= callout('Otras acciones disponibles', 'Desde el detalle también se puede generar un diagnóstico asistido con IA, agregar imágenes de evidencia del equipo, imprimir el reporte del diagnóstico (botón "Generar reporte", que abre el diálogo de impresión del navegador) y consultar el historial de movimientos de ese equipo.');

// ── 5. Salida del equipo ──────────────────────────────────
$contenido .= h1('5', 'Entregar el equipo de vuelta (Salidas por Diagnóstico)');
$contenido .= body('Cuando el diagnóstico (y la reparación, si aplicó) está terminado, se registra la salida: a quién se le entrega el equipo y en qué estado queda.');
$contenido .= h2('5.1 Vincular la entrada');
$contenido .= step('1', 'En "Salidas por Diagnóstico", hacer clic en "Registrar salida" y seleccionar, en la lista desplegable, la entrada correspondiente (solo aparecen las entradas que todavía no tienen una salida registrada).');
$contenido .= img('salidas_nuevo_vacio');
$contenido .= caption('Formulario "Registrar Salida", antes de seleccionar una entrada.');
$contenido .= h2('5.2 Completar los datos de entrega');
$contenido .= step('2', 'Al elegir la entrada, el panel derecho muestra automáticamente los datos del equipo (ticket, tipo, marca/modelo, placa, serial, dependencia y quién lo entregó originalmente). Completar la dependencia destino, la persona que recibe y su cargo.');
$contenido .= img('salidas_nuevo_lleno');
$contenido .= caption('Salida completa, con los datos de la entrada vinculada visibles a la derecha.');
$contenido .= step('3', 'Hacer clic en "Registrar salida".');

// ── 6. Préstamos ───────────────────────────────────────────
$contenido .= h1('6', 'Prestar o recibir un equipo (Préstamos)');
$contenido .= body('Este módulo es independiente del flujo de diagnóstico: se usa cuando un computador del inventario de la oficina se presta temporalmente a otra dependencia, o cuando un préstamo anterior se devuelve.');
$contenido .= h2('6.1 Registrar un préstamo');
$contenido .= step('1', 'En "Préstamos", hacer clic en "Registrar préstamo" y elegir, en "Seleccionar computador", uno de los equipos disponibles del inventario de la oficina.');
$contenido .= img('prestamos_nuevo_vacio');
$contenido .= caption('Formulario "Registrar Préstamo", con el tipo de movimiento (Entregado/Recibido) y el estado inicial del equipo.');
$contenido .= step('2', 'Al elegir el computador, el panel derecho muestra su tipo, marca, placa, serial y estado actual. Completar la dependencia destino, quién entrega y quién recibe el equipo.');
$contenido .= img('prestamos_nuevo_lleno');
$contenido .= caption('Préstamo completo: tipo "Entregado", con los datos del computador visibles a la derecha.');
$contenido .= step('3', 'Hacer clic en "Registrar préstamo".');
$contenido .= callout('Devolución', 'Cuando el equipo regresa, se registra un nuevo movimiento en este mismo módulo con el tipo "Recibido", sobre el mismo préstamo activo, para cerrarlo.');

// ── 7. Insumos ──────────────────────────────────────────────
$contenido .= h1('7', 'Gestionar insumos (discos duros y memorias RAM)');
$contenido .= body('Este módulo lleva el inventario de discos duros (SSD, HDD, NVMe) y memorias RAM disponibles como repuesto, separado del inventario de computadores completos.');
$contenido .= h2('7.1 Vista general');
$contenido .= step('1', 'En "Insumos" se muestran cuatro pestañas: "Discos registrados", "Discos usados en diagnósticos", "Memorias RAM" y "RAMs usadas en diagnósticos", con totales por tipo (SSD, HDD, NVMe) en la parte superior.');
$contenido .= img('insumos_inicio');
$contenido .= caption('Pantalla de Insumos: totales por tipo de disco y pestañas de navegación.');
$contenido .= h2('7.2 Consultar el listado');
$contenido .= step('2', 'La pestaña activa muestra el listado completo, con buscador por marca, modelo o serial, y filtro por tipo.');
$contenido .= img('insumos_listado');
$contenido .= caption('Listado de discos registrados en el inventario de insumos.');
$contenido .= h2('7.3 Registrar un disco nuevo');
$contenido .= step('3', 'Hacer clic en "Registrar disco" y completar tipo, marca, modelo, capacidad, serial y estado.');
$contenido .= img('insumos_registrar_disco');
$contenido .= caption('Formulario "Registrar disco", completo en una sola pantalla.');
$contenido .= step('4', 'Hacer clic en "Registrar disco" para guardar.');
$contenido .= h2('7.4 Exportar el listado');
$contenido .= bodyB([['Desde el listado, el menú ', false], ['"Exportar"', true], [' genera el mismo reporte en dos formatos: ', false], ['Excel', true], [' (para análisis o filtrado adicional) y ', false], ['PDF', true], [' (con la plantilla institucional, usando LibreOffice en segundo plano).', false]]);
$contenido .= img('insumos_exportar');
$contenido .= caption('Menú de exportación del módulo de Insumos: Excel y PDF institucional.');

// ── 8. Historial de movimientos ───────────────────────────
$contenido .= h1('8', 'Consultar la trazabilidad (Historial de Movimientos)');
$contenido .= body('Todas las acciones importantes que se hacen en el sistema —registrar un equipo, una entrada, un diagnóstico, una salida, un préstamo, exportar un reporte— quedan registradas aquí, a modo de bitácora, con quién la hizo y cuándo.');
$contenido .= step('1', 'Entrar a "Historial de Movimientos" para ver el registro completo, con filtros por módulo, tipo de movimiento y fecha.');
$contenido .= img('masti_historial');
$contenido .= caption('Historial de Movimientos: trazabilidad completa de las acciones del sistema.');
$contenido .= callout('Para qué sirve', 'Este módulo es el primer lugar donde revisar "qué pasó" cuando hay una duda sobre un equipo o un registro: quién lo creó, lo modificó o generó un reporte sobre él, y en qué fecha.');

// ── 9. Plantillas documentales ────────────────────────────
$contenido .= h1('9', 'Diseñar plantillas documentales (Plantillas Documentales)');
$contenido .= body('Este módulo permite crear y mantener las plantillas DOCX (actas de baja, de formateo, de instalación de unidad de almacenamiento, etc.) que el sistema completa automáticamente con los datos de cada diagnóstico.');
$contenido .= h2('9.1 Ver las plantillas existentes');
$contenido .= step('1', 'En "Plantillas Documentales" se listan las plantillas activas, cada una con sus "marcadores de campo" (los textos entre llaves dobles, como {{EQUIPO}} o {{SERIAL}}, que el sistema reemplaza al generar el documento final).');
$contenido .= img('plantillas_listado');
$contenido .= caption('Listado de plantillas documentales activas, con sus marcadores detectados.');
$contenido .= h2('9.2 Subir una plantilla nueva');
$contenido .= step('2', 'Hacer clic en "Nueva plantilla", darle un nombre, una descripción y una categoría, y arrastrar o seleccionar el archivo DOCX de la plantilla.');
$contenido .= img('plantillas_nueva');
$contenido .= caption('Formulario "Nueva Plantilla": nombre, descripción, categoría y archivo DOCX.');
$contenido .= step('3', 'Hacer clic en "Detectar marcadores en el DOCX" para que el sistema identifique automáticamente los campos que luego se completarán con los datos del diagnóstico.');
$contenido .= callout('Nota', 'Subir o editar una plantilla no modifica los documentos ya generados anteriormente; solo afecta a los documentos nuevos que se generen después del cambio.');

// ── 10. Buenas prácticas ───────────────────────────────────
$contenido .= h1('10', 'Buenas prácticas de uso diario');
$contenido .= bulletB([['Siempre registrar la entrada', true], [' antes de empezar el diagnóstico físico del equipo, para que quede trazabilidad desde el primer momento.', false]]);
$contenido .= bulletB([['Revisar la pestaña "Solicitudes desde tickets"', true], [' al iniciar el turno, para no dejar solicitudes de usuarios sin aprobar o rechazar.', false]]);
$contenido .= bulletB([['Completar el diagnóstico técnico con el detalle real', true], [' de la falla y el procedimiento: es la base del historial del equipo y de los reportes que se exportan.', false]]);
$contenido .= bulletB([['No registrar una salida', true], [' hasta que el diagnóstico esté realmente terminado.', false]]);
$contenido .= bulletB([['Usar el módulo de Préstamos', true], [' únicamente para movimientos temporales de equipos ya en buen estado, no para reemplazar el flujo de diagnóstico.', false]]);
$contenido .= bulletB([['Ante cualquier duda sobre un registro', true], [', consultar primero el Historial de Movimientos antes de modificarlo o duplicarlo.', false]]);

// ═══════════════════════════════════════════════════════════
//  Ensamblar el documento final
// ═══════════════════════════════════════════════════════════
if (!file_exists($tplPath)) {
    fwrite(STDERR, "No se encontró la plantilla institucional de usuario.\n");
    exit(1);
}
copy($tplPath, $docPath);

$zip = new ZipArchive();
if ($zip->open($docPath) !== true) {
    fwrite(STDERR, "No se pudo abrir el documento de trabajo.\n");
    exit(1);
}
$docXml  = $zip->getFromName('word/document.xml');
$relsXml = $zip->getFromName('word/_rels/document.xml.rels');
$zip->close();

// 1) Insertar el contenido del manual antes de <w:sectPr>
$marcador = '</w:p><w:sectPr';
if (substr_count($docXml, $marcador) !== 1) {
    fwrite(STDERR, "La plantilla institucional cambió de estructura y no se pudo completar.\n");
    exit(1);
}
$docXml = str_replace($marcador, '</w:p>' . $contenido . '<w:sectPr', $docXml);

// 2) Agregar las relaciones de las imágenes nuevas
$nuevasRels = '';
foreach ($relIds as $key => $r) {
    $file = $imagenes[$key][0];
    $nuevasRels .= '<Relationship Id="' . $r['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $file . '"/>';
}
$relsXml = str_replace('</Relationships>', $nuevasRels . '</Relationships>', $relsXml);

// 3) Reescribir document.xml y document.xml.rels, y copiar las imágenes a word/media/
$zip2 = new ZipArchive();
$zip2->open($docPath);
$zip2->deleteName('word/document.xml');
$zip2->addFromString('word/document.xml', $docXml);
$zip2->deleteName('word/_rels/document.xml.rels');
$zip2->addFromString('word/_rels/document.xml.rels', $relsXml);
foreach ($imagenes as $key => $def) {
    $file = $def[0];
    $zip2->addFile($imgDir . $file, 'word/media/' . $file);
}
$zip2->close();

echo "Documento generado: {$docPath}\n";

// ═══════════════════════════════════════════════════════════
//  Convertir a PDF con LibreOffice headless
// ═══════════════════════════════════════════════════════════
$loExe = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';
if (!file_exists($loExe)) {
    fwrite(STDERR, "LibreOffice no está instalado; no se pudo generar el PDF.\n");
    exit(1);
}
$cmd = '"' . $loExe . '" --headless --convert-to pdf --outdir "' . $outDir . '" "' . $docPath . '"';
exec($cmd, $loOut, $exitCode);

if ($exitCode !== 0 || !file_exists($pdfPath)) {
    fwrite(STDERR, "No se pudo generar el PDF.\n");
    print_r($loOut);
    exit(1);
}

echo "PDF generado: {$pdfPath}\n";
