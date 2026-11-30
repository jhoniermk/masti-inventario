<?php
require_once __DIR__ . '/../vendor/autoload.php';
$logo = realpath(__DIR__ . '/../assets/img/logo_utch.png');
echo 'Logo existe: ' . ($logo && file_exists($logo) ? 'SI – ' . $logo : 'NO') . PHP_EOL;
$cls = class_exists('PhpOffice\PhpSpreadsheet\Worksheet\Drawing');
echo 'Drawing class: ' . ($cls ? 'OK' : 'NO ENCONTRADA') . PHP_EOL;
$logoUrl = 'file:///' . str_replace('\\', '/', $logo);
echo 'URL para PDF: ' . $logoUrl . PHP_EOL;
