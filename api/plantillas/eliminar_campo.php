<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$fieldId = isset($body['field_id']) ? (int)$body['field_id'] : 0;

if (!$fieldId) {
    echo json_encode(['ok' => false, 'error' => 'field_id requerido']);
    exit;
}

try {
    $db = getPDO();

    $infoQ = $db->prepare('SELECT field_key, template_id FROM document_fields WHERE id = ?');
    $infoQ->execute([$fieldId]);
    $info = $infoQ->fetch(PDO::FETCH_ASSOC);

    $stmt = $db->prepare('DELETE FROM document_fields WHERE id = ?');
    $stmt->execute([$fieldId]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['ok' => false, 'error' => 'Campo no encontrado']);
        exit;
    }
    registrarMovimiento('document_fields', $fieldId, 'ELIMINAR',
        'Campo «' . ($info['field_key'] ?? $fieldId) . '» eliminado de la plantilla ID ' . ($info['template_id'] ?? '?'));

    echo json_encode(['ok' => true]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
