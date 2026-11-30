<?php
/**
 * Encabezado HTML del sistema MASTI
 */
$tituloPagina = $tituloPagina ?? 'MASTI – Inventario de Equipos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>">
    <script>const BASE_URL = '<?= BASE_URL ?>';</script>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/detalle-paneles.css?v=<?= filemtime(__DIR__ . '/../assets/css/detalle-paneles.css') ?>">
    <?php if (!empty($detalleVista)): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/detalles.css?v=<?= filemtime(__DIR__ . '/../assets/css/detalles.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/masti-theme.css?v=<?= filemtime(__DIR__ . '/../assets/css/masti-theme.css') ?>">
</head>
<body class="masti-app <?= !empty($detalleVista) ? 'vista-detalle vista-detalle-' . htmlspecialchars($detalleVista) : '' ?>">
<a class="masti-skip" href="#main-content">Ir al contenido</a>
<div class="wrapper">
