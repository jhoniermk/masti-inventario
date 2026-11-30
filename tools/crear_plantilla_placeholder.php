<?php
/**
 * Herramienta: Crear plantilla DOCX con placeholders {{CAMPO}}
 * Ejecutar una vez desde el navegador para generar la plantilla de prueba.
 * Acceso: http://localhost/masti-inventario/tools/crear_plantilla_placeholder.php
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$outDir  = __DIR__ . '/../storage/plantillas/originales/';
$outName = 'PLANTILLA_PLACEHOLDERS_TEST_' . date('Ymd') . '.docx';
$outPath = $outDir . $outName;
$relPath = 'storage/plantillas/originales/' . $outName;

// ── XML mínimo para un DOCX válido ────────────────────────
$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Override PartName="/word/document.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>';

$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
    Target="word/document.xml"/>
</Relationships>';

$wordRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"
    Target="styles.xml"/>
</Relationships>';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
          xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml">
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
    <w:rPr>
      <w:sz w:val="22"/>
      <w:szCs w:val="22"/>
    </w:rPr>
  </w:style>
  <w:style w:type="paragraph" w:styleId="Heading1">
    <w:name w:val="heading 1"/>
    <w:basedOn w:val="Normal"/>
    <w:rPr>
      <w:b/>
      <w:sz w:val="28"/>
    </w:rPr>
  </w:style>
</w:styles>';

// ── Función auxiliar para crear párrafo XML ───────────────
function p(string $texto, bool $bold = false, string $align = 'left'): string {
    $b = $bold ? '<w:b/><w:bCs/>' : '';
    return '
    <w:p>
      <w:pPr><w:jc w:val="' . $align . '"/></w:pPr>
      <w:r><w:rPr>' . $b . '<w:sz w:val="22"/></w:rPr>
        <w:t xml:space="preserve">' . htmlspecialchars($texto, ENT_XML1) . '</w:t>
      </w:r>
    </w:p>';
}

function fila(array $celdas): string {
    $NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    $tcs = '';
    foreach ($celdas as $texto) {
        $tcs .= '
      <w:tc>
        <w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr>
          <w:t xml:space="preserve">' . htmlspecialchars($texto, ENT_XML1) . '</w:t>
        </w:r></w:p>
      </w:tc>';
    }
    return '<w:tr>' . $tcs . '</w:tr>';
}

$doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<w:body>

  ' . p('DIAGNÓSTICO TÉCNICO', true, 'center') . '
  ' . p('') . '

  ' . p('Ticket: {{TICKET}}         Fecha: {{FECHA_LARGA}}') . '
  ' . p('') . '

  ' . p('INFORMACIÓN DEL EQUIPO', true) . '

  <w:tbl>
    <w:tblPr>
      <w:tblW w:w="9360" w:type="dxa"/>
      <w:tblBorders>
        <w:top    w:val="single" w:sz="4" w:color="000000"/>
        <w:left   w:val="single" w:sz="4" w:color="000000"/>
        <w:bottom w:val="single" w:sz="4" w:color="000000"/>
        <w:right  w:val="single" w:sz="4" w:color="000000"/>
        <w:insideH w:val="single" w:sz="4" w:color="000000"/>
        <w:insideV w:val="single" w:sz="4" w:color="000000"/>
      </w:tblBorders>
    </w:tblPr>
    ' . fila(['No.','EQUIPO / BIEN','MARCA','MODELO','SERIAL','PLACA','ESTADO INICIAL']) . '
    ' . fila(['1','{{TIPO}}','{{MARCA}}','{{MODELO}}','{{SERIAL}}','{{PLACA}}','{{ESTADO}}']) . '
  </w:tbl>

  ' . p('') . '
  ' . p('Dependencia solicitante: {{DEPENDENCIA}}') . '
  ' . p('Entregado por: {{QUIEN_ENTREGA}}') . '
  ' . p('Falla reportada: {{MOTIVO}}') . '
  ' . p('') . '

  ' . p('DIAGNÓSTICO TÉCNICO', true) . '
  ' . p('Se realizó revisión del equipo {{MARCA}} {{MODELO}} con serial {{SERIAL}} en fecha {{FECHA_LARGA}}.') . '
  ' . p('El equipo presentó la siguiente falla: {{MOTIVO}}') . '
  ' . p('') . '

  ' . p('PROCEDIMIENTO REALIZADO', true) . '
  ' . p('Se procedió a realizar la intervención técnica del equipo identificado con placa de inventario {{PLACA}},') . '
  ' . p('perteneciente a la dependencia {{DEPENDENCIA}}.') . '
  ' . p('') . '

  ' . p('CONCEPTO TÉCNICO', true) . '
  ' . p('El equipo {{TIPO}} {{MARCA}} {{MODELO}} queda en condición operativa tras la intervención.') . '
  ' . p('') . '

  <w:sectPr/>
</w:body>
</w:document>';

// ── Crear el DOCX (ZIP) ───────────────────────────────────
$zip = new ZipArchive();
if ($zip->open($outPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die('Error: no se pudo crear el archivo DOCX en ' . $outPath);
}
$zip->addFromString('[Content_Types].xml',         $contentTypes);
$zip->addFromString('_rels/.rels',                 $rels);
$zip->addFromString('word/_rels/document.xml.rels',$wordRels);
$zip->addFromString('word/styles.xml',             $styles);
$zip->addFromString('word/document.xml',           $doc);
$zip->close();

// ── Registrar en document_templates si no existe ─────────
$pdo  = getPDO();
$chk  = $pdo->prepare("SELECT id FROM document_templates WHERE original_path = ?");
$chk->execute([$relPath]);
$exists = $chk->fetchColumn();

if (!$exists) {
    $ins = $pdo->prepare(
        "INSERT INTO document_templates (name, description, category, original_path, status)
         VALUES (?, ?, 'Diagnóstico', ?, 'activa')"
    );
    $ins->execute([
        'PLANTILLA PLACEHOLDERS (prueba {{CAMPO}})',
        'Plantilla de prueba con marcadores {{TICKET}}, {{MARCA}}, {{MODELO}}, {{FECHA_LARGA}}, {{DEPENDENCIA}}, etc.',
        $relPath,
    ]);
    $newId = $pdo->lastInsertId();
    echo "<b style='color:green'>✓ Plantilla creada y registrada (ID $newId)</b><br>";
} else {
    echo "<b style='color:#b45309'>⚠ La plantilla ya estaba registrada (ID $exists)</b><br>";
}

echo "<br>Archivo: <code>$outPath</code><br>";
echo "<br><a href='/masti-inventario/modulos/plantillas/index.php'>Ver en Plantillas Documentales</a>";
echo " &nbsp;|&nbsp; ";
echo "<a href='/masti-inventario/modulos/diagnosticos/index.php'>Probar en Diagnósticos</a>";
