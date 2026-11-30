<?php
/**
 * Capacidad de los discos: se guarda en GB (unidades decimales, 1 TB = 1000 GB)
 * y se muestra como GB o TB.
 */

function capacidadAGb(float $valor, string $unidad): int {
    return (int)round($valor * ($unidad === 'TB' ? 1000 : 1));
}

/** Texto legible: 480 -> "480 GB", 1000 -> "1 TB", 1500 -> "1.5 TB". */
function formatearCapacidad(?int $gb): string {
    if ($gb === null || $gb <= 0) return '—';
    if ($gb >= 1000 && $gb % 100 === 0) {
        return rtrim(rtrim(number_format($gb / 1000, 1, '.', ''), '0'), '.') . ' TB';
    }
    return $gb . ' GB';
}

/** [valor, unidad] para rellenar el formulario a partir de GB. */
function capacidadParaFormulario(?int $gb): array {
    if ($gb !== null && $gb >= 1000 && $gb % 100 === 0) {
        return [rtrim(rtrim(number_format($gb / 1000, 1, '.', ''), '0'), '.'), 'TB'];
    }
    return [$gb ? (string)$gb : '', 'GB'];
}

/**
 * Valida el par capacidad/unidad del formulario. Devuelve [gb|null, error|null].
 */
function validarCapacidad(string $valorTxt, string $unidad): array {
    $valorTxt = str_replace(',', '.', trim($valorTxt));
    if ($valorTxt === '') return [null, 'La capacidad es obligatoria.'];
    if (!in_array($unidad, ['GB', 'TB'], true)) return [null, 'Selecciona la unidad de capacidad (GB o TB).'];
    if (!is_numeric($valorTxt) || (float)$valorTxt <= 0) return [null, 'La capacidad debe ser un número mayor que cero.'];
    $gb = capacidadAGb((float)$valorTxt, $unidad);
    if ($gb < 1 || $gb > 100000) return [null, 'La capacidad debe estar entre 1 GB y 100 TB.'];
    return [$gb, null];
}
