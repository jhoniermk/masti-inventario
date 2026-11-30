<?php
if (!empty($detalleVista)) return;
$moduloActivo = $moduloActivo ?? '';
?>
<nav aria-label="Navegación principal" id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <button type="button" id="sidebarClose" class="d-lg-none" aria-label="Cerrar menú"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        <div class="d-flex align-items-center gap-2">
            <div class="sidebar-logo">
                <img src="<?= BASE_URL ?>assets/img/logo_utch_icono.png" alt="Universidad Tecnológica del Chocó">
            </div>
            <div>
                <div class="fw-bold text-white" style="font-size:.9rem;line-height:1.1">MASTI</div>
                <div class="text-white-50" style="font-size:.68rem">Inventario de Equipos</div>
            </div>
        </div>
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?= BASE_URL ?>index.php" class="<?= $moduloActivo==='inicio'?'active':'' ?>">
                <i class="bi bi-house-door"></i><span>Inicio</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/equipos/index.php" class="<?= $moduloActivo==='equipos'?'active':'' ?>">
                <i class="bi bi-person-badge"></i><span>Equipos de la Oficina</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/entradas/index.php" class="<?= $moduloActivo==='entradas'?'active':'' ?>">
                <i class="bi bi-box-arrow-in-down"></i><span>Entradas por Diagnóstico</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/diagnosticos/index.php" class="<?= $moduloActivo==='diagnosticos'?'active':'' ?>">
                <i class="bi bi-wrench-adjustable"></i><span>Diagnósticos Técnicos</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/salidas/index.php" class="<?= $moduloActivo==='salidas'?'active':'' ?>">
                <i class="bi bi-box-arrow-up-right"></i><span>Salidas por Diagnóstico</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/prestamos/index.php" class="<?= $moduloActivo==='prestamos'?'active':'' ?>">
                <i class="bi bi-arrow-left-right"></i><span>Préstamos</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/insumos/index.php" class="<?= $moduloActivo==='insumos'?'active':'' ?>">
                <i class="bi bi-device-hdd"></i><span>Insumos</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/historial/index.php" class="<?= $moduloActivo==='historial'?'active':'' ?>">
                <i class="bi bi-clock-history"></i><span>Historial de Movimientos</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modulos/plantillas/index.php" class="<?= $moduloActivo==='plantillas'?'active':'' ?>">
                <i class="bi bi-file-earmark-word"></i><span>Plantillas Documentales</span>
            </a>
        </li>
    </ul>
    <div class="sidebar-institution"><strong>Universidad Tecnológica del Chocó</strong>Gestión Informática · MASTI</div>
</nav>
<button id="sidebarBackdrop" type="button" tabindex="-1" aria-label="Cerrar navegación"></button>
