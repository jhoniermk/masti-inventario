<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
header('Content-Type: application/json; charset=utf-8');

$templateId = isset($_GET['template_id']) ? (int)$_GET['template_id'] : 0;
if (!$templateId) {
    echo json_encode(['ok' => false, 'error' => 'template_id requerido']);
    exit;
}

try {
    $db = getPDO();

    $sql = 'SELECT df.id, df.field_key, df.label, df.color, df.field_type,
                   df.required, df.default_value, df.validation_rules,
                   df.sort_order,
                   dfl.cc_tag, dfl.cc_internal_id, dfl.original_text
            FROM document_fields df
            LEFT JOIN document_field_locations dfl ON dfl.field_id = df.id
            WHERE df.template_id = ?
            ORDER BY df.sort_order ASC, df.id ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute([$templateId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Normalizar tipos
    foreach ($rows as &$r) {
        $r['id']       = (int)$r['id'];
        $r['required'] = (int)$r['required'];
        $r['sort_order'] = (int)$r['sort_order'];
    }
    unset($r);

    echo json_encode(['ok' => true, 'fields' => $rows]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
