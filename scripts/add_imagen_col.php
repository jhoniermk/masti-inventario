<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();

// Agregar columna imagen si no existe
$cols = $pdo->query('SHOW COLUMNS FROM computadores LIKE "imagen"')->fetchAll();
if (empty($cols)) {
    $pdo->exec("ALTER TABLE computadores ADD COLUMN imagen VARCHAR(255) DEFAULT NULL AFTER observaciones");
    echo "Columna 'imagen' agregada correctamente.\n";
} else {
    echo "La columna 'imagen' ya existe.\n";
}

// Crear directorio de uploads
$dir = __DIR__ . '/../assets/img/equipos/';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
    echo "Directorio assets/img/equipos/ creado.\n";
} else {
    echo "Directorio assets/img/equipos/ ya existe.\n";
}
