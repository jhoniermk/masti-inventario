<?php
/**
 * Empaqueta el proyecto completo (código + dependencias + base de datos +
 * documentación final) en un único ZIP listo para entregar.
 *
 * Se excluyen: cachés de LibreOffice, respaldos internos de desarrollo y los
 * documentos de diagnóstico de prueba generados día a día durante las
 * prácticas (se conservan solo los 4 documentos institucionales finales y el
 * PDF consolidado).
 */

$root    = dirname(__DIR__);
$outDir  = $root . '/storage/docs/generados/';
$zipPath = $outDir . 'masti_inventario_proyecto_completo.zip';
if (file_exists($zipPath)) unlink($zipPath);

$excludeDirs = [
    DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'lo_profile',
    DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . '_respaldo_codificacion_20261106',
    DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . '_respaldo_limpieza_20261107',
    DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . '_respaldo_codificacion_20261106',
];

$excludeFilePatterns = [
    '/^DIAG_.*\.(docx|pdf)$/i', // diagnósticos de prueba generados durante el desarrollo
];

$excludeExtras = [
    DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'reporte_diagnosticos_20261128_222622.xlsx',
];

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "No se pudo crear el ZIP.\n");
    exit(1);
}

$baseFolder = 'masti-inventario/';
$count = 0;
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($it as $file) {
    $path = $file->getPathname();
    $rel  = substr($path, strlen($root));

    if ($rel === DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'generados' . DIRECTORY_SEPARATOR . 'masti_inventario_proyecto_completo.zip') {
        continue;
    }

    $excluded = false;
    foreach ($excludeDirs as $ex) {
        if (strpos($rel, $ex) === 0) { $excluded = true; break; }
    }
    if (!$excluded) {
        foreach ($excludeExtras as $ex) {
            if ($rel === $ex) { $excluded = true; break; }
        }
    }
    if (!$excluded && $file->isFile()) {
        foreach ($excludeFilePatterns as $pat) {
            if (preg_match($pat, $file->getFilename())) { $excluded = true; break; }
        }
    }
    if ($excluded) continue;

    $localName = $baseFolder . str_replace('\\', '/', ltrim($rel, '\\/'));
    if ($file->isDir()) {
        $zip->addEmptyDir($localName);
    } else {
        $zip->addFile($path, $localName);
        $count++;
    }
}

$zip->close();

echo "ZIP generado: {$zipPath}\n";
echo "Archivos incluidos: {$count}\n";
echo "Tamaño: " . round(filesize($zipPath) / 1048576, 1) . " MB\n";
