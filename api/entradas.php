<?php
/**
 * API AJAX para el módulo Entradas por Diagnóstico
 * GET  action=detalle&id=N   → JSON del ingreso
 * GET  action=lista           → lista resumida
 * POST action=enviar_diagnostico (id, csrf_token) → crea el diagnóstico (Pendiente) de la entrada
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    match ($action) {
        'detalle' => responderDetalle(),
        'lista'   => responderLista(),
        'enviar_diagnostico' => enviarADiagnostico(),
        default   => responder(['error' => 'Acción no reconocida'], 400),
    };
} catch (Throwable $e) {
    error_log('API entradas error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

function responderDetalle(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo  = getPDO();
    $stmt = $pdo->prepare(
        'SELECT id, codigo, ticket_numero, tipo, marca, modelo, serial, placa,
                dependencia, quien_entrega, cargo, contacto,
                motivo, accesorios, observaciones, estado, fecha_ingreso
         FROM entradas WHERE id = ?'
    );
    $stmt->execute([$id]);
    $e = $stmt->fetch();

    if (!$e) { responder(['error' => 'Registro no encontrado'], 404); return; }

    // Verificar si existe un diagnóstico para esta entrada
    $diagQ = $pdo->prepare('SELECT id FROM diagnosticos WHERE entrada_id = ?');
    $diagQ->execute([$e['id']]);
    $diag = $diagQ->fetch();
    $e['diagnostico_id']    = $diag ? (int)$diag['id'] : null;
    $e['tiene_diagnostico'] = $diag ? true : false;
    $e['ticket_url']        = urlTicketOsTicket($e['ticket_numero']);

    responder($e);
}

function responderLista(): void {
    $pdo  = getPDO();
    $rows = $pdo->query(
        'SELECT id, codigo, tipo, marca, modelo, serial, placa, dependencia, quien_entrega, estado, fecha_ingreso
         FROM entradas ORDER BY id DESC LIMIT 100'
    )->fetchAll();
    responder(['total' => count($rows), 'entradas' => $rows]);
}

function enviarADiagnostico(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { responder(['error' => 'Método no permitido'], 405); return; }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 403); return;
    }
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo = getPDO();
    $q = $pdo->prepare('SELECT id, codigo FROM entradas WHERE id = ?');
    $q->execute([$id]);
    $en = $q->fetch();
    if (!$en) { responder(['error' => 'Entrada no encontrada'], 404); return; }

    $ex = $pdo->prepare('SELECT id FROM diagnosticos WHERE entrada_id = ?');
    $ex->execute([$id]);
    $existente = $ex->fetchColumn();
    if ($existente) {
        responder(['ok' => true, 'ya_existia' => true, 'diagnostico_id' => (int)$existente, 'codigo' => $en['codigo']]);
        return;
    }

    $pdo->prepare("INSERT INTO diagnosticos (entrada_id, estado) VALUES (?, 'Pendiente')")->execute([$id]);
    $nuevoId = (int)$pdo->lastInsertId();
    registrarMovimiento('diagnosticos', $nuevoId, 'CREAR', "Diagnóstico creado al enviar la entrada {$en['codigo']} desde Entradas por Diagnóstico");
    responder(['ok' => true, 'ya_existia' => false, 'diagnostico_id' => $nuevoId, 'codigo' => $en['codigo']]);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
