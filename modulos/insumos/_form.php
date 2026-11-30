<?php
/** Campos del formulario de insumos. Espera $v (valores) y $textoBoton. */
$marcasSugeridas = ['Samsung','Kingston','Western Digital','Seagate','Crucial','Toshiba','Intel','ADATA',
                    'SanDisk','Lexar','Kioxia','Gigabyte','HP','Dell','Lenovo'];
?>
<form method="POST" action="" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="f_tipo">Tipo de disco <span class="text-danger">*</span></label>
            <select name="tipo" id="f_tipo" class="form-select" required>
                <option value="">Seleccione el tipo</option>
                <?php foreach (['SSD','HDD','NVMe'] as $t): ?>
                <option value="<?= $t ?>" <?= ($v['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_marca">Marca <span class="text-danger">*</span></label>
            <input type="text" name="marca" id="f_marca" class="form-control" list="lista-marcas"
                   maxlength="100" required placeholder="Ej: Kingston"
                   value="<?= htmlspecialchars($v['marca'] ?? '') ?>">
            <datalist id="lista-marcas">
                <?php foreach ($marcasSugeridas as $m): ?><option value="<?= $m ?>"><?php endforeach; ?>
            </datalist>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_modelo">Modelo <span class="text-danger">*</span></label>
            <input type="text" name="modelo" id="f_modelo" class="form-control"
                   maxlength="150" required placeholder="Ej: A400 (sin la capacidad)"
                   value="<?= htmlspecialchars($v['modelo'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_capacidad">Capacidad <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="number" name="capacidad" id="f_capacidad" class="form-control"
                       min="0.1" step="any" required placeholder="Ej: 480"
                       value="<?= htmlspecialchars($v['capacidad'] ?? '') ?>">
                <select name="unidad" id="f_unidad" class="form-select" style="max-width:5.5rem" aria-label="Unidad de capacidad">
                    <?php foreach (['GB', 'TB'] as $u): ?>
                    <option value="<?= $u ?>" <?= ($v['unidad'] ?? 'GB') === $u ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="f_serial">Serial <span class="text-danger">*</span></label>
            <input type="text" name="serial" id="f_serial" class="form-control"
                   maxlength="100" required placeholder="Ej: 50026B7785A1B2C3"
                   style="font-family:monospace"
                   value="<?= htmlspecialchars($v['serial'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="f_estado">Estado <span class="text-danger">*</span></label>
            <select name="estado" id="f_estado" class="form-select" required>
                <?php foreach (['Bueno','Regular','Malo'] as $e): ?>
                <option value="<?= $e ?>" <?= ($v['estado'] ?? 'Bueno') === $e ? 'selected' : '' ?>><?= $e ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <a href="<?= BASE_URL ?>modulos/insumos/index.php" class="btn-outline-masti">
            <i class="bi bi-x"></i> Cancelar
        </a>
        <button type="submit" class="btn-primary-masti">
            <i class="bi bi-floppy"></i> <?= htmlspecialchars($textoBoton) ?>
        </button>
    </div>
</form>
