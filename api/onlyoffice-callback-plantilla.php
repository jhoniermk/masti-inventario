<?php
/**
 * Callback de ONLYOFFICE para plantillas documentales.
 * ONLYOFFICE llama a este endpoint cuando guarda el documento (status 2 o 6).
 * Referencia: https://api.onlyoffice.com/editors/callback
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');

$templateId = isset($_GET['template_id']) ? (int)$_GET['template_id'] : 0;
$fileName   = isset($_GET['file'])        ? basename($_GET['file'])    : '';

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    echo json_encode(['error' => 1]);
    exit;
}

$status = (int)($body['status'] ?? 0);

// Status 2 = document ready to be saved
// Status 6 = document force-saved
if ($status === 2 || $status === 6) {
    $downloadUrl = $body['url'] ?? '';
    if (!$downloadUrl) {
        echo json_encode(['error' => 1]);
        exit;
    }

    // Descargar el DOCX desde ONLYOFFICE
    $ctx = stream_context_create(['http' => ['timeout' => 30]]);
    $docx = @file_get_contents($downloadUrl, false, $ctx);
    if ($docx === false) {
        error_log("MASTI callback: no se pudo descargar $downloadUrl");
        echo json_encode(['error' => 1]);
        exit;
    }

    // Guardar en storage/plantillas/trabajo/
    $workDir = __DIR__ . '/../storage/plantillas/trabajo/';
    if (!is_dir($workDir)) {
        mkdir($workDir, 0755, true);
    }

    $saveName = $fileName ?: 'plantilla_' . $templateId . '.docx';
    $savePath = $workDir . $saveName;

    if (file_put_contents($savePath, $docx) === false) {
        error_log("MASTI callback: no se pudo escribir $savePath");
        echo json_encode(['error' => 1]);
        exit;
    }

    // Actualizar configured_path en la BD
    if ($templateId) {
        try {
            $db = getPDO();
            $relPath = 'storage/plantillas/trabajo/' . $saveName;
            $stmt = $db->prepare(
                'UPDATE document_templates SET configured_path=?, status="activa" WHERE id=?'
            );
            $stmt->execute([$relPath, $templateId]);
            registrarMovimiento('document_templates', (int)$templateId, 'EDITAR', "Plantilla ID {$templateId} configurada en el editor y activada", 'Plantilla configurada');
        } catch (Exception $e) {
            error_log("MASTI callback DB error: " . $e->getMessage());
        }
    }
}

// Siempre responder {"error":0} para que ONLYOFFICE no reintente
echo json_encode(['error' => 0]);
