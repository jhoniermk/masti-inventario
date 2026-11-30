<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    match ($action) {
        'detalle' => responderDetalle(),
        default   => responder(['error' => 'Accion no reconocida'], 400),
    };
} catch (Throwable $e) {
    error_log('API prestamos error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

function responderDetalle(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID invalido'], 400); return; }

    $pdo  = getPDO();
    $stmt = $pdo->prepare(
        'SELECT p.id, p.computador_id, p.codigo, p.tipo,
                p.dependencia_origen, p.dependencia_destino,
                p.persona_entrega, p.persona_recibe,
                p.fecha_prestamo, p.fecha_devolucion_prev, p.fecha_devolucion_real,
                p.estado_inicial, p.accesorios, p.observaciones, p.estado,
                c.serial, c.placa, c.tipo AS equipo_tipo, c.marca, c.modelo
         FROM prestamos p
         JOIN computadores c ON c.id = p.computador_id
         WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    $d = $stmt->fetch();

    if (!$d) { responder(['error' => 'Registro no encontrado'], 404); return; }
    responder($d);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
