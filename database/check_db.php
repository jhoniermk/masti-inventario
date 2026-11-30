<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();
$dbs = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
echo "Bases de datos: " . implode(', ', $dbs) . "\n";
$n = $pdo->query('SELECT COUNT(*) FROM memorias_ram')->fetchColumn();
echo "memorias_ram OK, registros: $n\n";
$n2 = $pdo->query('SELECT COUNT(*) FROM insumos')->fetchColumn();
echo "insumos (discos) OK, registros: $n2\n";
