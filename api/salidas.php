<?php
/**
 * API AJAX – Módulo Salidas por Diagnóstico
 * GET  action=detalle&id=N  → JSON de la salida + datos de la entrada
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    match ($action) {
        'detalle' => responderDetalle(),
        default   => responder(['error' => 'Acción no reconocida'], 400),
    };
} catch (Throwable $e) {
    error_log('API salidas error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

function responderDetalle(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo  = getPDO();
    $stmt = $pdo->prepare(
        'SELECT s.id, s.entrada_id, s.dependencia_destino, s.persona_recibe,
                s.cargo_recibe, s.fecha_salida, s.diagnostico_rel,
                s.accesorios_entregados, s.observaciones, s.estado,
                e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa,
                e.dependencia, e.quien_entrega, e.fecha_ingreso
         FROM salidas s
         JOIN entradas e ON e.id = s.entrada_id
         WHERE s.id = ?'
    );
    $stmt->execute([$id]);
    $d = $stmt->fetch();

    if (!$d) { responder(['error' => 'Registro no encontrado'], 404); return; }
    $d['ticket_url'] = urlTicketOsTicket($d['ticket_numero']);
    responder($d);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
