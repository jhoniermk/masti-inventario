<?php
/**
 * Callback de ONLYOFFICE Document Server
 * El DS lo llama cuando el usuario guarda el documento.
 * Status 2 = documento listo para descargar (usuario cerró o guardó)
 * Status 6 = forceSave
 */
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data) {
    echo json_encode(['error' => 0]);
    exit;
}

$status   = (int)($data['status'] ?? 0);
$filename = basename($_GET['file'] ?? '');
$tempDir  = __DIR__ . '/../temp/';

// Status 2 = ready to save,  Status 6 = forceSave
if (($status === 2 || $status === 6) && !empty($data['url']) && $filename) {
    $downloadUrl = $data['url'];
    $destPath    = $tempDir . $filename;

    $content = @file_get_contents($downloadUrl);
    if ($content !== false) {
        file_put_contents($destPath, $content);
    }
}

echo json_encode(['error' => 0]);
exit;
