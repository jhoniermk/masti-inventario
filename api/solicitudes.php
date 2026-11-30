<?php
/**
 * API AJAX para solicitudes de tickets (osTicket → Entradas por Diagnóstico)
 * POST action=rechazar (id, motivo, csrf_token) → marca la solicitud como Rechazada
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    match ($action) {
        'rechazar' => rechazarSolicitud(),
        default    => responder(['error' => 'Acción no reconocida'], 400),
    };
} catch (Throwable $e) {
    error_log('API solicitudes error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

function rechazarSolicitud(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { responder(['error' => 'Método no permitido'], 405); return; }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 403); return;
    }
    $id     = (int)($_POST['id'] ?? 0);
    $motivo = trim((string)($_POST['motivo'] ?? ''));
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo = getPDO();
    $q = $pdo->prepare("SELECT id, ticket_numero, estado FROM ticket_solicitudes WHERE id = ?");
    $q->execute([$id]);
    $sol = $q->fetch();
    if (!$sol) { responder(['error' => 'Solicitud no encontrada'], 404); return; }
    if ($sol['estado'] !== 'Pendiente') { responder(['error' => 'Esta solicitud ya fue resuelta'], 409); return; }

    $pdo->prepare("UPDATE ticket_solicitudes SET estado = 'Rechazada', motivo_rechazo = ? WHERE id = ?")
        ->execute([$motivo !== '' ? $motivo : null, $id]);
    registrarMovimiento('ticket_solicitudes', $id, 'RECHAZAR', "Solicitud del ticket #{$sol['ticket_numero']} rechazada" . ($motivo !== '' ? ": {$motivo}" : ''));

    responder(['ok' => true]);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
