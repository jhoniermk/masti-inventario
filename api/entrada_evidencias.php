<?php
/** Authenticated entry evidence upload, removal and image delivery. */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/detalle_evidencias.php';

function evidenciaRespuesta(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = (string)($_GET['action'] ?? $_POST['action'] ?? 'lista');
if (!in_array($action, ['lista', 'imagen', 'agregar', 'eliminar'], true)) evidenciaRespuesta(['error' => 'Acción no reconocida.'], 400);
$mutation = in_array($action, ['agregar', 'eliminar'], true);
if (($mutation && $method !== 'POST') || (!$mutation && $method !== 'GET')) {
    header('Allow: ' . ($mutation ? 'POST' : 'GET'));
    evidenciaRespuesta(['error' => 'Método no permitido.'], 405);
}
if ($mutation && (empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token'] ?? null)
    || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))) {
    evidenciaRespuesta(['error' => 'Token de seguridad inválido. Recarga la página.'], 403);
}
$entradaId = filter_var($mutation ? ($_POST['entrada_id'] ?? null) : ($_GET['entrada_id'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$entradaId) evidenciaRespuesta(['error' => 'Entrada inválida.'], 400);

try {
    $stmt = getPDO()->prepare('SELECT id FROM entradas WHERE id = ?');
    $stmt->execute([$entradaId]);
    if (!$stmt->fetchColumn()) evidenciaRespuesta(['error' => 'Entrada no encontrada.'], 404);

    if ($action === 'lista') evidenciaRespuesta(['ok' => true, 'imagenes' => entradaEvidenciasPublicas($entradaId, entradaEvidenciasLeer($entradaId))]);
    if ($action === 'imagen') {
        $imageId = (string)($_GET['imagen_id'] ?? '');
        $found = null;
        foreach (entradaEvidenciasLeer($entradaId) as $item) if (hash_equals($item['id'], $imageId)) { $found = $item; break; }
        if (!$found) evidenciaRespuesta(['error' => 'Imagen no encontrada.'], 404);
        $path = entradaEvidenciasDirectorio($entradaId) . '/' . $found['archivo'];
        if (!is_file($path)) evidenciaRespuesta(['error' => 'Imagen no encontrada.'], 404);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) evidenciaRespuesta(['error' => 'Imagen no válida.'], 404);
        session_write_close();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . $found['archivo'] . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        readfile($path);
        exit;
    }

    $upload = null;
    if ($action === 'agregar') {
        $upload = $_FILES['imagen'] ?? null;
        if (!$upload || is_array($upload['error'] ?? null) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            evidenciaRespuesta(['error' => 'No se recibió la imagen. Verifica el tamaño permitido por el servidor.'], 422);
        }
        if (!is_uploaded_file($upload['tmp_name']) || $upload['size'] < 1 || $upload['size'] > 10 * 1024 * 1024) {
            evidenciaRespuesta(['error' => 'Cada imagen debe pesar como máximo 10 MB.'], 422);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime]) || !@getimagesize($upload['tmp_name'])) {
            evidenciaRespuesta(['error' => 'Solo se permiten imágenes JPG, PNG o WEBP válidas.'], 422);
        }
    }

    $dir = entradaEvidenciasDirectorio($entradaId);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new RuntimeException('No se pudo crear el directorio de evidencias.');
    // Deny direct HTTP access: photographs are delivered through the authenticated endpoint.
    $protection = dirname($dir) . '/.htaccess';
    if (!is_file($protection) && file_put_contents($protection, "Require all denied\n", LOCK_EX) === false) throw new RuntimeException('No se pudo proteger el directorio.');
    $file = fopen($dir . '/index.json', 'c+b');
    if (!$file) throw new RuntimeException('No se pudo abrir el registro de evidencias.');
    $createdPath = null;
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('No se pudo bloquear el registro de evidencias.');
        $raw = stream_get_contents($file);
        $items = $raw === '' ? [] : entradaEvidenciasValidarLista(json_decode($raw, true, 512, JSON_THROW_ON_ERROR));
        if ($action === 'agregar') {
            if (count($items) >= 50) evidenciaRespuesta(['error' => 'Esta entrada ya tiene 50 imágenes.'], 422);
            $newId = bin2hex(random_bytes(16));
            $name = $newId . '.' . $extensions[$mime];
            $label = trim((string)($_POST['etiqueta'] ?? pathinfo($upload['name'], PATHINFO_FILENAME)));
            $label = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $label) ?: 'Evidencia del equipo', 0, 100);
            $createdPath = $dir . '/' . $name;
            if (!move_uploaded_file($upload['tmp_name'], $createdPath)) throw new RuntimeException('No se pudo guardar la imagen.');
            $items[] = ['id' => $newId, 'archivo' => $name, 'etiqueta' => $label, 'fecha' => date(DATE_ATOM)];
        } else {
            $imageId = (string)($_POST['imagen_id'] ?? '');
            $removed = null;
            foreach ($items as $i => $item) if (hash_equals($item['id'], $imageId)) { $removed = $item; unset($items[$i]); break; }
            if (!$removed) evidenciaRespuesta(['error' => 'Imagen no encontrada.'], 404);
            $items = array_values($items);
        }
        $json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        rewind($file);
        if (fwrite($file, $json) !== strlen($json) || !ftruncate($file, strlen($json)) || !fflush($file)) {
            // Retain the original metadata if persistence fails.
            rewind($file); fwrite($file, $raw); ftruncate($file, strlen($raw)); fflush($file);
            throw new RuntimeException('No se pudo actualizar el registro de evidencias.');
        }
        $createdPath = null;
        if (isset($removed) && is_file($dir . '/' . $removed['archivo'])) {
            if (!unlink($dir . '/' . $removed['archivo'])) error_log('No se pudo retirar archivo de evidencia: ' . $removed['id']);
        }
    } catch (Throwable $e) {
        if ($createdPath && is_file($createdPath)) unlink($createdPath);
        throw $e;
    } finally { fclose($file); }
    evidenciaRespuesta(['ok' => true, 'imagenes' => entradaEvidenciasPublicas($entradaId, $items)]);
} catch (Throwable $e) {
    error_log('API evidencias entrada: ' . $e->getMessage());
    evidenciaRespuesta(['error' => 'No se pudo completar la operación con las evidencias.'], 500);
}
