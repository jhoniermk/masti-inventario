<?php
/** Encabezado de las fichas de detalle; conserva la identidad institucional del inventario. */
$detalleTitulos = ['equipos' => 'Detalle del Equipo', 'entradas' => 'Detalle de la Entrada', 'diagnosticos' => 'Detalle del Diagnóstico', 'salidas' => 'Detalle de la Salida', 'historial' => 'Detalle del Movimiento'];
?>
<div class="main-wrapper">
<header class="detalle-topbar">
    <a class="detalle-marca" href="<?= BASE_URL ?>index.php" aria-label="MASTI, inicio">
        <img src="<?= BASE_URL ?>assets/img/logo_utch_icono.png" alt="Universidad Tecnológica del Chocó">
        <span><strong>MASTI</strong><small>Inventario de Equipos</small></span>
    </a>
    <div class="detalle-topbar-titulo">
        <?php if ($detalleVista === 'equipos'): ?>
        <i class="bi bi-laptop" aria-hidden="true"></i><span><strong>Detalle del Equipo</strong><small>Información completa, especificaciones y evidencias del equipo.</small></span>
        <?php else: ?><span>Inventario y Mesa de Ayuda</span><?php endif; ?>
    </div>
    <div class="detalle-topbar-acciones">
        <a href="<?= BASE_URL ?>modulos/historial/index.php" aria-label="Historial de movimientos" title="Historial de movimientos"><i class="bi bi-clock-history"></i></a>
        <div class="dropdown">
            <button type="button" class="detalle-usuario" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menú de usuario">
                <span><?= htmlspecialchars(mb_strtoupper(mb_substr($topbarUsuario, 0, 1))) ?></span><i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end user-menu-dropdown">
                <li class="px-3 py-2"><strong><?= htmlspecialchars($topbarUsuario) ?></strong><br><small><?= htmlspecialchars($topbarDependencia) ?></small></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>modulos/perfil/cargo.php"><i class="bi bi-person-badge me-2"></i>Mi cargo</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>index.php"><i class="bi bi-house me-2"></i>Inicio del inventario</a></li>
                <li><a class="dropdown-item" href="/osticket/scp/"><i class="bi bi-box-arrow-left me-2"></i>Volver a osTicket</a></li>
            </ul>
        </div>
    </div>
</header>
<div class="main-content" id="main-content" tabindex="-1">
