<?php
/**
 * Callback de ONLYOFFICE para documentos generados con IA
 * Status 2/6 → descarga y guarda el DOCX editado
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data) { echo json_encode(['error' => 0]); exit; }

$status = (int)($data['status'] ?? 0);
$docId  = (int)($_GET['doc_id'] ?? 0);
$file   = basename($_GET['file'] ?? '');

if (($status === 2 || $status === 6) && !empty($data['url']) && $file) {
    $destPath = __DIR__ . '/../storage/docs/generados/' . $file;
    $content  = @file_get_contents($data['url']);

    if ($content !== false) {
        file_put_contents($destPath, $content);

        if ($docId) {
            $pdo = getPDO();
            $pdo->prepare('UPDATE generated_documents SET document_path = ? WHERE id = ?')
                ->execute(['storage/docs/generados/' . $file, $docId]);
            registrarMovimiento('generated_documents', $docId, 'EDITAR', "Documento {$file} editado en ONLYOFFICE");
        }
    }
}

echo json_encode(['error' => 0]);
