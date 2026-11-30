<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

if ($id <= 0) { header('Location: ' . BASE_URL . 'modulos/equipos/index.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM computadores WHERE id = ?');
$stmt->execute([$id]);
$eq = $stmt->fetch();

if (!$eq) { header('Location: ' . BASE_URL . 'modulos/equipos/index.php'); exit; }

$evStmt = $pdo->prepare('SELECT * FROM computador_evidencias WHERE computador_id = ? ORDER BY orden ASC, id ASC');
$evStmt->execute([$id]);
$evidencias = $evStmt->fetchAll();

$presQ = $pdo->prepare("SELECT id FROM prestamos WHERE computador_id = ? AND estado = 'Activo'");
$presQ->execute([$id]);
$prestamoActivoId = $presQ->fetchColumn();

// Imágenes para el carrusel: evidencias etiquetadas + imagen principal como respaldo
$imagenes = [];
foreach ($evidencias as $ev) {
    $imagenes[] = ['ruta' => $ev['ruta'], 'etiqueta' => $ev['etiqueta'] ?: 'Evidencia'];
}
if (empty($imagenes) && !empty($eq['imagen']) && file_exists(__DIR__ . '/../../' . $eq['imagen'])) {
    $imagenes[] = ['ruta' => $eq['imagen'], 'etiqueta' => 'Foto principal'];
}
if (empty($imagenes)) {
    $imagenes[] = ['ruta' => 'assets/img/laptop.png', 'etiqueta' => 'Sin foto disponible'];
}

function nv(?string $v): string { return ($v !== null && trim($v) !== '') ? $v : 'Sin especificar'; }

$clMap = ['Bueno'=>'badge-bueno','Regular'=>'badge-regular','Malo'=>'badge-malo',
          'En mantenimiento'=>'badge-mantenimiento','Fuera de servicio'=>'badge-servicio'];
$clEstado = $clMap[$eq['estado']] ?? 'badge-regular';

$tituloPagina = 'Detalle del equipo – MASTI';
$moduloActivo = 'equipos';
$detalleVista = 'equipos';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>

<div class="equipo-breadcrumb">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" aria-label="Inicio"><i class="bi bi-house-door-fill"></i></a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>modulos/equipos/index.php">Inventario de Equipos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Detalle del Equipo</li>
    </ol></nav>
    <span class="equipo-actualizado">Actualizado el <?= date('d/m/Y, H:i', strtotime($eq['actualizado_en'] ?? $eq['fecha_registro'])) ?></span>
</div>
<section class="equipo-hero" aria-label="Resumen del equipo">
    <div class="equipo-hero-media">
        <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="btn-outline-masti equipo-volver"><i class="bi bi-chevron-left"></i> Volver</a>
<div id="carouselEquipo" class="carousel slide" data-bs-ride="false">
                <div class="carousel-inner">
                    <?php foreach ($imagenes as $i => $img): ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <img src="<?= BASE_URL . htmlspecialchars($img['ruta']) ?>" class="d-block w-100 carousel-img" alt="<?= htmlspecialchars($img['etiqueta']) ?>"
                             onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22%3E%3Crect width=%2264%22 height=%2244%22 x=%220%22 y=%224%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3Crect width=%2248%22 height=%2232%22 x=%228%22 y=%229%22 rx=%222%22 fill=%22%2394a3b8%22/%3E%3Crect width=%2280%22 height=%228%22 x=%22-8%22 y=%2248%22 rx=%224%22 fill=%22%23e2e8f0%22/%3E%3C/svg%3E';this.style.objectFit='none';this.style.background='#FAFBFE'">
                        <div class="carousel-caption-masti"><?= htmlspecialchars($img['etiqueta']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($imagenes) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#carouselEquipo" data-bs-slide="prev" aria-label="Imagen anterior">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselEquipo" data-bs-slide="next" aria-label="Imagen siguiente">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
                <div class="carousel-indicators">
                    <?php foreach ($imagenes as $i => $img): ?>
                    <button type="button" data-bs-target="#carouselEquipo" data-bs-slide-to="<?= $i ?>" aria-label="Imagen <?= $i + 1 ?>" class="<?= $i === 0 ? 'active' : '' ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
    </div>
    <div class="equipo-hero-info">
        <div class="equipo-hero-heading">
            <span class="equipo-tipo"><i class="bi <?= $eq['tipo'] === 'Portátil' ? 'bi-laptop' : 'bi-pc-display' ?>"></i> <?= htmlspecialchars($eq['tipo']) ?></span>
            <span class="badge-estado <?= $clEstado ?>"><i class="bi bi-circle-fill" aria-hidden="true"></i> <?= htmlspecialchars($eq['estado']) ?></span>
        </div>
        <h1 class="equipo-nombre"><?= htmlspecialchars($eq['marca'] . ' ' . $eq['modelo']) ?></h1>
        <p class="equipo-identificadores"><span>Placa: <strong><?= htmlspecialchars($eq['placa']) ?></strong></span><span>Serial: <strong><?= htmlspecialchars($eq['serial']) ?></strong></span></p>
<div class="specs-tiles">
            <div class="spec-tile">
                <i class="bi bi-cpu"></i>
                <div class="spec-tile-label">Procesador</div>
                <div class="spec-tile-value"><?= htmlspecialchars(nv($eq['procesador'])) ?></div>
            </div>
            <div class="spec-tile">
                <i class="bi bi-memory"></i>
                <div class="spec-tile-label">RAM</div>
                <div class="spec-tile-value"><?= htmlspecialchars(nv($eq['ram'])) ?></div>
            </div>
            <div class="spec-tile">
                <i class="bi bi-device-hdd"></i>
                <div class="spec-tile-label">Almacenamiento</div>
                <div class="spec-tile-value"><?= htmlspecialchars(nv($eq['almacenamiento'])) ?></div>
            </div>
            <div class="spec-tile">
                <i class="bi bi-windows"></i>
                <div class="spec-tile-label">Sistema Operativo</div>
                <div class="spec-tile-value"><?= htmlspecialchars(nv($eq['sistema_operativo'])) ?></div>
            </div>
        </div>
</div></section>
<div class="equipo-secciones">
<!-- Identificación del equipo -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-upc-scan"></i> Identificación del equipo</h2>
            <div class="detalle-grid">
                <div class="detalle-campo"><i class="bi bi-pc-display"></i><span class="dc-label">Tipo de equipo:</span><span class="dc-valor"><?= htmlspecialchars($eq['tipo']) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-building"></i><span class="dc-label">Marca:</span><span class="dc-valor"><?= htmlspecialchars($eq['marca']) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-laptop"></i><span class="dc-label">Modelo:</span><span class="dc-valor"><?= htmlspecialchars($eq['modelo']) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-upc-scan"></i><span class="dc-label">Serial:</span><span class="dc-valor"><?= htmlspecialchars($eq['serial']) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-tag"></i><span class="dc-label">No. de placa:</span><span class="dc-valor"><?= htmlspecialchars($eq['placa']) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-calendar3"></i><span class="dc-label">Fecha de registro:</span><span class="dc-valor"><?= date('d/m/Y H:i', strtotime($eq['fecha_registro'])) ?></span></div>
            </div>
        </div>

        <!-- Especificaciones técnicas -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-cpu"></i> Especificaciones técnicas</h2>
            <div class="detalle-grid especificaciones-grid">
                <div class="detalle-campo"><i class="bi bi-cpu"></i><span class="dc-label">Procesador:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['procesador'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-memory"></i><span class="dc-label">Memoria RAM:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['ram'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-gpu-card"></i><span class="dc-label">Gráficos:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['graficos'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-device-hdd"></i><span class="dc-label">Almacenamiento:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['almacenamiento'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-display"></i><span class="dc-label">Pantalla:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['pantalla'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-wifi"></i><span class="dc-label">Conectividad:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['conectividad'])) ?></span></div>
            </div>
        </div>

        <!-- Sistema y software -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-windows"></i> Sistema y software</h2>
            <div class="detalle-grid">
                <div class="detalle-campo"><i class="bi bi-gear"></i><span class="dc-label">Sistema operativo:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['sistema_operativo'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-code-slash"></i><span class="dc-label">Versión:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['so_version'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-shield-check"></i><span class="dc-label">Licencia:</span><span class="dc-valor"><?= htmlspecialchars(nv($eq['licencia'])) ?></span></div>
            </div>
        </div>

        <!-- Estado y mantenimiento -->
        <div class="detalle-card">
            <h2 class="detalle-card-title"><i class="bi bi-activity"></i> Estado y mantenimiento</h2>
            <div class="detalle-grid">
                <div class="detalle-campo">
                    <i class="bi bi-activity"></i><span class="dc-label">Estado actual:</span>
                    <span class="dc-valor"><span class="badge-estado <?= $clEstado ?>"><?= htmlspecialchars($eq['estado']) ?></span></span>
                </div>
                <div class="detalle-campo"><i class="bi bi-calendar3"></i><span class="dc-label">Último registro:</span><span class="dc-valor"><?= date('d/m/Y H:i', strtotime($eq['actualizado_en'] ?? $eq['fecha_registro'])) ?></span></div>
                <div class="detalle-campo"><i class="bi bi-file-earmark-text"></i><span class="dc-label">Observación:</span><span class="dc-valor"><?= nl2br(htmlspecialchars(nv($eq['observaciones']))) ?></span></div>
            <div class="detalle-campo"><i class="bi <?= $prestamoActivoId ? 'bi-lock' : 'bi-unlock' ?>"></i><span class="dc-label">Disponibilidad:</span><span class="dc-valor"><?= $prestamoActivoId ? 'Prestado actualmente' : 'Disponible' ?></span></div>
            </div>
        </div>
</div>
<section class="detalle-card equipo-evidencias" aria-labelledby="evidencias-titulo">
    <div class="equipo-evidencias-intro">
        <h2 id="evidencias-titulo"><i class="bi bi-camera-fill"></i> Evidencias del equipo</h2>
        <p>Imágenes del equipo, etiquetas y estado físico.</p>
    </div>
    <?php if ($evidencias): ?>
    <div class="evidencias-grid">
        <?php foreach ($evidencias as $ev): ?>
        <button type="button" class="evidencia-item" data-gallery-src="<?= BASE_URL . htmlspecialchars($ev['ruta']) ?>" data-gallery-label="<?= htmlspecialchars($ev['etiqueta'] ?: 'Evidencia') ?>" aria-label="Ampliar: <?= htmlspecialchars($ev['etiqueta'] ?: 'Evidencia') ?>">
            <img src="<?= BASE_URL . htmlspecialchars($ev['ruta']) ?>" alt="<?= htmlspecialchars($ev['etiqueta'] ?: 'Evidencia') ?>" loading="lazy">
            <span class="evidencia-etiqueta"><?= htmlspecialchars($ev['etiqueta'] ?: 'Sin etiqueta') ?></span>
        </button>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="detalle-empty"><i class="bi bi-images"></i> Este equipo aún no tiene evidencias fotográficas registradas.</p>
    <?php endif; ?>
</section>
<!-- Botones de acción -->
        <div class="detalle-acciones">
            <?php if ($prestamoActivoId): ?>
            <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="btn-outline-masti" title="Este equipo ya tiene un préstamo activo">
                <i class="bi bi-lock"></i> Equipo prestado actualmente
            </a>
            <?php else: ?>
            <a href="<?= BASE_URL ?>modulos/prestamos/crear.php?computador_id=<?= $eq['id'] ?>" class="btn-primary-masti">
                <i class="bi bi-box-arrow-right"></i> Prestar equipo
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>modulos/equipos/editar.php?id=<?= $eq['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-pencil-square"></i> Editar equipo
            </a>
            <button type="button" class="btn-outline-masti" onclick="window.print()">
                <i class="bi bi-file-earmark-text"></i> Generar reporte
            </button>
            <a href="<?= BASE_URL ?>modulos/historial/index.php?tabla_origen=computadores&registro_id=<?= $eq['id'] ?>" class="btn-outline-masti">
                <i class="bi bi-clock-history"></i> Historial de movimientos
            </a>
        </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
