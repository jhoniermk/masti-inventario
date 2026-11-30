<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();

// Check why certain rows appear in LATIN1 detection
$r = $pdo->query("
    SELECT id, descripcion,
           (`descripcion` LIKE '%Ã%') as likes_A,
           (`descripcion` != CONVERT(BINARY(CONVERT(`descripcion` USING latin1)) USING utf8mb4) COLLATE utf8mb4_unicode_ci) as differs
    FROM movimientos WHERE id IN (1,2,3,5,21)
")->fetchAll(PDO::FETCH_ASSOC);

foreach ($r as $row) {
    echo "ID {$row['id']}: likes_Ã={$row['likes_A']} differs={$row['differs']} → {$row['descripcion']}\n";
}

echo "\n-- computadores --\n";
$r2 = $pdo->query("
    SELECT id, observaciones,
           (`observaciones` LIKE '%Ã%') as likes_A,
           (`observaciones` != CONVERT(BINARY(CONVERT(`observaciones` USING latin1)) USING utf8mb4) COLLATE utf8mb4_unicode_ci) as differs
    FROM computadores WHERE id IN (1,4,7,8)
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($r2 as $row) {
    echo "ID {$row['id']}: likes_Ã={$row['likes_A']} differs={$row['differs']} → {$row['observaciones']}\n";
}
