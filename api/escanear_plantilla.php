<?php
/**
 * API: Escanear plantilla DOCX para detectar placeholders {{CAMPO}}
 * POST: template_id
 * Devuelve JSON con lista de campos detectados y actualiza la BD
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']); exit;
}

$tplId = (int)($_POST['template_id'] ?? 0);
if (!$tplId) {
    echo json_encode(['ok' => false, 'error' => 'template_id requerido']); exit;
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT * FROM document_templates WHERE id = ?');
$stmt->execute([$tplId]);
$tpl = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tpl) {
    echo json_encode(['ok' => false, 'error' => 'Plantilla no encontrada']); exit;
}

$docxPath = __DIR__ . '/../' . $tpl['original_path'];
if (!file_exists($docxPath)) {
    echo json_encode(['ok' => false, 'error' => 'Archivo DOCX no encontrado: ' . $tpl['original_path']]); exit;
}

// Abrir el DOCX (ZIP) y leer document.xml, header y footer si existen
$zip = new ZipArchive();
if ($zip->open($docxPath) !== true) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo abrir el DOCX']); exit;
}

$partes = ['word/document.xml', 'word/header1.xml', 'word/header2.xml', 'word/footer1.xml'];
$xmlContent  = '';  // concatenación cruda para búsqueda regex simple
$textoPlano  = '';  // texto reconstruido por párrafos (detecta split-runs)

foreach ($partes as $parte) {
    $txt = $zip->getFromName($parte);
    if ($txt === false) continue;
    $xmlContent .= $txt;

    // Cargar cada parte individualmente en DOM para obtener texto correcto
    $domP = new DOMDocument();
    if (@$domP->loadXML($txt, LIBXML_NONET | LIBXML_PARSEHUGE)) {
        $xpP = new DOMXPath($domP);
        $xpP->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        // Reconstruir párrafo a párrafo (todos los w:t de un párrafo concatenados)
        $parrs = $xpP->query('//w:p');
        if ($parrs) {
            foreach ($parrs as $p) {
                $ts = $xpP->query('.//w:t', $p);
                if ($ts) {
                    foreach ($ts as $t) $textoPlano .= $t->nodeValue;
                }
                $textoPlano .= ' '; // separador entre párrafos
            }
        }
    }
}
$zip->close();

// Normalizar un campo detectado: trim, uppercase, mapas especiales
function normalizarCampo(string $raw): string {
    $c = trim($raw);
    // Alias conocidos con nombres no-estándar
    $alias = [
        'Ticket'    => 'TICKET',
        'No. PLACA' => 'PLACA',
        'NOPLACA'   => 'PLACA',
    ];
    if (isset($alias[$c])) return $alias[$c];
    return strtoupper($c);
}

// Regex ampliada: admite espacios dentro de {{ }} y Ñ/ñ
$regeExCampo = '/\{\{\s*([^\{\}\r\n]{1,60}?)\s*\}\}/u';

// 1. Regex sobre XML crudo (placeholders en un solo run)
preg_match_all($regeExCampo, $xmlContent, $m1);
$encontrados = array_unique(array_map('normalizarCampo', $m1[1]));
$encontrados = array_filter($encontrados, fn($c) => preg_match('/^[A-ZÁÉÍÓÚÑ][A-Z0-9ÁÉÍÓÚÑ_.]*$/u', $c));

// 2. Regex sobre texto reconstruido (cubre split-runs)
preg_match_all($regeExCampo, $textoPlano, $m2);
$desdeParagraph = array_unique(array_map('normalizarCampo', $m2[1]));
$desdeParagraph = array_filter($desdeParagraph, fn($c) => preg_match('/^[A-ZÁÉÍÓÚÑ][A-Z0-9ÁÉÍÓÚÑ_.]*$/u', $c));

$todos = array_values(array_unique(array_merge($encontrados, $desdeParagraph)));
sort($todos);

// Mapa legible de campos del sistema
$mapa = [
    // Campos de ticket/diagnóstico
    'TICKET'        => 'Número de ticket (auto)',
    'FECHA_LARGA'   => 'Fecha larga — ej. 28 de octubre de 2026 (auto)',
    'FECHA_CORTA'   => 'Fecha corta — ej. 28-10-2026 (auto)',
    'FECHA_HOY'     => 'Fecha de hoy (alias FECHA_LARGA) (auto)',
    'DIA'           => 'Día del mes — ej. 28 (auto)',
    'MES'           => 'Nombre del mes — ej. octubre (auto)',
    'AÑO'           => 'Año — ej. 2026 (auto)',
    // Campos del equipo
    'TIPO'          => 'Tipo de equipo (auto)',
    'MARCA'         => 'Marca del equipo (auto)',
    'MODELO'        => 'Modelo del equipo (auto)',
    'SERIAL'        => 'Serial del equipo (auto)',
    'PLACA'         => 'Placa de inventario (auto)',
    'ESTADO'        => 'Estado del equipo (auto)',
    'EQUIPO'        => 'Descripción completa del equipo — tipo + marca + modelo (auto)',
    // Campos de la entrada
    'DEPENDENCIA'   => 'Dependencia solicitante (auto)',
    'QUIEN_ENTREGA' => 'Nombre de quien entrega (auto)',
    'MOTIVO'        => 'Falla reportada (auto)',
    // Campos de firma — se ingresan manualmente en el wizard
    'USUARIOELA'    => 'Nombre de quien elaboró el documento (manual)',
    'CARGO1'        => 'Cargo de quien elaboró (manual)',
    'OFICINA1'      => 'Dependencia/oficina de quien elaboró (manual)',
    'USUARIOFINAL'  => 'Nombre de quien recibió/finalizó (manual)',
    'CARGO2'        => 'Cargo de quien recibió (manual)',
    'OFICINA2'      => 'Dependencia/oficina de quien recibió (manual)',
    'USUARIOJEFE'   => 'Nombre del jefe/supervisor (manual)',
    'CARGO3'        => 'Cargo del jefe/supervisor (manual)',
    'OFICINA3'      => 'Dependencia/oficina del jefe (manual)',
    'USUARIORE'     => 'Nombre de quien recibe (manual)',
    'CARGO4'        => 'Cargo de quien recibe (manual)',
    // Campos de unidad de almacenamiento original (disco 1)
    'TIPODIS1'      => 'Tipo de disco original — ej. HDD, SSD (manual)',
    'MARCADIS1'     => 'Marca del disco original (manual)',
    'MODELODIS1'    => 'Modelo del disco original (manual)',
    'CAPACIDADIS1'  => 'Capacidad del disco original — ej. 500GB (manual)',
    'SERIALDIS1'    => 'Serial del disco original (manual)',
    'ESTADODIS1'    => 'Estado del disco original (manual)',
    // Campos de unidad de almacenamiento instalada (disco 2)
    'TIPODIS2'      => 'Tipo de disco instalado — ej. SSD (manual)',
    'MARCADIS2'     => 'Marca del disco instalado (manual)',
    'MODELODIS2'    => 'Modelo del disco instalado (manual)',
    'CAPACIDADIS2'  => 'Capacidad del disco instalado — ej. 256GB (manual)',
    'SERIALDIS2'    => 'Serial del disco instalado (manual)',
    'ESTADODIS2'    => 'Estado del disco instalado (manual)',
];

$camposInfo = [];
$desconocidos = [];
foreach ($todos as $campo) {
    if (isset($mapa[$campo])) {
        $camposInfo[] = ['campo' => $campo, 'descripcion' => $mapa[$campo], 'conocido' => true];
    } else {
        $desconocidos[] = $campo;
        $camposInfo[] = ['campo' => $campo, 'descripcion' => 'Campo personalizado', 'conocido' => false];
    }
}

// Detectar slots de foto: shapes con fillRef idx="1" + schemeClr accent1
$photoSlots = substr_count($xmlContent, '<a:fillRef idx="1"><a:schemeClr val="accent1"/>');

// Guardar en BD
$upd = $pdo->prepare('UPDATE document_templates SET detected_fields = ?, photo_slots = ? WHERE id = ?');
$upd->execute([json_encode($todos), $photoSlots, $tplId]);
registrarMovimiento('document_templates', $tplId, 'EDITAR',
    "Plantilla «{$tpl['name']}» escaneada: " . count($todos) . " campos y {$photoSlots} espacios de foto detectados", 'Plantilla escaneada');

echo json_encode([
    'ok'            => true,
    'template_id'   => $tplId,
    'campos'        => $camposInfo,
    'total'         => count($todos),
    'desconocidos'  => $desconocidos,
    'photo_slots'   => $photoSlots,
]);
