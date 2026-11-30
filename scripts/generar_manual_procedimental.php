<?php
/**
 * Genera el "Manual Procedimental" (procedimiento de gestión de equipos vía
 * osTicket + MASTI Inventario) a partir de la plantilla institucional oficial
 * (assets/plantillas/plantilla_procedimental.docx).
 *
 * Misma mecánica que los otros dos manuales: no se toca el encabezado, el pie
 * de página ni el título de la plantilla — solo se agrega contenido al final
 * del cuerpo del documento (antes de <w:sectPr>), y luego se convierte a PDF
 * con LibreOffice.
 *
 * Uso (CLI):  php scripts/generar_manual_procedimental.php
 */

$root    = dirname(__DIR__);
$tplPath = $root . '/assets/plantillas/plantilla_procedimental.docx';
$imgDir  = $root . '/assets/manual_procedimental/img/';
$outDir  = $root . '/storage/docs/generados/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);

$docName = 'manual_procedimental_masti_osticket.docx';
$pdfName = 'manual_procedimental_masti_osticket.pdf';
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

// ── Títulos y texto ──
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

// ── Tablas (actividades del procedimiento, control de cambios) ──
function tcXml(string $text, int $widthTw, array $o = []): string {
    $shd  = isset($o['shd']) ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['shd'] . '"/>' : '';
    $bold = !empty($o['bold']);
    $size = $o['size'] ?? 20;
    $pPr  = '<w:pPr><w:spacing w:after="40" w:line="240" w:lineRule="auto"/></w:pPr>';
    $run  = runXml($text, ['bold' => $bold, 'size' => $size]);
    return '<w:tc><w:tcPr><w:tcW w:w="' . $widthTw . '" w:type="dxa"/>' . $shd . '<w:vAlign w:val="center"/></w:tcPr><w:p>' . $pPr . $run . '</w:p></w:tc>';
}

function trRow(string $cellsXml): string {
    return '<w:tr>' . $cellsXml . '</w:tr>';
}

function tableXml(array $widths, array $header, array $rows): string {
    $borderColor = 'BFC9C3';
    $side = function (string $tag) use ($borderColor) {
        return '<w:' . $tag . ' w:val="single" w:sz="4" w:space="0" w:color="' . $borderColor . '"/>';
    };
    $borders = '<w:tblBorders>' . $side('top') . $side('left') . $side('bottom') . $side('right') . $side('insideH') . $side('insideV') . '</w:tblBorders>';
    $totalW = array_sum($widths);
    $grid = '<w:tblGrid>';
    foreach ($widths as $w) $grid .= '<w:gridCol w:w="' . $w . '"/>';
    $grid .= '</w:tblGrid>';
    $tblPr = '<w:tblPr><w:tblW w:w="' . $totalW . '" w:type="dxa"/>' . $borders . '<w:tblLayout w:type="fixed"/></w:tblPr>';
    $xml = '<w:tbl>' . $tblPr . $grid;
    $headerCells = '';
    foreach ($header as $i => $h) $headerCells .= tcXml($h, $widths[$i], ['bold' => true, 'shd' => 'EAF7EF']);
    $xml .= trRow($headerCells);
    foreach ($rows as $row) {
        $rowCells = '';
        foreach ($row as $i => $cellText) $rowCells .= tcXml($cellText, $widths[$i]);
        $xml .= trRow($rowCells);
    }
    $xml .= '</w:tbl>';
    return $xml . emptyP(160);
}

// Ancho de contenido disponible: pgSz 12240 - pgMar left 1701 - right 1701 = 8838 twips
const TBL_W = 8838;

// ═══════════════════════════════════════════════════════════
//  Imágenes a insertar (puntos de control del procedimiento,
//  reutilizadas de las capturas ya tomadas para los otros manuales)
// ═══════════════════════════════════════════════════════════
$imagenes = [
    'ticket_creado'         => ['01_ticket_creado.jpg', 5029200, 3828479],
    'agente_atiende'        => ['02_agente_atiende.jpg', 5029200, 3771900],
    'header_masti'          => ['03_header_masti.png', 5029200, 534353],
    'panel_inicio'          => ['04_panel_inicio.jpg', 5029200, 3828479],
    'solicitud_aprobacion'  => ['05_solicitud_aprobacion.jpg', 5029200, 4350258],
    'entrada_registrada'    => ['06_entrada_registrada.jpg', 5029200, 4350258],
    'diagnostico_detalle'   => ['07_diagnostico_detalle.jpg', 5029200, 4419410],
    'diagnostico_editar'    => ['08_diagnostico_editar.jpg', 5029200, 3771900],
    'salida_registrada'     => ['09_salida_registrada.jpg', 5029200, 3828479],
    'prestamo_registrado'   => ['10_prestamo_registrado.jpg', 5029200, 3828479],
    'historial_trazabilidad'=> ['11_historial_trazabilidad.jpg', 5029200, 3828479],
    'generacion_documento'  => ['12_generacion_documento.jpg', 5029200, 3828479],
];

$relIds = [];
$picIdCounter = 400;
$i = 0;
foreach ($imagenes as $key => $def) {
    $i++;
    $relIds[$key] = ['rid' => 'rId' . (400 + $i), 'picId' => ++$picIdCounter];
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

$contenido .= body('Este documento establece el procedimiento formal que sigue la Oficina de Gestión Informática para atender, diagnosticar y entregar de vuelta los equipos de cómputo de la universidad, usando como herramientas la mesa de ayuda osTicket y el sistema MASTI Inventario. Define el objetivo, el alcance, los responsables de cada actividad y la secuencia de pasos, con los puntos de control que garantizan la trazabilidad del proceso.');

// ── 1. Objetivo ──────────────────────────────────────────
$contenido .= h1('1', 'Objetivo');
$contenido .= body('Establecer la secuencia de actividades, los responsables y los puntos de control para la recepción, el diagnóstico técnico y la entrega de equipos de cómputo de la Universidad Tecnológica del Chocó, garantizando que cada caso quede documentado y sea trazable de principio a fin a través de osTicket y MASTI Inventario.');

// ── 2. Alcance ────────────────────────────────────────────
$contenido .= h1('2', 'Alcance');
$contenido .= bodyB([['Este procedimiento aplica a ', false], ['todo equipo de cómputo de la universidad', true], [' (de la Oficina de Gestión Informática o de cualquier otra dependencia) que ingrese a soporte técnico para diagnóstico, reparación o préstamo. Cubre desde el momento en que un usuario reporta una falla hasta el cierre del caso con la entrega del equipo o su devolución.', false]]);
$contenido .= bodyB([['No cubre ', true], ['la instalación o configuración técnica del servidor donde corren osTicket y MASTI (ver el Manual de Instalación), ni la operación detallada de cada pantalla del sistema (ver el Manual de Usuario); este documento se enfoca en el flujo del proceso y en quién es responsable de cada actividad.', false]]);

// ── 3. Definiciones y abreviaturas ────────────────────────
$contenido .= h1('3', 'Definiciones y abreviaturas');
$contenido .= bulletB([['Ticket: ', true], ['solicitud de soporte reportada por un usuario en osTicket.', false]]);
$contenido .= bulletB([['MASTI: ', true], ['sistema de Inventario de Equipos integrado a osTicket, donde se gestionan entradas, diagnósticos, salidas, préstamos e insumos.', false]]);
$contenido .= bulletB([['Entrada: ', true], ['registro en MASTI de un equipo que ingresa a soporte técnico para diagnóstico.', false]]);
$contenido .= bulletB([['Diagnóstico técnico: ', true], ['evaluación de la falla reportada y el procedimiento de solución aplicado a un equipo.', false]]);
$contenido .= bulletB([['Salida: ', true], ['registro en MASTI de la entrega de un equipo de vuelta a su dependencia, una vez finalizado el diagnóstico.', false]]);
$contenido .= bulletB([['Préstamo: ', true], ['asignación temporal de un equipo del inventario de la oficina a otra dependencia, independiente del flujo de diagnóstico.', false]]);
$contenido .= bulletB([['Historial de Movimientos: ', true], ['bitácora de MASTI que registra toda acción relevante del sistema, con autor y fecha.', false]]);

// ── 4. Responsables ────────────────────────────────────────
$contenido .= h1('4', 'Responsables');
$contenido .= tableXml(
    [1600, 7238],
    ['Rol', 'Responsabilidad en el procedimiento'],
    [
        ['Usuario solicitante', 'Reporta la falla del equipo a través del portal público de osTicket, describiendo el problema con la mayor claridad posible.'],
        ['Agente de soporte', 'Revisa los tickets entrantes en osTicket, aprueba o rechaza las solicitudes como entradas de diagnóstico en MASTI, y da seguimiento al caso.'],
        ['Técnico de diagnóstico', 'Recibe físicamente el equipo, realiza el diagnóstico técnico, documenta la falla y el procedimiento aplicado, y actualiza el estado en MASTI.'],
        ['Jefe de la Oficina de Gestión Informática', 'Supervisa el cumplimiento del procedimiento, revisa el Historial de Movimientos y resuelve excepciones o no conformidades.'],
    ]
);

// ── 5. Documentos de referencia ───────────────────────────
$contenido .= h1('5', 'Documentos de referencia');
$contenido .= bulletB([['Manual de Instalación MASTI–osTicket: ', true], ['instalación y puesta en marcha del servidor y las dos aplicaciones.', false]]);
$contenido .= bulletB([['Manual de Usuario MASTI: ', true], ['guía paso a paso de cada pantalla y formulario del sistema.', false]]);
$contenido .= bulletB([['Plantillas Documentales: ', true], ['formatos DOCX (actas de diagnóstico, de baja, de formateo, etc.) que MASTI completa automáticamente al cerrar un caso.', false]]);

// ── 6. Descripción del procedimiento ──────────────────────
$contenido .= h1('6', 'Descripción del procedimiento');
$contenido .= body('La siguiente tabla resume, en orden, cada actividad del procedimiento, quién es responsable de ejecutarla y en qué queda registrada.');
$contenido .= tableXml(
    [500, 3400, 2200, 2738],
    ['N.°', 'Actividad', 'Responsable', 'Registro'],
    [
        ['1', 'Reportar la falla del equipo a través del portal público de soporte.', 'Usuario solicitante', 'Ticket en osTicket'],
        ['2', 'Revisar el ticket entrante y decidir si corresponde a un ingreso real de diagnóstico.', 'Agente de soporte', 'Pestaña "Solicitudes desde tickets" en MASTI'],
        ['3', 'Aprobar la solicitud (se crea la entrada) o rechazarla indicando el motivo.', 'Agente de soporte', 'Entrada o rechazo registrado en MASTI'],
        ['4', 'Recibir físicamente el equipo y completar los datos de la entrada si no llegó por ticket.', 'Técnico de diagnóstico', 'Entrada por Diagnóstico en MASTI'],
        ['5', 'Diagnosticar la falla, describir el procedimiento realizado y actualizar el estado.', 'Técnico de diagnóstico', 'Diagnóstico Técnico en MASTI'],
        ['6', 'Registrar la salida del equipo hacia su dependencia, una vez terminado el diagnóstico.', 'Técnico de diagnóstico', 'Salida por Diagnóstico en MASTI'],
        ['7', 'Generar, si aplica, el documento (acta) correspondiente a partir de una plantilla.', 'Técnico de diagnóstico', 'Documento DOCX/PDF generado'],
        ['8', 'Verificar periódicamente la trazabilidad de los casos atendidos.', 'Jefe de la Oficina', 'Historial de Movimientos en MASTI'],
    ]
);

$contenido .= h2('6.1 El usuario reporta la falla');
$contenido .= img('ticket_creado');
$contenido .= caption('Punto de control 1: el usuario reporta la falla desde el portal público de osTicket.');

$contenido .= h2('6.2 El agente de soporte atiende el ticket');
$contenido .= img('agente_atiende');
$contenido .= caption('Punto de control 2: el agente revisa el ticket en el panel de osTicket.');
$contenido .= step('3', 'Desde el panel de osTicket, el agente abre MASTI Inventario con el enlace de la barra superior.');
$contenido .= img('header_masti');
$contenido .= img('panel_inicio');
$contenido .= caption('El agente accede a MASTI ya autenticado, desde el Panel de Inicio.');

$contenido .= h2('6.3 Aprobación de la solicitud como entrada');
$contenido .= img('solicitud_aprobacion');
$contenido .= caption('Punto de control 3: el ticket aparece en "Solicitudes desde tickets", a la espera de aprobación o rechazo.');
$contenido .= callout('Punto de control', 'Toda solicitud debe quedar aprobada o rechazada (con motivo) antes de pasar a la siguiente actividad; no se diagnostica un equipo sin una entrada válida.');
$contenido .= img('entrada_registrada');
$contenido .= caption('Entrada registrada en MASTI, con el código de ticket asignado automáticamente.');

$contenido .= h2('6.4 Diagnóstico técnico del equipo');
$contenido .= img('diagnostico_detalle');
$contenido .= caption('Detalle del caso: equipo, procedencia, falla reportada y estado actual.');
$contenido .= img('diagnostico_editar');
$contenido .= caption('Punto de control 4: el técnico documenta la falla, el procedimiento y el estado final.');

$contenido .= h2('6.5 Entrega del equipo (salida)');
$contenido .= img('salida_registrada');
$contenido .= caption('Punto de control 5: la salida vincula la entrada original y registra a quién se entrega el equipo.');
$contenido .= bodyB([['Cuando el movimiento no corresponde a un cierre de diagnóstico sino a una asignación temporal, se usa en su lugar el módulo de Préstamos:', false]]);
$contenido .= img('prestamo_registrado');
$contenido .= caption('Flujo alterno: préstamo temporal de un equipo del inventario de la oficina.');

$contenido .= h2('6.6 Generación del documento de cierre');
$contenido .= img('generacion_documento');
$contenido .= caption('Las plantillas documentales permiten generar el acta correspondiente (DOCX/PDF) con los datos del caso.');

$contenido .= h2('6.7 Verificación de trazabilidad');
$contenido .= img('historial_trazabilidad');
$contenido .= caption('Punto de control 6: el Historial de Movimientos permite auditar quién hizo cada acción y cuándo.');

// ── 7. Puntos de control y calidad ────────────────────────
$contenido .= h1('7', 'Puntos de control y calidad');
$contenido .= bulletB([['Ninguna entrada se diagnostica', true], [' sin estar previamente registrada en MASTI (manual o por aprobación de ticket).', false]]);
$contenido .= bulletB([['Ninguna solicitud desde tickets', true], [' queda sin resolver (aprobada o rechazada con motivo) al cierre del turno.', false]]);
$contenido .= bulletB([['Ninguna salida se registra', true], [' sin que el diagnóstico correspondiente esté marcado como terminado.', false]]);
$contenido .= bulletB([['Toda acción relevante', true], [' queda registrada automáticamente en el Historial de Movimientos, sin intervención manual adicional.', false]]);

// ── 8. Gestión de excepciones ──────────────────────────────
$contenido .= h1('8', 'Gestión de excepciones y no conformidades');
$contenido .= bulletB([['Solicitud incompleta o poco clara: ', true], ['el agente contacta al usuario solicitante antes de aprobarla como entrada, o la rechaza indicando qué información falta.', false]]);
$contenido .= bulletB([['Equipo sin placa o serial legible: ', true], ['se registra la entrada con la información disponible y se deja constancia en la descripción del diagnóstico.', false]]);
$contenido .= bulletB([['Equipo que no corresponde a un ingreso real (prueba, duplicado): ', true], ['se rechaza la solicitud desde la pestaña correspondiente, documentando el motivo.', false]]);
$contenido .= bulletB([['Desacuerdo sobre el estado de un caso: ', true], ['se resuelve consultando el Historial de Movimientos, que es la fuente única de verdad sobre lo ocurrido.', false]]);

// ── 9. Control de cambios del documento ───────────────────
$contenido .= h1('9', 'Control de cambios del documento');
$contenido .= tableXml(
    [1200, 1600, 4038, 2000],
    ['Versión', 'Fecha', 'Descripción del cambio', 'Elaborado por'],
    [
        ['1.0', date('Y-m-d'), 'Versión inicial del procedimiento de gestión de equipos vía osTicket y MASTI Inventario.', 'Oficina de Gestión Informática'],
    ]
);

// ═══════════════════════════════════════════════════════════
//  Ensamblar el documento final
// ═══════════════════════════════════════════════════════════
if (!file_exists($tplPath)) {
    fwrite(STDERR, "No se encontró la plantilla institucional procedimental.\n");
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

// 3) Reescribir document.xml y document.xml.rels, y copiar las imágenes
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
