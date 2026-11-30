<?php
/**
 * Datos de los reportes de Insumos (discos): detalle, cantidad por tipo y
 * cantidad por disco (tipo + marca + modelo). Respeta los filtros del listado.
 */
require_once __DIR__ . '/../includes/insumos_helpers.php';

function datosReporteInsumos(PDO $pdo, string $buscar, string $tipo): array {
    $tiposValidos = ['SSD', 'HDD', 'NVMe'];
    $where  = ['1=1'];
    $params = [];
    if ($buscar !== '') {
        $where[] = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ?)';
        $like    = "%{$buscar}%";
        $params  = [$like, $like, $like];
    }
    if (in_array($tipo, $tiposValidos, true)) {
        $where[]  = 'tipo = ?';
        $params[] = $tipo;
    }
    $w = implode(' AND ', $where);

    $q = $pdo->prepare("SELECT tipo, marca, modelo, capacidad_gb, serial, creado_en FROM insumos WHERE {$w} ORDER BY creado_en DESC, id DESC");
    $q->execute($params);
    $detalle = $q->fetchAll();

    $porTipo = array_fill_keys($tiposValidos, 0);
    $q = $pdo->prepare("SELECT tipo, COUNT(*) AS cantidad FROM insumos WHERE {$w} GROUP BY tipo");
    $q->execute($params);
    foreach ($q->fetchAll() as $r) {
        $porTipo[$r['tipo']] = (int)$r['cantidad'];
    }

    $q = $pdo->prepare(
        "SELECT tipo, marca, modelo, capacidad_gb, COUNT(*) AS cantidad
         FROM insumos WHERE {$w}
         GROUP BY tipo, marca, modelo, capacidad_gb
         ORDER BY FIELD(tipo, 'SSD', 'HDD', 'NVMe'), cantidad DESC, marca, modelo, capacidad_gb"
    );
    $q->execute($params);
    $porModelo = $q->fetchAll();

    return [
        'detalle'   => $detalle,
        'porTipo'   => $porTipo,
        'porModelo' => $porModelo,
        'total'     => count($detalle),
    ];
}
