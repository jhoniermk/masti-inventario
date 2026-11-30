<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    echo json_encode(['ok' => false, 'error' => 'Cuerpo JSON inválido']);
    exit;
}

$required = ['template_id', 'field_key', 'label'];
foreach ($required as $k) {
    if (empty($body[$k])) {
        echo json_encode(['ok' => false, 'error' => "Campo requerido: $k"]);
        exit;
    }
}

$templateId     = (int)$body['template_id'];
$fieldKey       = trim($body['field_key']);
$label          = trim($body['label']);
$color          = $body['color']            ?? '#0969EB';
$fieldType      = $body['field_type']       ?? 'text';
$required_flag  = isset($body['required'])  ? (int)$body['required'] : 0;
$defaultValue   = $body['default_value']    ?? '';
$validation     = $body['validation_rules'] ?? '';
$originalText   = $body['original_text']    ?? '';
$ccInternalId   = $body['cc_internal_id']   ?? '';

if (!preg_match('/^[a-z0-9_]{1,100}$/', $fieldKey)) {
    echo json_encode(['ok' => false, 'error' => 'Identificador inválido']);
    exit;
}

try {
    $db = getPDO();

    // Verificar que la plantilla exista
    $stmtChk = $db->prepare('SELECT id FROM document_templates WHERE id = ?');
    $stmtChk->execute([$templateId]);
    if (!$stmtChk->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Plantilla no encontrada']);
        exit;
    }

    // Insertar o actualizar campo
    $sql = 'INSERT INTO document_fields
              (template_id, field_key, label, color, field_type, required,
               default_value, validation_rules, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?,
              (SELECT IFNULL(MAX(df2.sort_order),0)+1 FROM document_fields df2
               WHERE df2.template_id = ?)
            )
            ON DUPLICATE KEY UPDATE
              label            = VALUES(label),
              color            = VALUES(color),
              field_type       = VALUES(field_type),
              required         = VALUES(required),
              default_value    = VALUES(default_value),
              validation_rules = VALUES(validation_rules)';

    $stmt = $db->prepare($sql);
    $stmt->execute([
        $templateId, $fieldKey, $label, $color, $fieldType,
        $required_flag, $defaultValue, $validation, $templateId
    ]);

    // Obtener el id del campo
    $fieldId = (int)$db->lastInsertId();
    if (!$fieldId) {
        $s2 = $db->prepare('SELECT id FROM document_fields WHERE template_id=? AND field_key=?');
        $s2->execute([$templateId, $fieldKey]);
        $row = $s2->fetch(PDO::FETCH_ASSOC);
        $fieldId = $row ? (int)$row['id'] : 0;
    }

    // Guardar ubicación del content control
    if ($fieldId && $fieldKey) {
        try {
            $sqlLoc = 'INSERT INTO document_field_locations (field_id, cc_internal_id, cc_tag, original_text)
                       VALUES (?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE
                         cc_internal_id = VALUES(cc_internal_id),
                         original_text  = VALUES(original_text)';
            $stmtLoc = $db->prepare($sqlLoc);
            $stmtLoc->execute([$fieldId, $ccInternalId, $fieldKey, $originalText]);
        } catch (Exception $e) {
            // localización no crítica
        }
    }

    $esNuevo = ($stmt->rowCount() === 1);
    registrarMovimiento('document_fields', $fieldId, $esNuevo ? 'CREAR' : 'EDITAR',
        "Campo «{$fieldKey}» " . ($esNuevo ? 'agregado' : 'actualizado') . " en la plantilla ID {$templateId}");

    echo json_encode(['ok' => true, 'field_id' => $fieldId]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
