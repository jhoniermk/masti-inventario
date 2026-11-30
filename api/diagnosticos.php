<?php
/**
 * API AJAX – Módulo Diagnósticos Técnicos
 * GET  action=detalle&id=N  → JSON del diagnóstico + datos de la entrada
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
    error_log('API diagnosticos error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

function responderDetalle(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo  = getPDO();
    $stmt = $pdo->prepare(
        'SELECT d.id, d.entrada_id, d.diagnostico_tecnico, d.procedimiento,
                d.estado, d.fecha_diagnostico,
                e.codigo, e.ticket_numero, e.tipo, e.marca, e.modelo, e.serial, e.placa,
                e.dependencia, e.quien_entrega, e.cargo, e.contacto,
                e.motivo, e.accesorios, e.fecha_ingreso
         FROM diagnosticos d
         JOIN entradas e ON e.id = d.entrada_id
         WHERE d.id = ?'
    );
    $stmt->execute([$id]);
    $d = $stmt->fetch();

    if (!$d) { responder(['error' => 'Registro no encontrado'], 404); return; }

    $salQ = $pdo->prepare('SELECT id FROM salidas WHERE entrada_id = ?');
    $salQ->execute([$d['entrada_id']]);
    $sal = $salQ->fetch();
    $d['salida_id']    = $sal ? (int)$sal['id'] : null;
    $d['tiene_salida'] = $sal ? true : false;
    $d['ticket_url']   = urlTicketOsTicket($d['ticket_numero']);

    responder($d);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
