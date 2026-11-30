<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();
$checks = [
    ['movimientos','descripcion','id IN (1,2,3)'],
    ['computadores','observaciones','id IN (1,4,7,8)'],
    ['document_fields','label','id = 2'],
];
foreach ($checks as [$t, $col, $where]) {
    $rows = $pdo->query("SELECT id, HEX(`$col`) as h, `$col` as v FROM `$t` WHERE $where ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "$t ID {$r['id']}: {$r['v']}\n";
        echo "  HEX: {$r['h']}\n";
    }
}
