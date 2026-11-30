<?php
/** Campos del formulario de memorias RAM. Espera $v (valores) y $textoBoton. */
$marcasSugeridas = ['Kingston','Corsair','Samsung','Crucial','G.Skill','HyperX','Micron','SK Hynix',
                    'Team Group','Patriot','ADATA','Transcend','Apacer','PNY','GeIL'];
?>
<form method="POST" action="" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="f_tipo_ddr">Tipo DDR <span class="text-danger">*</span></label>
            <select name="tipo_ddr" id="f_tipo_ddr" class="form-select" required>
                <option value="">Seleccione el tipo</option>
                <?php foreach (['DDR3','DDR4','DDR5'] as $t): ?>
                <option value="<?= $t ?>" <?= ($v['tipo_ddr'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_marca">Marca <span class="text-danger">*</span></label>
            <input type="text" name="marca" id="f_marca" class="form-control" list="lista-marcas-ram"
                   maxlength="100" required placeholder="Ej: Kingston"
                   value="<?= htmlspecialchars($v['marca'] ?? '') ?>">
            <datalist id="lista-marcas-ram">
                <?php foreach ($marcasSugeridas as $m): ?><option value="<?= $m ?>"><?php endforeach; ?>
            </datalist>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_modelo">Modelo <span class="text-danger">*</span></label>
            <input type="text" name="modelo" id="f_modelo" class="form-control"
                   maxlength="150" required placeholder="Ej: ValueRAM KVR26N19S8/8"
                   value="<?= htmlspecialchars($v['modelo'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_capacidad">Capacidad (GB) <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="number" name="capacidad_gb" id="f_capacidad" class="form-control"
                       min="1" max="256" step="1" required placeholder="Ej: 8"
                       value="<?= htmlspecialchars($v['capacidad_gb'] ?? '') ?>">
                <span class="input-group-text">GB</span>
            </div>
            <div class="form-text">Valores típicos: 2, 4, 8, 16, 32, 64 GB</div>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="f_serial">Serial <span class="text-danger">*</span></label>
            <input type="text" name="serial" id="f_serial" class="form-control"
                   maxlength="100" required placeholder="Ej: 0F3A8B2C9D"
                   style="font-family:monospace"
                   value="<?= htmlspecialchars($v['serial'] ?? '') ?>">
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <a href="<?= BASE_URL ?>modulos/insumos/memorias.php" class="btn-outline-masti">
            <i class="bi bi-x"></i> Cancelar
        </a>
        <button type="submit" class="btn-primary-masti">
            <i class="bi bi-floppy"></i> <?= htmlspecialchars($textoBoton) ?>
        </button>
    </div>
</form>
