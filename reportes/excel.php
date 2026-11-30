<?php
/**
 * Reporte XLSX con PhpSpreadsheet – compatible con ONLYOFFICE
 * Uso: reportes/excel.php?modulo=equipos|entradas|diagnosticos|salidas|prestamos|historial
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

$modulo  = $_GET['modulo']  ?? 'equipos';
$buscar  = trim($_GET['buscar']  ?? '');
$tipo    = $_GET['tipo']    ?? '';
$estado  = $_GET['estado']  ?? '';
$fecha   = $_GET['fecha']   ?? '';

$pdo = getPDO();

// ════════════════════════════════════════════════════════
// DATOS POR MÓDULO
// ════════════════════════════════════════════════════════

$cabeceras = [];
$filas     = [];
$tituloMod = '';
$tabColor  = '0D3D2F';
$nombreArch = 'reporte';

switch ($modulo) {

    // ── EQUIPOS ──────────────────────────────────────────
    case 'equipos':
        $tituloMod  = 'Listado de Equipos de la Oficina';
        $tabColor   = '16A34A';
        $nombreArch = 'reporte_equipos';
        $cabeceras  = ['#','Tipo','Marca','Modelo','Serial','Placa','Procesador','RAM','Almacenamiento','Estado','Fecha Registro'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ? OR placa LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like,$like]);
        }
        if ($tipo   !== '') { $where[] = 'tipo=?';   $params[] = $tipo;   }
        if ($estado !== '') { $where[] = 'estado=?'; $params[] = $estado; }

        $stmt = $pdo->prepare(
            'SELECT tipo, marca, modelo, serial, placa,
                    procesador, ram, almacenamiento, estado, fecha_registro
             FROM computadores WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['tipo'], $r['marca'], $r['modelo'],
                $r['serial'], $r['placa'],
                $r['procesador'] ?? '—', $r['ram'] ?? '—', $r['almacenamiento'] ?? '—',
                $r['estado'],
                $r['fecha_registro'] ? date('d/m/Y H:i', strtotime($r['fecha_registro'])) : '—',
            ];
        }
        break;

    // ── ENTRADAS ─────────────────────────────────────────
    case 'entradas':
        $tituloMod  = 'Listado de Entradas por Diagnostico';
        $tabColor   = '16A34A';
        $nombreArch = 'reporte_entradas';
        $cabeceras  = ['#','Codigo','Tipo','Marca','Modelo','Serial','Placa','Dependencia','Quien Entrega','Motivo','Estado','Fecha Ingreso'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(marca LIKE ? OR modelo LIKE ? OR serial LIKE ? OR codigo LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like,$like]);
        }
        if ($estado !== '') { $where[] = 'estado=?'; $params[] = $estado; }

        $stmt = $pdo->prepare(
            'SELECT codigo, tipo, marca, modelo, serial, placa,
                    dependencia, quien_entrega, motivo, estado, fecha_ingreso
             FROM entradas WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['codigo'], $r['tipo'], $r['marca'], $r['modelo'],
                $r['serial'], $r['placa'], $r['dependencia'], $r['quien_entrega'],
                mb_substr($r['motivo'] ?? '', 0, 120),
                $r['estado'],
                $r['fecha_ingreso'] ? date('d/m/Y H:i', strtotime($r['fecha_ingreso'])) : '—',
            ];
        }
        break;

    // ── DIAGNOSTICOS ─────────────────────────────────────
    case 'diagnosticos':
        $tituloMod  = 'Listado de Diagnosticos Tecnicos';
        $tabColor   = '15803D';
        $nombreArch = 'reporte_diagnosticos';
        $cabeceras  = ['#','Codigo Entrada','Marca','Modelo','Serial','Placa','Dependencia','Diagnostico','Estado','Fecha Diagnostico'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(e.marca LIKE ? OR e.modelo LIKE ? OR e.serial LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like]);
        }
        if ($estado !== '') { $where[] = 'd.estado=?'; $params[] = $estado; }

        $stmt = $pdo->prepare(
            'SELECT e.codigo, e.marca, e.modelo, e.serial, e.placa, e.dependencia,
                    d.diagnostico_tecnico, d.estado, d.fecha_diagnostico
             FROM diagnosticos d
             JOIN entradas e ON e.id = d.entrada_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY d.id DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['codigo'], $r['marca'], $r['modelo'], $r['serial'], $r['placa'],
                $r['dependencia'],
                mb_substr($r['diagnostico_tecnico'] ?? '—', 0, 150),
                $r['estado'],
                $r['fecha_diagnostico'] ?? '—',
            ];
        }
        break;

    // ── SALIDAS ──────────────────────────────────────────
    case 'salidas':
        $tituloMod  = 'Listado de Salidas por Diagnostico';
        $tabColor   = '0D3D2F';
        $nombreArch = 'reporte_salidas';
        $cabeceras  = ['#','Codigo Entrada','Marca','Modelo','Serial','Placa','Dependencia Destino','Persona Recibe','Cargo','Estado','Fecha Salida'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(e.marca LIKE ? OR e.modelo LIKE ? OR s.persona_recibe LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like]);
        }
        if ($estado !== '') { $where[] = 's.estado=?'; $params[] = $estado; }

        $stmt = $pdo->prepare(
            'SELECT e.codigo, e.marca, e.modelo, e.serial, e.placa,
                    s.dependencia_destino, s.persona_recibe, s.cargo_recibe, s.estado, s.fecha_salida
             FROM salidas s
             JOIN entradas e ON e.id = s.entrada_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['codigo'], $r['marca'], $r['modelo'], $r['serial'], $r['placa'],
                $r['dependencia_destino'], $r['persona_recibe'],
                $r['cargo_recibe'] ?? '—', $r['estado'], $r['fecha_salida'] ?? '—',
            ];
        }
        break;

    // ── PRESTAMOS ────────────────────────────────────────
    case 'prestamos':
        $tituloMod  = 'Listado de Prestamos de Equipos';
        $tabColor   = '15803D';
        $nombreArch = 'reporte_prestamos';
        $cabeceras  = ['#','Codigo','Tipo Prestamo','Equipo','Marca','Modelo','Placa','Persona Recibe','Dep. Destino','Estado Equipo','Estado Prestamo','Fecha Prestamo','Dev. Prevista'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(p.codigo LIKE ? OR c.marca LIKE ? OR c.modelo LIKE ? OR p.persona_recibe LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like,$like]);
        }
        if ($estado !== '') { $where[] = 'p.estado=?'; $params[] = $estado; }
        if ($tipo   !== '') { $where[] = 'p.tipo=?';   $params[] = $tipo;   }

        $stmt = $pdo->prepare(
            'SELECT p.codigo, p.tipo, c.tipo AS eq_tipo, c.marca, c.modelo, c.placa,
                    p.persona_recibe, p.dependencia_destino,
                    p.estado_inicial, p.estado, p.fecha_prestamo, p.fecha_devolucion_prev
             FROM prestamos p
             JOIN computadores c ON c.id = p.computador_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY p.id DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['codigo'], $r['tipo'], $r['eq_tipo'], $r['marca'], $r['modelo'],
                $r['placa'], $r['persona_recibe'],
                $r['dependencia_destino'] ?? '—',
                $r['estado_inicial'], $r['estado'],
                $r['fecha_prestamo'],
                $r['fecha_devolucion_prev'] ?? '—',
            ];
        }
        break;

    // ── INSUMOS (discos) ─────────────────────────────────
    case 'insumos':
        require_once __DIR__ . '/_insumos_datos.php';
        $tituloMod  = 'Inventario de Insumos (Discos)';
        $tabColor   = '16A34A';
        $nombreArch = 'reporte_insumos';
        $cabeceras  = ['#','Tipo','Marca','Modelo','Capacidad','Serial','Fecha Registro'];

        $datosInsumos = datosReporteInsumos($pdo, $buscar, $tipo);
        foreach ($datosInsumos['detalle'] as $i => $r) {
            $filas[] = [
                $i + 1, $r['tipo'], $r['marca'], $r['modelo'], formatearCapacidad((int)$r['capacidad_gb']), $r['serial'],
                $r['creado_en'] ? date('d/m/Y H:i', strtotime($r['creado_en'])) : '—',
            ];
        }
        break;

    // ── HISTORIAL ────────────────────────────────────────
    default:
        $tituloMod  = 'Historial de Movimientos';
        $tabColor   = '059669';
        $nombreArch = 'reporte_historial';
        $cabeceras  = ['#','Codigo','Modulo','Tipo Movimiento','Accion','Descripcion','Usuario','IP','Estado','Fecha'];

        $where  = ['1=1']; $params = [];
        if ($buscar !== '') {
            $where[] = '(descripcion LIKE ? OR codigo LIKE ? OR usuario LIKE ?)';
            $like = "%{$buscar}%";
            $params = array_merge($params, [$like,$like,$like]);
        }
        if ($estado !== '') { $where[] = 'estado=?'; $params[] = $estado; }

        $stmt = $pdo->prepare(
            'SELECT codigo, modulo, tipo_movimiento, tipo_accion,
                    descripcion, usuario, ip, estado, fecha
             FROM movimientos WHERE ' . implode(' AND ', $where) . ' ORDER BY fecha DESC'
        );
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        foreach ($raw as $i => $r) {
            $filas[] = [
                $i + 1,
                $r['codigo'] ?? '—', $r['modulo'] ?? $r['tipo_accion'],
                $r['tipo_movimiento'] ?? '—', $r['tipo_accion'],
                mb_substr($r['descripcion'] ?? '', 0, 150),
                $r['usuario'], $r['ip'] ?? '—', $r['estado'],
                $r['fecha'] ? date('d/m/Y H:i', strtotime($r['fecha'])) : '—',
            ];
        }
        break;
}

$totalFilas   = count($filas);
$totalCols    = count($cabeceras);
$colUltima    = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

// ════════════════════════════════════════════════════════
// CONSTRUCCION DEL LIBRO
// ════════════════════════════════════════════════════════

$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator('MASTI – Sistema de Inventario')
    ->setTitle($tituloMod)
    ->setCompany('Universidad Tecnologica del Choco Diego Luis Cordoba');

$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle(mb_substr($tituloMod, 0, 31));
$sheet->getTabColor()->setRGB($tabColor);

// ── Filas 1-3: Logo institucional ────────────────────
$sheet->mergeCells("A1:{$colUltima}3");
$sheet->getStyle("A1:{$colUltima}3")->applyFromArray([
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
]);
$sheet->getRowDimension(1)->setRowHeight(25);
$sheet->getRowDimension(2)->setRowHeight(25);
$sheet->getRowDimension(3)->setRowHeight(22);

// (logo se inserta centrado después de calcular anchos de columna)

// ── Fila 4: Titulo reporte + metadata ────────────────
$sheet->mergeCells("A4:{$colUltima}4");
$sheet->setCellValue('A4',
    $tituloMod . '   |   Fecha: ' . date('d/m/Y H:i') . '   |   Total registros: ' . $totalFilas
);
$sheet->getStyle('A4')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $tabColor]],
]);
$sheet->getRowDimension(4)->setRowHeight(18);

// ── Fila 5: Cabeceras de columna ─────────────────────
$sheet->fromArray($cabeceras, null, 'A5');
$sheet->getStyle("A5:{$colUltima}5")->applyFromArray([
    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D3D2F']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => false],
    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '166534']]],
]);
$sheet->getRowDimension(5)->setRowHeight(16);

// ── Filas de datos ────────────────────────────────────
$coloresEstadoEq = [
    'Bueno'             => 'D1FAE5',
    'Regular'           => 'FEF3C7',
    'Malo'              => 'FEE2E2',
    'En mantenimiento'  => 'FEF9C3',
    'Fuera de servicio' => 'FCE7F3',
];
$coloresEstadoPres = [
    'Activo'   => 'D1FAE5',
    'Devuelto' => 'DCFCE7',
    'Vencido'  => 'FEE2E2',
];
$coloresEstadoDiag = [
    'Pendiente'       => 'FEF3C7',
    'En diagnostico'  => 'DCFCE7',
    'Finalizado'      => 'D1FAE5',
    'Con reparacion'  => 'FFE4E6',
];

foreach ($filas as $idx => $fila) {
    $filaNum = $idx + 6;
    $sheet->fromArray($fila, null, "A{$filaNum}");

    $bgBase = ($idx % 2 === 0) ? 'FFFFFF' : 'F4F7FB';
    $sheet->getStyle("A{$filaNum}:{$colUltima}{$filaNum}")->applyFromArray([
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgBase]],
        'font'      => ['size' => 8.5],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'D1FAE5']]],
    ]);

    // Colorear columna de estado segun modulo
    $estadoVal = '';
    $colEstado = '';
    if ($modulo === 'equipos') {
        $estadoVal = $fila[9] ?? '';
        $colEstado = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(10);
        $bg = $coloresEstadoEq[$estadoVal] ?? $bgBase;
    } elseif ($modulo === 'prestamos') {
        $estadoVal = $fila[10] ?? '';
        $colEstado = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(11);
        $bg = $coloresEstadoPres[$estadoVal] ?? $bgBase;
    } elseif ($modulo === 'diagnosticos') {
        $estadoVal = $fila[8] ?? '';
        $colEstado = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(9);
        $bg = $coloresEstadoDiag[$estadoVal] ?? $bgBase;
    } else {
        $bg = $bgBase;
    }

    if ($colEstado !== '') {
        $sheet->getStyle("{$colEstado}{$filaNum}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            'font' => ['bold' => true, 'size' => 8.5],
        ]);
    }
}

// ── Fila de total ─────────────────────────────────────
$filaTotal = $totalFilas + 6;
$sheet->mergeCells("A{$filaTotal}:{$colUltima}{$filaTotal}");
$sheet->setCellValue("A{$filaTotal}", "Total de registros: {$totalFilas}");
$sheet->getStyle("A{$filaTotal}")->applyFromArray([
    'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $tabColor]],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
]);
$sheet->getRowDimension($filaTotal)->setRowHeight(15);

// ── Pie de pagina ─────────────────────────────────────
$sheet->getHeaderFooter()
    ->setOddFooter('&L&8MASTI – Sistema de Inventario &C&8Universidad Tecnologica del Choco &R&8Pagina &P de &N');

// ── Anchos de columna inteligentes ───────────────────
$anchosPorModulo = [
    'equipos'      => [5, 11, 13, 20, 16, 12, 24, 8, 16, 17, 18],
    'entradas'     => [5, 14, 11, 13, 20, 16, 12, 24, 22, 35, 15, 18],
    'diagnosticos' => [5, 14, 13, 20, 16, 12, 24, 45, 16, 14],
    'salidas'      => [5, 14, 13, 20, 16, 12, 24, 22, 18, 16, 14],
    'prestamos'    => [5, 14, 13, 12, 13, 20, 12, 22, 24, 13, 14, 14, 14],
    'historial'    => [5, 14, 13, 20, 12, 45, 12, 14, 13, 18],
    'insumos'      => [5, 10, 22, 28, 14, 30, 18],
];
$anchos = $anchosPorModulo[$modulo] ?? [];
foreach ($anchos as $colIdx => $w) {
    $colLetra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
    $sheet->getColumnDimension($colLetra)->setWidth($w);
}

// ── Logo centrado sobre filas 1-3 ────────────────────
$logoPath = realpath(__DIR__ . '/../assets/img/logo_utch.png');
if ($logoPath && file_exists($logoPath)) {
    $imgInfo  = @getimagesize($logoPath);
    $origW    = $imgInfo ? $imgInfo[0] : 300;
    $origH    = $imgInfo ? $imgInfo[1] : 100;
    $scaledW  = ($origH > 0) ? (int)((65 / $origH) * $origW) : 200;

    // Ancho total del área fusionada en píxeles (1 unit ≈ 7 px)
    $totalPx = 0;
    foreach ($anchos as $w) { $totalPx += (int)($w * 7); }
    if ($totalPx < 1) { $totalPx = $totalCols * 80; }

    $centerX = (int)(($totalPx - $scaledW) / 2);

    // Buscar columna de inicio y offset X
    $cumPx = 0; $startColIdx = 1; $offX = 10;
    foreach ($anchos as $ci => $w) {
        $colPx = (int)($w * 7);
        if ($cumPx + $colPx >= $centerX) {
            $startColIdx = $ci + 1;
            $offX = max(0, $centerX - $cumPx);
            break;
        }
        $cumPx += $colPx;
    }

    $drawing = new Drawing();
    $drawing->setName('Logo UTCH');
    $drawing->setDescription('Universidad Tecnologica del Choco Diego Luis Cordoba');
    $drawing->setPath($logoPath);
    $drawing->setCoordinates(
        \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIdx) . '1'
    );
    $drawing->setHeight(65);
    $drawing->setOffsetX($offX);
    $drawing->setOffsetY(5);
    $drawing->setWorksheet($sheet);
}

// ── Freeze de paneles y filtros automáticos ──────────
$sheet->freezePane('A6');
if ($totalFilas > 0) {
    $sheet->setAutoFilter("A5:{$colUltima}5");
}

// ── Configuracion de impresion ────────────────────────
$sheet->getPageSetup()
    ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
    ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
    ->setFitToPage(true)
    ->setFitToWidth(1)
    ->setFitToHeight(0);
$sheet->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
$sheet->getPrintGridlines(false);

// ════════════════════════════════════════════════════════
// HOJA DE RESUMEN
// ════════════════════════════════════════════════════════

// ── Hoja "Cantidades" (solo Insumos): por tipo y por disco ─────
if ($modulo === 'insumos' && isset($datosInsumos)) {
    $sc = $spreadsheet->createSheet();
    $sc->setTitle('Cantidades');
    $sc->getTabColor()->setRGB('15803D');

    $estiloCab = [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D3D2F']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '166534']]],
    ];
    $estiloFila  = ['font' => ['size' => 9], 'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'A7F3D0']]]];
    $estiloTotal = [
        'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '16A34A']],
    ];

    $sc->mergeCells('A1:E1');
    $sc->setCellValue('A1', 'Cantidad de discos – generado ' . date('d/m/Y H:i'));
    $sc->getStyle('A1')->applyFromArray([
        'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D3D2F']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    // Tabla 1: por tipo de disco
    $sc->setCellValue('A3', 'CANTIDAD POR TIPO DE DISCO');
    $sc->getStyle('A3')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('14532D');
    $sc->fromArray(['Tipo de disco', 'Cantidad'], null, 'A4');
    $sc->getStyle('A4:B4')->applyFromArray($estiloCab);
    $r = 5;
    foreach ($datosInsumos['porTipo'] as $t => $cant) {
        $sc->setCellValue("A{$r}", $t);
        $sc->setCellValue("B{$r}", $cant);
        $sc->getStyle("A{$r}:B{$r}")->applyFromArray($estiloFila);
        $sc->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $r++;
    }
    $sc->setCellValue("A{$r}", 'TOTAL');
    $sc->setCellValue("B{$r}", $datosInsumos['total']);
    $sc->getStyle("A{$r}:B{$r}")->applyFromArray($estiloTotal);
    $sc->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Tabla 2: por disco (tipo + marca + modelo)
    $r += 3;
    $sc->setCellValue("A{$r}", 'CANTIDAD POR DISCO (TIPO, MARCA, MODELO Y CAPACIDAD)');
    $sc->getStyle("A{$r}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('14532D');
    $r++;
    $sc->fromArray(['Tipo', 'Marca', 'Modelo', 'Capacidad', 'Cantidad'], null, "A{$r}");
    $sc->getStyle("A{$r}:E{$r}")->applyFromArray($estiloCab);
    $r++;
    foreach ($datosInsumos['porModelo'] as $m) {
        $sc->fromArray([$m['tipo'], $m['marca'], $m['modelo'], formatearCapacidad((int)$m['capacidad_gb']), (int)$m['cantidad']], null, "A{$r}");
        $sc->getStyle("A{$r}:E{$r}")->applyFromArray($estiloFila);
        $sc->getStyle("D{$r}:E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $r++;
    }
    $sc->mergeCells("A{$r}:D{$r}");
    $sc->setCellValue("A{$r}", 'TOTAL');
    $sc->setCellValue("E{$r}", $datosInsumos['total']);
    $sc->getStyle("A{$r}:E{$r}")->applyFromArray($estiloTotal);
    $sc->getStyle("E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    foreach (['A' => 18, 'B' => 22, 'C' => 30, 'D' => 14, 'E' => 12] as $col => $ancho) {
        $sc->getColumnDimension($col)->setWidth($ancho);
    }
}

$sheetRes = $spreadsheet->createSheet();
$sheetRes->setTitle('Resumen');
$sheetRes->getTabColor()->setRGB('14532D');

$sheetRes->mergeCells('A1:D1');
$sheetRes->setCellValue('A1', 'Resumen del Reporte');
$sheetRes->getStyle('A1')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D3D2F']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

$datosResumen = [
    ['Modulo',       $tituloMod],
    ['Generado',     date('d/m/Y H:i:s')],
    ['Total registros', $totalFilas],
    ['Sistema',      'MASTI – Inventario y Control de Equipos'],
    ['Institucion',  'Universidad Tecnologica del Choco Diego Luis Cordoba'],
    ['Oficina',      'Gestion Informatica – Sistemas y Soporte Tecnico'],
];
if ($buscar) $datosResumen[] = ['Filtro busqueda', $buscar];
if ($tipo)   $datosResumen[] = ['Filtro tipo',     $tipo];
if ($estado) $datosResumen[] = ['Filtro estado',   $estado];

foreach ($datosResumen as $r => $par) {
    $fR = $r + 2;
    $sheetRes->setCellValue("A{$fR}", $par[0]);
    $sheetRes->setCellValue("B{$fR}", $par[1]);
    $sheetRes->getStyle("A{$fR}")->applyFromArray([
        'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '14532D']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F7FB']],
    ]);
    $sheetRes->getStyle("B{$fR}")->getFont()->setSize(9);
}
$sheetRes->getColumnDimension('A')->setWidth(22);
$sheetRes->getColumnDimension('B')->setWidth(55);

// Activar la hoja principal
$spreadsheet->setActiveSheetIndex(0);

// ════════════════════════════════════════════════════════
// ENVIAR ARCHIVO
// ════════════════════════════════════════════════════════

$nombre = $nombreArch . '_' . date('Ymd_His') . '.xlsx';
$modo   = $_GET['modo'] ?? 'stream';
$writer = new Xlsx($spreadsheet);
registrarMovimiento('reportes', 0, 'VER', "Reporte XLSX de «{$modulo}» generado (" . ($totalFilas ?? 0) . ' filas)');

if ($modo === 'guardar') {
    // Guardar en temp/ y devolver JSON con la URL
    $tempDir = __DIR__ . '/../temp/';
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true);
    }
    // Limpiar archivos XLSX antiguos (más de 2 horas)
    foreach (glob($tempDir . '*.xlsx') ?: [] as $f) {
        if (filemtime($f) < time() - 7200) @unlink($f);
    }
    $filePath = $tempDir . $nombre;
    $writer->save($filePath);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'     => true,
        'url'    => BASE_URL . 'temp/' . $nombre,
        'nombre' => $nombre,
        'total'  => $totalFilas,
    ]);
} else {
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    $writer->save('php://output');
}
exit;
