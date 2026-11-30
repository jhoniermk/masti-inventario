<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();
$cols = $pdo->query('SHOW COLUMNS FROM computadores')->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . ' | ' . $c['Type'] . ' | ' . $c['Null'] . ' | ' . $c['Default'] . PHP_EOL;
}
