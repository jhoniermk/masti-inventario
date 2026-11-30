<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getPDO();

echo "=== PRESTAMOS ===\n";
$rows = $pdo->query('SELECT id, persona_recibe, dependencia_origen, dependencia_destino FROM prestamos LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "ID {$r['id']}: {$r['persona_recibe']} | {$r['dependencia_origen']} | {$r['dependencia_destino']}\n";
}

echo "\n=== ENTRADAS ===\n";
$rows2 = $pdo->query('SELECT id, dependencia, quien_entrega, motivo FROM entradas LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows2 as $r) {
    echo "ID {$r['id']}: {$r['dependencia']} | {$r['quien_entrega']} | {$r['motivo']}\n";
}

echo "\n=== DIAGNOSTICOS ===\n";
$rows3 = $pdo->query('SELECT id, LEFT(diagnostico_tecnico,60) as diag FROM diagnosticos LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows3 as $r) {
    echo "ID {$r['id']}: {$r['diag']}\n";
}

echo "\n=== SALIDAS ===\n";
$rows4 = $pdo->query('SELECT id, persona_recibe, dependencia_destino, cargo_recibe FROM salidas LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows4 as $r) {
    echo "ID {$r['id']}: {$r['persona_recibe']} | {$r['dependencia_destino']} | {$r['cargo_recibe']}\n";
}
