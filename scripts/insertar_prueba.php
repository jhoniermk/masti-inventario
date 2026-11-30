<?php
require __DIR__ . '/../config/app.php';
require __DIR__ . '/../config/database.php';

$dir   = __DIR__ . '/../storage/plantillas/originales/';
$files = glob($dir . '*_acta_prestamo_prueba.docx');
sort($files);
$file  = end($files);
$rel   = 'storage/plantillas/originales/' . basename($file);

$pdo  = getPDO();
$stmt = $pdo->prepare('INSERT INTO document_templates (name, description, category, original_path, status) VALUES (?,?,?,?,?)');
$stmt->execute(['Acta de Prestamo (Prueba)', 'Plantilla de prueba Fase 2', 'Prestamos', $rel, 'borrador']);
$id = $pdo->lastInsertId();
echo "ID=$id\nArchivo=$rel\n";
