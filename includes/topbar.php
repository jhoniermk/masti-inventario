<?php
$topbarUsuario    = $topbarUsuario    ?? ($_SESSION['usuario'] ?? 'Administrador');
$topbarDependencia= $topbarDependencia?? ($_SESSION['dependencia'] ?? 'Gestión Informática');
?>
<?php if (!empty($detalleVista)) { include __DIR__ . '/detalle_topbar.php'; return; } ?>
<!-- TOPBAR -->
<div class="main-wrapper">
<header class="topbar">
    <button type="button" id="sidebarToggle" aria-label="Abrir menú de navegación" aria-controls="sidebar" aria-expanded="false" class="d-lg-none border-0 bg-transparent me-2" style="font-size:1.3rem;color:#6B7B8D">
        <i class="bi bi-list"></i>
    </button>

    <div class="topbar-context"><strong>Inventario y Mesa de Ayuda</strong><small>Universidad Tecnológica del Chocó</small></div>
    <div class="topbar-search">
        <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
            <input type="text" class="form-control" placeholder="Buscar en el sistema..."
                   aria-label="Buscar en el sistema" id="globalSearch" autocomplete="off">
        </div>
    </div>

    <div class="topbar-actions">
        <a class="btn-notif" href="<?= BASE_URL ?>modulos/historial/index.php" aria-label="Historial de movimientos" title="Historial de movimientos"><i class="bi bi-clock-history" aria-hidden="true"></i></a>
        <div class="dropdown">
            <button type="button" class="user-menu-btn" aria-label="Menú de usuario" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($topbarUsuario, 0, 1))) ?></div>
                <div class="text-start">
                    <div class="user-menu-name"><?= htmlspecialchars($topbarUsuario) ?></div>
                    <div class="user-menu-dept"><?= htmlspecialchars($topbarDependencia) ?></div>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end user-menu-dropdown">
                <li>
                    <div class="user-menu-header">
                        <div class="user-menu-header-name"><?= htmlspecialchars($topbarUsuario) ?></div>
                        <div class="user-menu-header-dept"><?= htmlspecialchars($topbarDependencia) ?></div>
                    </div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item user-menu-item" href="<?= BASE_URL ?>modulos/perfil/cargo.php"><i class="bi bi-person-badge"></i>Mi cargo</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item user-menu-item" href="/osticket/scp/" id="volverOsticket"><i class="bi bi-box-arrow-left"></i>Volver a osTicket</a></li>
            </ul>
        </div>
    </div>
</header>
<div class="main-content" id="main-content" tabindex="-1">
