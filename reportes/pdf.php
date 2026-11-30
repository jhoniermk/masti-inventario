<?php
/**
 * Reporte PDF con mPDF
 * Uso: reportes/pdf.php?modulo=equipos&buscar=...&tipo=...&estado=...
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

$modulo  = $_GET['modulo'] ?? 'equipos';
$buscar  = trim($_GET['buscar'] ?? '');
$tipo    = $_GET['tipo']   ?? '';
$estado  = $_GET['estado'] ?? '';

$pdo = getPDO();

if ($modulo === 'insumos') {
    require __DIR__ . '/pdf_insumos.php';
    exit;
}

// ── Obtener datos según módulo ─────────────────
$datos = [];
$titulo = '';
$columnas = [];

if ($modulo === 'equipos') {
    $titulo   = 'Listado de Equipos de la Oficina';
    $columnas = ['#', 'Tipo', 'Marca', 'Modelo', 'Serial', 'Placa', 'Procesador', 'RAM', 'Almacenamiento', 'Estado'];

    $where  = ['1=1'];
    $params = [];
    if ($buscar !== '') {
        $where[]  = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ? OR placa LIKE ?)';
        $like     = "%{$buscar}%";
        $params   = array_merge($params, [$like,$like,$like,$like]);
    }
    if ($tipo   !== '') { $where[] = 'tipo=?';   $params[] = $tipo;   }
    if ($estado !== '') { $where[] = 'estado=?'; $params[] = $estado; }

    $stmt = $pdo->prepare(
        'SELECT tipo, marca, modelo, serial, placa, procesador, ram, almacenamiento, estado
         FROM computadores WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC'
    );
    $stmt->execute($params);
    $datos = $stmt->fetchAll();
}

// ── Construir HTML para mPDF ───────────────────
$fecha = date('d/m/Y H:i');
$total = count($datos);

// Colores por estado
$coloresEstado = [
    'Bueno'            => '#DCFCE7',
    'Regular'          => '#FEF3C7',
    'Malo'             => '#FEE2E2',
    'En mantenimiento' => '#FEF9C3',
    'Fuera de servicio'=> '#FCE7F3',
];

$filasHTML = '';
foreach ($datos as $i => $fila) {
    $colorFondo = $coloresEstado[$fila['estado']] ?? '#FFFFFF';
    $filasHTML .= '<tr>';
    $filasHTML .= '<td>' . ($i+1) . '</td>';
    foreach (array_slice(array_values($fila), 0, 8) as $val) {
        $filasHTML .= '<td>' . htmlspecialchars($val !== null && $val !== '' ? $val : '—') . '</td>';
    }
    $filasHTML .= '<td style="background:' . $colorFondo . ';font-weight:bold">' . htmlspecialchars($fila['estado']) . '</td>';
    $filasHTML .= '</tr>';
}

$logoAbsPath = 'file:///' . str_replace('\\', '/', realpath(__DIR__ . '/../assets/img/logo_utch.png'));

$html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
body { font-family: Arial, sans-serif; font-size: 8pt; color: #102746; }
.encabezado { margin-bottom:10px; border-bottom: 2px solid #16A34A; padding-bottom:8px; text-align:center; }
.encabezado img { height:65px; display:inline-block; }
.meta { font-size:7.5pt; color:#6B7B8D; margin-bottom:6px; }
table { width:100%; border-collapse:collapse; font-size:7.5pt; }
thead th { background:#0D3D2F; color:#fff; padding:5px 4px; text-align:left; }
tbody tr:nth-child(even) { background:#F4F7FB; }
tbody td { padding:4px; border-bottom:1px solid #DBE5EF; }
.total { margin-top:8px; font-weight:bold; font-size:8pt; }
.pie { text-align:center; font-size:6.5pt; color:#6B7B8D; margin-top:15px; border-top:1px solid #DBE5EF; padding-top:5px; }
</style>
</head>
<body>
<div class="encabezado">
    <img src="{$logoAbsPath}" alt="Universidad Tecnologica del Choco Diego Luis Cordoba">
</div>
<h3 style="color:#16A34A;margin-bottom:4px">{$titulo}</h3>
<div class="meta">Fecha de generación: {$fecha} | Total de registros: {$total}</div>

<table>
<thead>
<tr>
    <th>#</th><th>Tipo</th><th>Marca</th><th>Modelo</th>
    <th>Serial</th><th>Placa</th><th>Procesador</th>
    <th>RAM</th><th>Almacenamiento</th><th>Estado</th>
</tr>
</thead>
<tbody>
{$filasHTML}
</tbody>
</table>

<div class="total">Total de equipos: {$total}</div>
<div class="pie">
    MASTI – Sistema de Inventario y Control de Equipos | Universidad Tecnológica del Chocó Diego Luis Córdoba
</div>
</body>
</html>
HTML;

// ── Generar PDF con mPDF ───────────────────────
$mpdf = new \Mpdf\Mpdf([
    'format'       => 'A4',
    'orientation'  => 'L',
    'margin_top'   => 10,
    'margin_bottom'=> 15,
    'margin_left'  => 10,
    'margin_right' => 10,
]);

$mpdf->SetFooter('Página {PAGENO} de {nb}|MASTI – Sistema de Inventario|');
$mpdf->WriteHTML($html);
registrarMovimiento('reportes', 0, 'VER', "Reporte PDF de «{$modulo}» generado");
$mpdf->Output('reporte_equipos_' . date('Ymd_His') . '.pdf', 'D');
