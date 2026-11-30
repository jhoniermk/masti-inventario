<?php
/**
 * Puente AJAX del botón "Enviar a Inventario" de osTicket. Responde siempre
 * en JSON (no redirige a la vista de solicitudes): el agente decide por su
 * cuenta cuándo ir a revisar el inventario.
 *
 * accion=estado   (GET) → estado de la última solicitud del ticket.
 * accion=enviar   (GET) → crea (o reutiliza) una solicitud pendiente.
 * accion=cancelar (GET) → elimina la solicitud pendiente del ticket
 *                          (solo si todavía no fue aprobada).
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

function responderJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function ultimaSolicitud(PDO $pdo, string $ticketNumero): ?array {
    $stmt = $pdo->prepare('SELECT id, estado FROM ticket_solicitudes WHERE ticket_numero = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$ticketNumero]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$pdo          = getPDO();
$accion       = $_GET['accion'] ?? 'enviar';
$ticketNumero = trim($_GET['ticket'] ?? '');

if ($ticketNumero === '' || !ctype_digit($ticketNumero)) {
    responderJson(['error' => 'Ticket inválido'], 400);
}

switch ($accion) {
    case 'estado':
        $sol = ultimaSolicitud($pdo, $ticketNumero);
        responderJson(['estado' => $sol['estado'] ?? 'ninguna']);
        break;

    case 'cancelar':
        $sol = ultimaSolicitud($pdo, $ticketNumero);
        if (!$sol || $sol['estado'] !== 'Pendiente') {
            responderJson(['error' => 'No hay una solicitud pendiente para cancelar'], 409);
        }
        $pdo->prepare('DELETE FROM ticket_solicitudes WHERE id = ?')->execute([$sol['id']]);
        registrarMovimiento('ticket_solicitudes', (int)$sol['id'], 'CANCELAR', "Solicitud del ticket #{$ticketNumero} cancelada por el agente antes de ser aprobada");
        responderJson(['ok' => true, 'estado' => 'ninguna']);
        break;

    case 'enviar':
    default:
        $quienEntrega = trim($_GET['quien_entrega'] ?? '');
        $contacto     = trim($_GET['contacto']      ?? '');
        $asunto       = trim($_GET['motivo']        ?? '');

        if ($quienEntrega === '') {
            responderJson(['error' => 'Datos incompletos'], 400);
        }

        $sol = ultimaSolicitud($pdo, $ticketNumero);
        if ($sol && in_array($sol['estado'], ['Pendiente', 'Aprobada'], true)) {
            responderJson(['ok' => true, 'estado' => $sol['estado'], 'id' => (int)$sol['id']]);
        }

        $ins = $pdo->prepare(
            'INSERT INTO ticket_solicitudes (ticket_numero, ticket_asunto, quien_entrega, contacto, staff_id, staff_nombre)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $ticketNumero,
            $asunto,
            $quienEntrega,
            $contacto !== '' ? $contacto : null,
            $_SESSION['staff_id'] ?? null,
            $_SESSION['usuario']  ?? null,
        ]);
        $id = (int)$pdo->lastInsertId();
        registrarMovimiento('ticket_solicitudes', $id, 'CREAR', "Ticket #{$ticketNumero} enviado a Inventario para revisión");

        responderJson(['ok' => true, 'estado' => 'Pendiente', 'id' => $id]);
        break;
}
