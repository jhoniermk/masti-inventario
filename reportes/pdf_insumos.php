<?php
/**
 * Reporte PDF de Insumos (discos). Se incluye desde reportes/pdf.php, que ya
 * cargó config, autoload y definió $pdo, $buscar y $tipo.
 *
 * El PDF se genera a partir de la plantilla institucional oficial
 * (assets/plantillas/plantilla_discos_duros.docx): no se toca su encabezado,
 * pie de página ni título — solo se agrega el contenido del reporte (tablas)
 * al final del cuerpo del documento, y luego se convierte a PDF con LibreOffice.
 */
require_once __DIR__ . '/_insumos_datos.php';

$d      = datosReporteInsumos($pdo, $buscar, $tipo);
$fecha  = date('d/m/Y H:i');
$colTipo = ['SSD' => 'DCFCE7', 'HDD' => 'FEF3C7', 'NVMe' => 'EDE9FE'];

$filtros = [];
if ($buscar !== '') $filtros[] = 'Búsqueda: ' . $buscar;
if (in_array($tipo, ['SSD', 'HDD', 'NVMe'], true)) $filtros[] = 'Tipo: ' . $tipo;
$filtrosTxt = $filtros ? ' | Filtros: ' . implode(', ', $filtros) : '';

// ── Secciones a incluir (tipo, modelo, detalle o todas) ─────────────────
$seccionesParam = trim($_GET['secciones'] ?? 'todo');
$seccionesValidas = ['tipo', 'modelo', 'detalle'];
$secciones = ($seccionesParam === '' || $seccionesParam === 'todo')
    ? $seccionesValidas
    : array_values(array_intersect($seccionesValidas, explode(',', $seccionesParam)));
if (empty($secciones)) $secciones = $seccionesValidas;
$incluirTipo    = in_array('tipo',    $secciones, true);
$incluirModelo  = in_array('modelo',  $secciones, true);
$incluirDetalle = in_array('detalle', $secciones, true);

// ═══════════════════════════════════════════════════════════
//  Helpers para construir tablas nativas de Word (OOXML)
// ═══════════════════════════════════════════════════════════
function xesc(string $s): string {
    return htmlspecialchars($s, ENT_XML1, 'UTF-8');
}

function celdaOOXML(string $texto, array $op = []): string {
    $fondo   = $op['fondo']   ?? null; // hex sin #
    $negrita = $op['negrita'] ?? false;
    $color   = $op['color']   ?? null; // hex sin #
    $centrar = $op['centrar'] ?? false;
    $mono    = $op['mono']    ?? false;
    $ancho   = $op['ancho']   ?? null; // dxa
    $span    = $op['span']    ?? null;

    $tcPr = '<w:tcPr>';
    if ($ancho) $tcPr .= '<w:tcW w:w="' . $ancho . '" w:type="dxa"/>';
    if ($span)  $tcPr .= '<w:gridSpan w:val="' . $span . '"/>';
    $tcPr .= '<w:tcMar><w:top w:w="40" w:type="dxa"/><w:bottom w:w="40" w:type="dxa"/>'
           . '<w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tcMar>';
    if ($fondo) $tcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $fondo . '"/>';
    $tcPr .= '<w:vAlign w:val="center"/></w:tcPr>';

    $fuente = $mono ? 'Courier New' : 'Calibri';
    $rPr = '<w:rPr><w:rFonts w:ascii="' . $fuente . '" w:hAnsi="' . $fuente . '"/><w:sz w:val="17"/>';
    if ($negrita) $rPr .= '<w:b/>';
    if ($color)   $rPr .= '<w:color w:val="' . $color . '"/>';
    $rPr .= '</w:rPr>';

    $pPr = '<w:pPr>' . ($centrar ? '<w:jc w:val="center"/>' : '') . $rPr . '</w:pPr>';

    return '<w:tc>' . $tcPr . '<w:p>' . $pPr . '<w:r>' . $rPr
         . '<w:t xml:space="preserve">' . xesc($texto) . '</w:t></w:r></w:p></w:tc>';
}

function filaOOXML(array $celdas): string {
    return '<w:tr><w:trPr><w:cantSplit/></w:trPr>' . implode('', $celdas) . '</w:tr>';
}

function tablaOOXML(array $filas, array $anchosDxa): string {
    $grid = implode('', array_map(fn($w) => '<w:gridCol w:w="' . $w . '"/>', $anchosDxa));
    $bordes = '<w:tblBorders>'
        . '<w:top w:val="single" w:sz="4" w:color="DBE5EF"/><w:left w:val="single" w:sz="4" w:color="DBE5EF"/>'
        . '<w:bottom w:val="single" w:sz="4" w:color="DBE5EF"/><w:right w:val="single" w:sz="4" w:color="DBE5EF"/>'
        . '<w:insideH w:val="single" w:sz="4" w:color="DBE5EF"/><w:insideV w:val="single" w:sz="4" w:color="DBE5EF"/>'
        . '</w:tblBorders>';
    return '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/><w:tblLayout w:type="fixed"/>' . $bordes
         . '<w:tblLook w:val="04A0"/></w:tblPr><w:tblGrid>' . $grid . '</w:tblGrid>'
         . implode('', $filas) . '</w:tbl>';
}

function tituloOOXML(string $texto): string {
    $rPr = '<w:rFonts w:ascii="Century Gothic" w:hAnsi="Century Gothic"/><w:b/><w:color w:val="14532D"/><w:sz w:val="20"/>';
    return '<w:p><w:pPr><w:spacing w:before="200" w:after="100"/><w:rPr>' . $rPr . '</w:rPr></w:pPr>'
         . '<w:r><w:rPr>' . $rPr . '</w:rPr><w:t xml:space="preserve">' . xesc($texto) . '</w:t></w:r></w:p>';
}

function parrafoOOXML(string $texto, array $op = []): string {
    $centrar = $op['centrar'] ?? false;
    $color   = $op['color']   ?? '6B7B8D';
    $tam     = $op['tam']     ?? 15;
    $rPr = '<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/><w:color w:val="' . $color . '"/><w:sz w:val="' . $tam . '"/>';
    return '<w:p><w:pPr>' . ($centrar ? '<w:jc w:val="center"/>' : '') . '<w:rPr>' . $rPr . '</w:rPr></w:pPr>'
         . '<w:r><w:rPr>' . $rPr . '</w:rPr><w:t xml:space="preserve">' . xesc($texto) . '</w:t></w:r></w:p>';
}

// Ancho útil del cuerpo de la plantilla (carta: 12240 dxa - márgenes 1701+1701)
$anchoUtil = 8838;

// ── Tabla 1: cantidad por tipo de disco ─────────────────────────────────
$tabla1 = '';
if ($incluirTipo) {
    $filas1 = [filaOOXML([
        celdaOOXML('Tipo de disco', ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Cantidad',      ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true, 'centrar' => true]),
    ])];
    foreach ($d['porTipo'] as $t => $cant) {
        $filas1[] = filaOOXML([
            celdaOOXML($t, ['fondo' => $colTipo[$t] ?? null, 'negrita' => true]),
            celdaOOXML((string)$cant, ['centrar' => true]),
        ]);
    }
    $filas1[] = filaOOXML([
        celdaOOXML('TOTAL', ['fondo' => '16A34A', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML((string)$d['total'], ['fondo' => '16A34A', 'color' => 'FFFFFF', 'negrita' => true, 'centrar' => true]),
    ]);
    $tabla1 = tablaOOXML($filas1, [4000, 2000]);
}

// ── Tabla 2: cantidad por disco (tipo, marca, modelo, capacidad) ───────
$tabla2 = '';
if ($incluirModelo) {
    $anchos2 = [1200, 2400, 2638, 1300, 1300];
    $filas2 = [filaOOXML([
        celdaOOXML('Tipo',      ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Marca',     ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Modelo',    ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Capacidad', ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true, 'centrar' => true]),
        celdaOOXML('Cantidad',  ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true, 'centrar' => true]),
    ])];
    if (empty($d['porModelo'])) {
        $filas2[] = filaOOXML([celdaOOXML('Sin discos registrados', ['span' => 5, 'centrar' => true, 'color' => '6B7B8D'])]);
    } else {
        foreach ($d['porModelo'] as $m) {
            $filas2[] = filaOOXML([
                celdaOOXML($m['tipo'], ['fondo' => $colTipo[$m['tipo']] ?? null, 'negrita' => true]),
                celdaOOXML($m['marca']),
                celdaOOXML($m['modelo']),
                celdaOOXML(formatearCapacidad((int)$m['capacidad_gb']), ['centrar' => true]),
                celdaOOXML((string)$m['cantidad'], ['centrar' => true]),
            ]);
        }
        $filas2[] = filaOOXML([
            celdaOOXML('TOTAL', ['fondo' => '16A34A', 'color' => 'FFFFFF', 'negrita' => true, 'span' => 4]),
            celdaOOXML((string)$d['total'], ['fondo' => '16A34A', 'color' => 'FFFFFF', 'negrita' => true, 'centrar' => true]),
        ]);
    }
    $tabla2 = tablaOOXML($filas2, $anchos2);
}

// ── Tabla 3: detalle de discos registrados ──────────────────────────────
$tabla3 = '';
if ($incluirDetalle) {
    $anchos3 = [500, 1000, 1600, 1900, 1100, 1500, 1238];
    $filas3 = [filaOOXML([
        celdaOOXML('#',          ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Tipo',       ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Marca',      ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Modelo',     ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Capacidad',  ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Serial',     ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
        celdaOOXML('Registrado', ['fondo' => '0D3D2F', 'color' => 'FFFFFF', 'negrita' => true]),
    ])];
    if (empty($d['detalle'])) {
        $filas3[] = filaOOXML([celdaOOXML('Sin discos registrados', ['span' => 7, 'centrar' => true, 'color' => '6B7B8D'])]);
    } else {
        foreach ($d['detalle'] as $i => $r) {
            $filas3[] = filaOOXML([
                celdaOOXML((string)($i + 1)),
                celdaOOXML($r['tipo'], ['fondo' => $colTipo[$r['tipo']] ?? null, 'negrita' => true]),
                celdaOOXML($r['marca']),
                celdaOOXML($r['modelo']),
                celdaOOXML(formatearCapacidad((int)$r['capacidad_gb'])),
                celdaOOXML($r['serial'], ['mono' => true]),
                celdaOOXML($r['creado_en'] ? date('d/m/Y', strtotime($r['creado_en'])) : '—'),
            ]);
        }
    }
    $tabla3 = tablaOOXML($filas3, $anchos3);
}

// ═══════════════════════════════════════════════════════════
//  Ensamblar el contenido a insertar en la plantilla
//  (solo las secciones elegidas por el usuario)
// ═══════════════════════════════════════════════════════════
$parrafoVacio = '<w:p/>';
$contenido = parrafoOOXML("Fecha de generación: {$fecha} | Total de discos: {$d['total']}{$filtrosTxt}", ['centrar' => true])
           . $parrafoVacio;
if ($incluirTipo)    $contenido .= tituloOOXML('Cantidad por tipo de disco') . $tabla1 . $parrafoVacio;
if ($incluirModelo)  $contenido .= tituloOOXML('Cantidad por disco (tipo, marca, modelo y capacidad)') . $tabla2 . $parrafoVacio;
if ($incluirDetalle) $contenido .= tituloOOXML('Detalle de discos registrados') . $tabla3 . $parrafoVacio;

// ═══════════════════════════════════════════════════════════
//  Copiar la plantilla institucional y agregar el contenido,
//  sin tocar su encabezado, pie de página ni título.
// ═══════════════════════════════════════════════════════════
$tplPath = __DIR__ . '/../assets/plantillas/plantilla_discos_duros.docx';
if (!file_exists($tplPath)) {
    http_response_code(500);
    echo 'No se encontró la plantilla institucional de discos duros.';
    exit;
}

$outDir = __DIR__ . '/../storage/reportes/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);

$stamp   = date('Ymd_His');
$docName = 'reporte_insumos_' . $stamp . '.docx';
$docPath = $outDir . $docName;
copy($tplPath, $docPath);

$zip = new ZipArchive();
if ($zip->open($docPath) !== true) {
    http_response_code(500);
    echo 'No se pudo abrir la plantilla.';
    exit;
}
$docXml = $zip->getFromName('word/document.xml');
$zip->close();

$marcador = '</w:p><w:sectPr';
if (substr_count($docXml, $marcador) !== 1) {
    http_response_code(500);
    echo 'La plantilla institucional cambió de estructura y no se pudo completar.';
    exit;
}
$nuevoXml = str_replace($marcador, '</w:p>' . $contenido . '<w:sectPr', $docXml);

$zip2 = new ZipArchive();
$zip2->open($docPath);
$zip2->deleteName('word/document.xml');
$zip2->addFromString('word/document.xml', $nuevoXml);
$zip2->close();

// ═══════════════════════════════════════════════════════════
//  Convertir a PDF con LibreOffice headless
// ═══════════════════════════════════════════════════════════
$loExe = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';
if (!file_exists($loExe)) {
    http_response_code(500);
    echo 'LibreOffice no está instalado en el servidor; no se puede generar el PDF.';
    exit;
}
$pdfName = 'reporte_insumos_' . $stamp . '.pdf';
$pdfPath = $outDir . $pdfName;
$cmd = '"' . $loExe . '" --headless --convert-to pdf --outdir "' . $outDir . '" "' . $docPath . '"';
exec($cmd, $loOut, $exitCode);

if ($exitCode !== 0 || !file_exists($pdfPath)) {
    http_response_code(500);
    echo 'No se pudo generar el PDF del reporte.';
    exit;
}

registrarMovimiento('reportes', 0, 'VER', "Reporte PDF de «insumos» generado con la plantilla institucional ({$d['total']} discos)");

@unlink($docPath);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $pdfName . '"');
header('Content-Length: ' . filesize($pdfPath));
readfile($pdfPath);
exit;
