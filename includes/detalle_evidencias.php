<?php
/** Shared photographic evidence for an entry and its diagnosis/exit. */
function entradaEvidenciasDirectorio(int $entradaId): string {
    if ($entradaId < 1) throw new InvalidArgumentException('Entrada inválida.');
    return __DIR__ . '/../storage/entrada_evidencias/' . $entradaId;
}

function entradaEvidenciasLeer(int $entradaId): array {
    $path = entradaEvidenciasDirectorio($entradaId) . '/index.json';
    if (!is_file($path)) return [];
    $file = fopen($path, 'rb');
    if (!$file) throw new RuntimeException('No se pudieron leer las evidencias.');
    try {
        if (!flock($file, LOCK_SH)) throw new RuntimeException('No se pudieron leer las evidencias.');
        $raw = stream_get_contents($file);
        $data = $raw === '' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        return entradaEvidenciasValidarLista($data);
    } finally { fclose($file); }
}

function entradaEvidenciasValidarLista($data): array {
    if (!is_array($data)) throw new RuntimeException('El registro de evidencias no es válido.');
    foreach ($data as $item) {
        if (!is_array($item) || !isset($item['id'], $item['archivo'], $item['etiqueta'])
            || !preg_match('/^[a-f0-9]{32}$/D', $item['id'])
            || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $item['archivo'])
            || !is_string($item['etiqueta'])) {
            throw new RuntimeException('El registro de evidencias no es válido.');
        }
    }
    return array_values($data);
}

function entradaEvidenciasPublicas(int $entradaId, array $items): array {
    return array_map(static fn(array $item): array => [
        'id' => $item['id'],
        'etiqueta' => $item['etiqueta'],
        'src' => BASE_URL . 'api/entrada_evidencias.php?action=imagen&entrada_id=' . $entradaId . '&imagen_id=' . $item['id'],
    ], $items);
}

function renderEntradaEvidencias(int $entradaId): void {
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    $error = '';
    try { $items = entradaEvidenciasPublicas($entradaId, entradaEvidenciasLeer($entradaId)); }
    catch (Throwable $e) { error_log('Evidencias: ' . $e->getMessage()); $items = []; $error = 'No se pudieron cargar las evidencias. Recarga la página.'; }
    $esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $first = $items[0] ?? null;
    ?>
    <section class="detalle-card entrada-evidencias" data-entrada-gallery
             data-entrada-id="<?= $entradaId ?>" data-csrf="<?= $esc($_SESSION['csrf_token']) ?>"
             data-endpoint="<?= $esc(BASE_URL . 'api/entrada_evidencias.php') ?>"
             aria-label="Imágenes del equipo">
        <h2 class="detalle-card-title"><i class="bi bi-image" aria-hidden="true"></i> Imágenes del equipo
            <span class="gallery-count" data-gallery-count><?= count($items) ?> imágenes</span>
        </h2>
        <p class="gallery-description">Evidencias fotográficas del equipo, sus componentes, serial y estado físico.</p>
        <div class="entrada-gallery" data-gallery-content <?= !$items ? 'hidden' : '' ?>>
            <div class="entrada-gallery-main">
                <img data-gallery-main <?= $first ? 'src="' . $esc($first['src']) . '"' : '' ?> alt="<?= $first ? $esc($first['etiqueta']) : '' ?>" <?= !$first ? 'hidden' : '' ?>>
                <button type="button" class="gallery-expand" data-gallery-expand aria-label="Ampliar imagen"><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i></button>
                <button type="button" class="gallery-arrow gallery-prev" data-gallery-prev aria-label="Imagen anterior"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <button type="button" class="gallery-arrow gallery-next" data-gallery-next aria-label="Imagen siguiente"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                <span class="gallery-caption" data-gallery-caption><?= $first ? $esc($first['etiqueta']) : '' ?></span>
                <span class="gallery-position" data-gallery-position><?= $first ? '1 / ' . count($items) : '' ?></span>
            </div>
            <div class="entrada-gallery-thumbs" data-gallery-thumbs></div>
        </div>
        <div class="gallery-empty" data-gallery-empty <?= $items ? 'hidden' : '' ?>>
            <i class="bi bi-images" aria-hidden="true"></i>
            <strong>Aún no hay imágenes del equipo</strong>
            <span>Agrega fotografías del equipo, su serial, accesorios y estado físico.</span>
        </div>
        <div class="gallery-actions">
            <input type="file" data-gallery-input accept="image/jpeg,image/png,image/webp" multiple hidden aria-label="Seleccionar imágenes del equipo">
            <button type="button" class="btn-primary-masti" data-gallery-add><i class="bi bi-plus-circle" aria-hidden="true"></i> Agregar imágenes</button>
            <button type="button" class="btn-outline-masti" data-gallery-view <?= !$items ? 'disabled' : '' ?>><i class="bi bi-eye" aria-hidden="true"></i> Ver imagen</button>
            <button type="button" class="btn-outline-masti" data-gallery-delete <?= !$items ? 'disabled' : '' ?>><i class="bi bi-trash" aria-hidden="true"></i> Eliminar</button>
            <small class="gallery-formats"><i class="bi bi-info-circle" aria-hidden="true"></i> Formatos: JPG, PNG, WEBP · Máx. 10 MB por imagen</small>
        </div>
        <p class="gallery-message" data-gallery-message role="status" aria-live="polite"><?= $esc($error) ?></p>
        <script type="application/json" data-gallery-items><?= json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
    </section>
    <?php
}
