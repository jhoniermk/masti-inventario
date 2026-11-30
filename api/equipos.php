<?php
/**
 * API AJAX para el módulo Equipos de la Oficina
 * Acepta: GET action=detalle, GET action=lista
 *         POST action=crear
 *         POST action=editar
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    match ($action) {
        'detalle' => responderDetalle(),
        'crear'   => responderCrear(),
        'editar'  => responderEditar(),
        'lista'   => responderLista(),
        default   => responder(['error' => 'Acción no reconocida'], 400),
    };
} catch (Throwable $e) {
    error_log('API equipos error: ' . $e->getMessage());
    responder(['error' => 'Error interno del servidor'], 500);
}

// ── GET: detalle de un equipo ─────────────────
function responderDetalle(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $pdo  = getPDO();
    $stmt = $pdo->prepare(
        'SELECT id, tipo, marca, modelo, serial, placa, procesador, ram,
                almacenamiento, graficos, pantalla, conectividad,
                sistema_operativo, so_version, licencia,
                estado, observaciones, fecha_registro, imagen
         FROM computadores WHERE id = ?'
    );
    $stmt->execute([$id]);
    $eq = $stmt->fetch();

    if (!$eq) { responder(['error' => 'Equipo no encontrado'], 404); return; }

    $presQ = $pdo->prepare('SELECT id FROM prestamos WHERE computador_id = ? AND estado = ?');
    $presQ->execute([$eq['id'], 'Activo']);
    $pres = $presQ->fetch();
    $eq['prestamo_activo_id'] = $pres ? (int)$pres['id'] : null;
    $eq['tiene_prestamo']     = $pres ? true : false;

    $evQ = $pdo->prepare('SELECT id, ruta, etiqueta, orden FROM computador_evidencias WHERE computador_id = ? ORDER BY orden ASC, id ASC');
    $evQ->execute([$eq['id']]);
    $eq['evidencias'] = $evQ->fetchAll();

    responder($eq);
}

// ── POST: crear equipo ────────────────────────
function responderCrear(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { responder(['error' => 'Método no permitido'], 405); return; }

    // CSRF
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 403);
        return;
    }

    $campos = validarCamposEquipo($_POST);
    if (!$campos['ok']) { responder(['error' => $campos['mensaje']], 422); return; }

    $d = $campos['datos'];
    $pdo = getPDO();

    // Verificar duplicados
    $dup = $pdo->prepare('SELECT id FROM computadores WHERE serial=? OR placa=?');
    $dup->execute([$d['serial'], $d['placa']]);
    if ($dup->fetch()) {
        responder(['error' => 'Ya existe un computador con ese serial o placa.'], 409);
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO computadores (tipo, marca, modelo, serial, placa, procesador, ram, almacenamiento,
         graficos, pantalla, conectividad, sistema_operativo, so_version, licencia, estado, observaciones)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $d['tipo'], $d['marca'], $d['modelo'], $d['serial'], $d['placa'],
        $d['procesador'], $d['ram'], $d['almacenamiento'],
        $d['graficos'], $d['pantalla'], $d['conectividad'],
        $d['sistema_operativo'], $d['so_version'], $d['licencia'],
        $d['estado'], $d['observaciones'],
    ]);

    $nuevoId = (int)$pdo->lastInsertId();
    registrarMovimiento('computadores', $nuevoId, 'CREAR', "Equipo {$d['marca']} {$d['modelo']} – placa {$d['placa']}");
    responder(['ok' => true, 'id' => $nuevoId]);
}

// ── POST: editar equipo ───────────────────────
function responderEditar(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { responder(['error' => 'Método no permitido'], 405); return; }

    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 403);
        return;
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) { responder(['error' => 'ID inválido'], 400); return; }

    $campos = validarCamposEquipo($_POST);
    if (!$campos['ok']) { responder(['error' => $campos['mensaje']], 422); return; }

    $d   = $campos['datos'];
    $pdo = getPDO();

    // Verificar que el equipo exista
    $existe = $pdo->prepare('SELECT id FROM computadores WHERE id=?');
    $existe->execute([$id]);
    if (!$existe->fetch()) { responder(['error' => 'Equipo no encontrado'], 404); return; }

    // Duplicados (excluir el propio registro)
    $dup = $pdo->prepare('SELECT id FROM computadores WHERE (serial=? OR placa=?) AND id<>?');
    $dup->execute([$d['serial'], $d['placa'], $id]);
    if ($dup->fetch()) {
        responder(['error' => 'Ya existe otro computador con ese serial o placa.'], 409);
        return;
    }

    $stmt = $pdo->prepare(
        'UPDATE computadores SET tipo=?, marca=?, modelo=?, serial=?, placa=?,
         procesador=?, ram=?, almacenamiento=?, graficos=?, pantalla=?, conectividad=?,
         sistema_operativo=?, so_version=?, licencia=?, estado=?, observaciones=?
         WHERE id=?'
    );
    $stmt->execute([
        $d['tipo'], $d['marca'], $d['modelo'], $d['serial'], $d['placa'],
        $d['procesador'], $d['ram'], $d['almacenamiento'],
        $d['graficos'], $d['pantalla'], $d['conectividad'],
        $d['sistema_operativo'], $d['so_version'], $d['licencia'],
        $d['estado'], $d['observaciones'],
        $id,
    ]);

    registrarMovimiento('computadores', $id, 'EDITAR', "Equipo actualizado – placa {$d['placa']}");
    responder(['ok' => true]);
}

// ── GET: lista paginada (uso futuro) ──────────
function responderLista(): void {
    $pdo   = getPDO();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM computadores')->fetchColumn();
    $rows  = $pdo->query('SELECT id, tipo, marca, modelo, serial, placa, estado FROM computadores ORDER BY id DESC LIMIT 100')->fetchAll();
    responder(['total' => $total, 'equipos' => $rows]);
}

// ── Validar campos comunes ─────────────────────
function validarCamposEquipo(array $p): array {
    $tiposValidos   = ['Torre','Portátil','Todo en Uno'];
    $estadosValidos = ['Bueno','Regular','Malo','En mantenimiento','Fuera de servicio'];
    $placaRegex     = '/^118-[0-9]{5}$/';

    $tipo           = trim($p['tipo']          ?? '');
    $marca          = trim($p['marca']         ?? '');
    $modelo         = trim($p['modelo']        ?? '');
    $serial         = trim($p['serial']        ?? '');
    $placaRaw       = trim($p['placa']         ?? '');
    // El formulario envía solo 5 dígitos; construimos la placa completa
    $placa          = str_starts_with($placaRaw, '118-') ? $placaRaw : '118-' . $placaRaw;
    $procesador     = trim($p['procesador']    ?? '');
    $ram            = trim($p['ram']           ?? '');
    $almacenamiento = trim($p['almacenamiento']?? '');
    $graficos         = trim($p['graficos']           ?? '');
    $pantalla         = trim($p['pantalla']           ?? '');
    $conectividad     = trim($p['conectividad']       ?? '');
    $sistemaOperativo = trim($p['sistema_operativo']  ?? '');
    $soVersion        = trim($p['so_version']         ?? '');
    $licencia         = trim($p['licencia']           ?? '');
    $estado         = trim($p['estado']        ?? '');
    $observaciones  = trim($p['observaciones'] ?? '');

    if (!in_array($tipo,   $tiposValidos, true))   return ['ok'=>false,'mensaje'=>'Tipo de computador inválido.'];
    if ($marca       === '') return ['ok'=>false,'mensaje'=>'La marca es obligatoria.'];
    if ($modelo      === '') return ['ok'=>false,'mensaje'=>'El modelo es obligatorio.'];
    if ($serial      === '') return ['ok'=>false,'mensaje'=>'El serial es obligatorio.'];
    if (!preg_match($placaRegex, $placa))           return ['ok'=>false,'mensaje'=>'El número de placa debe tener el formato 118-00000.'];
    if ($procesador  === '') return ['ok'=>false,'mensaje'=>'El procesador es obligatorio.'];
    if ($ram         === '') return ['ok'=>false,'mensaje'=>'La memoria RAM es obligatoria.'];
    if ($almacenamiento === '') return ['ok'=>false,'mensaje'=>'El almacenamiento es obligatorio.'];
    if (!in_array($estado, $estadosValidos, true))  return ['ok'=>false,'mensaje'=>'Estado inválido.'];

    return ['ok'=>true,'datos'=>[
        'tipo'=>$tipo,'marca'=>$marca,'modelo'=>$modelo,'serial'=>$serial,'placa'=>$placa,
        'procesador'=>$procesador,'ram'=>$ram,'almacenamiento'=>$almacenamiento,
        'graficos'=>$graficos,'pantalla'=>$pantalla,'conectividad'=>$conectividad,
        'sistema_operativo'=>$sistemaOperativo,'so_version'=>$soVersion,'licencia'=>$licencia,
        'estado'=>$estado,'observaciones'=>$observaciones,
    ]];
}

function validarCSRF(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
