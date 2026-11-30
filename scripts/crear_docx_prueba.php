<?php
/**
 * Crea un DOCX mínimo válido para pruebas de la Fase 2.
 * Ejecutar desde CLI: php crear_docx_prueba.php
 * No usa PHPWord ni Python.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$uploadDir = __DIR__ . '/../storage/plantillas/originales/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileName = date('Ymd_His') . '_acta_prestamo_prueba.docx';
$dest     = $uploadDir . $fileName;

// ── Contenido XML del documento ──────────────────────
$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Override PartName="/word/document.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/settings.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>
</Types>';

$relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
    Target="word/document.xml"/>
</Relationships>';

$wordRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings"
    Target="settings.xml"/>
</Relationships>';

$settingsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:defaultTabStop w:val="720"/>
</w:settings>';

// Documento con texto de ejemplo para marcar como campos
$documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>

    <w:p>
      <w:pPr><w:jc w:val="center"/><w:rPr><w:b/><w:sz w:val="28"/></w:rPr></w:pPr>
      <w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr>
        <w:t>Universidad Tecnológica del Chocó Diego Luis Córdoba</w:t>
      </w:r>
    </w:p>

    <w:p>
      <w:pPr><w:jc w:val="center"/></w:pPr>
      <w:r><w:rPr><w:b/></w:rPr>
        <w:t>Oficina de Gestión Informática</w:t>
      </w:r>
    </w:p>

    <w:p><w:r><w:t></w:t></w:r></w:p>

    <w:p>
      <w:pPr><w:jc w:val="center"/></w:pPr>
      <w:r><w:rPr><w:b/><w:u w:val="single"/></w:rPr>
        <w:t>ACTA DE PRÉSTAMO DE EQUIPO TECNOLÓGICO</w:t>
      </w:r>
    </w:p>

    <w:p><w:r><w:t></w:t></w:r></w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Fecha de préstamo: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>DD/MM/AAAA</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Nombre del funcionario: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>NOMBRE COMPLETO</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Dependencia: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>NOMBRE DE LA DEPENDENCIA</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Cargo: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>CARGO DEL FUNCIONARIO</w:t></w:r>
    </w:p>

    <w:p><w:r><w:t></w:t></w:r></w:p>

    <w:p>
      <w:pPr><w:jc w:val="center"/></w:pPr>
      <w:r><w:rPr><w:b/></w:rPr>
        <w:t>DATOS DEL EQUIPO</w:t>
      </w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Tipo de equipo: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>TIPO DE EQUIPO</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Marca y modelo: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>MARCA - MODELO</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Número de serie: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>SERIAL123456</w:t></w:r>
    </w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Número de placa: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>P-000000</w:t></w:r>
    </w:p>

    <w:p><w:r><w:t></w:t></w:r></w:p>

    <w:p>
      <w:r><w:t xml:space="preserve">Observaciones: </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>OBSERVACIONES DEL PRÉSTAMO</w:t></w:r>
    </w:p>

    <w:p><w:r><w:t></w:t></w:r></w:p>
    <w:p><w:r><w:t></w:t></w:r></w:p>

    <w:p>
      <w:r><w:t>_______________________________</w:t></w:r>
    </w:p>
    <w:p>
      <w:r><w:t>Firma del Funcionario</w:t></w:r>
    </w:p>

    <w:sectPr>
      <w:pgSz w:w="12240" w:h="15840"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1800"/>
    </w:sectPr>
  </w:body>
</w:document>';

// ── Crear el ZIP (DOCX) ───────────────────────────────
$zip = new ZipArchive();
if ($zip->open($dest, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Error: no se pudo crear $dest\n");
}

$zip->addFromString('[Content_Types].xml',           $contentTypesXml);
$zip->addFromString('_rels/.rels',                   $relsXml);
$zip->addFromString('word/_rels/document.xml.rels',  $wordRelsXml);
$zip->addFromString('word/settings.xml',             $settingsXml);
$zip->addFromString('word/document.xml',             $documentXml);
$zip->close();

echo "DOCX creado: $dest\n";
echo "Tamaño: " . filesize($dest) . " bytes\n";

// ── Insertar en BD ────────────────────────────────────
$pdo  = getPDO();
$rel  = 'storage/plantillas/originales/' . $fileName;
$stmt = $pdo->prepare(
    'INSERT INTO document_templates (name, description, category, original_path, status)
     VALUES (?, ?, ?, ?, "borrador")'
);
$stmt->execute([
    'Acta de Préstamo (Prueba)',
    'Plantilla de prueba para el Diseñador Visual de Campos – Fase 2',
    'Préstamos'
]);
$newId = $pdo->lastInsertId();
echo "Plantilla registrada con ID: $newId\n";
echo "URL diseñador: http://localhost/masti-inventario/modulos/plantillas/disenar.php?id=$newId\n";
