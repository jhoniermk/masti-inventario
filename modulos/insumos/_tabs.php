<?php
/** Pestañas del módulo Insumos. Espera $tabActiva = 'discos' | 'usos' | 'memorias' | 'usos_memoria'. */
$tabActiva = $tabActiva ?? 'discos';
?>
<div class="insumos-tabs d-flex gap-2 mb-3 flex-wrap">
    <a href="<?= BASE_URL ?>modulos/insumos/index.php"
       class="<?= $tabActiva === 'discos' ? 'btn-primary-masti' : 'btn-outline-masti' ?>">
        <i class="bi bi-device-hdd"></i> Discos registrados
    </a>
    <a href="<?= BASE_URL ?>modulos/insumos/usos.php"
       class="<?= $tabActiva === 'usos' ? 'btn-primary-masti' : 'btn-outline-masti' ?>">
        <i class="bi bi-clipboard2-check"></i> Discos usados en diagnósticos
    </a>
    <a href="<?= BASE_URL ?>modulos/insumos/memorias.php"
       class="<?= $tabActiva === 'memorias' ? 'btn-primary-masti' : 'btn-outline-masti' ?>">
        <i class="bi bi-memory"></i> Memorias RAM
    </a>
    <a href="<?= BASE_URL ?>modulos/insumos/usos_memoria.php"
       class="<?= $tabActiva === 'usos_memoria' ? 'btn-primary-masti' : 'btn-outline-masti' ?>">
        <i class="bi bi-clipboard2-check"></i> RAMs usadas en diagnósticos
    </a>
</div>
