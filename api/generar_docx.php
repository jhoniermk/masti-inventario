<?php
/**
 * API: Generar DOCX a partir de una plantilla institucional
 * POST: diagnostico_id, template_id, componentes_retirados (JSON), componentes_instalados (JSON)
 * Devuelve JSON con doc_id, url_editor (ONLYOFFICE), path_relativo
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']); exit;
}

$diagId   = (int)($_POST['diagnostico_id'] ?? 0);
$tplId    = (int)($_POST['template_id']    ?? 0);
$compRetJson  = $_POST['componentes_retirados']  ?? '[]';
$compInstJson = $_POST['componentes_instalados'] ?? '[]';
$compRetirados  = json_decode($compRetJson,  true) ?: [];
$compInstalados = json_decode($compInstJson, true) ?: [];
// Campos manuales (firma, usuario, cargo, etc.)
$camposManualesJson = $_POST['custom_fields'] ?? '{}';
$camposManuales     = json_decode($camposManualesJson, true) ?: [];

if (!$diagId || !$tplId) {
    echo json_encode(['ok' => false, 'error' => 'Faltan parámetros obligatorios']); exit;
}

$pdo = getPDO();

// Cargar plantilla
$tpl = $pdo->prepare('SELECT * FROM document_templates WHERE id = ?');
$tpl->execute([$tplId]);
$plantilla = $tpl->fetch(PDO::FETCH_ASSOC);
if (!$plantilla) {
    echo json_encode(['ok' => false, 'error' => 'Plantilla no encontrada']); exit;
}

// Cargar diagnóstico + equipo
$stmt = $pdo->prepare(
    'SELECT d.id, e.tipo, e.marca, e.modelo, e.serial, e.placa,
            e.estado AS estado_actual, e.dependencia, e.codigo,
            e.quien_entrega, e.motivo, e.fecha_ingreso
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE d.id = ?'
);
$stmt->execute([$diagId]);
$diag = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$diag) {
    echo json_encode(['ok' => false, 'error' => 'Diagnóstico no encontrado']); exit;
}

// ── Discos de Insumos elegidos: cada disco solo puede usarse UNA vez ─────────
// Se valida antes de generar nada, para no crear un documento cuyo disco no se pueda registrar.
// (Se permite volver a generar el documento del mismo diagnóstico con el mismo disco: no cuenta como otro uso.)
require_once __DIR__ . '/../includes/insumos_helpers.php';
$discosAUsar = [];
$pedidos = json_decode($_POST['insumos_usados'] ?? '[]', true);
if (is_array($pedidos)) {
    $qDisco = $pdo->prepare('SELECT id, tipo, marca, modelo, capacidad_gb, serial FROM insumos WHERE id = ?');
    $qUso   = $pdo->prepare('SELECT diagnostico_id, rol, ticket, placa FROM insumos_usos WHERE insumo_id = ?');
    foreach ($pedidos as $u) {
        $rol  = $u['rol'] ?? '';
        $idIn = (int)($u['insumo_id'] ?? 0);
        if (!in_array($rol, ['Disco original', 'Disco instalado'], true) || $idIn <= 0 || isset($discosAUsar[$idIn])) continue;
        $qDisco->execute([$idIn]);
        $d = $qDisco->fetch(PDO::FETCH_ASSOC);
        if (!$d) continue;
        $qUso->execute([$idIn]);
        $uso = $qUso->fetch(PDO::FETCH_ASSOC);
        $yaRegistrado = false;
        if ($uso) {
            if ((int)$uso['diagnostico_id'] !== $diagId || $uso['rol'] !== $rol) {
                echo json_encode(['ok' => false, 'error' =>
                    "El disco {$d['tipo']} {$d['marca']} {$d['modelo']} (serial {$d['serial']}) ya fue usado como "
                    . mb_strtolower($uso['rol']) . " en el ticket {$uso['ticket']}"
                    . ($uso['placa'] !== '' ? " (placa {$uso['placa']})" : '') . '. Un disco solo puede usarse una vez.']);
                exit;
            }
            $yaRegistrado = true;
        }
        $discosAUsar[$idIn] = ['disco' => $d, 'rol' => $rol, 'ya' => $yaRegistrado];
    }
}

$basePath = __DIR__ . '/../';
$tplPath  = $basePath . $plantilla['original_path'];

if (!file_exists($tplPath)) {
    echo json_encode(['ok' => false, 'error' => 'Plantilla no encontrada: ' . $plantilla['original_path']]); exit;
}

// Fechas formateadas
$mesesEs    = ['enero','febrero','marzo','abril','mayo','junio',
               'julio','agosto','septiembre','octubre','noviembre','diciembre'];
// Fecha del documento: la elegida en el calendario del asistente (AAAA-MM-DD); si no es válida, hoy
$fechaDoc = DateTime::createFromFormat('!Y-m-d', (string)($_POST['fecha_doc'] ?? ''));
if (!$fechaDoc || $fechaDoc->format('Y-m-d') !== ($_POST['fecha_doc'] ?? '')) $fechaDoc = new DateTime('today');
$hoyCorto   = $fechaDoc->format('d-m-Y');
$hoyLargo   = $fechaDoc->format('j') . ' de ' . $mesesEs[(int)$fechaDoc->format('n') - 1] . ' de ' . $fechaDoc->format('Y');

// Nombre del archivo generado
$outName = 'DIAG_' . $diag['codigo'] . '_' . date('Ymd_His') . '.docx';
$outDir  = $basePath . 'storage/docs/generados/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);
$outPath = $outDir . $outName;

// Copiar plantilla → archivo generado
copy($tplPath, $outPath);

// ─────────────────────────────────────────────────────────
//  MANIPULACIÓN XML DEL DOCX
// ─────────────────────────────────────────────────────────
$NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

$zip = new ZipArchive();
if ($zip->open($outPath) !== true) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo abrir el DOCX']); exit;
}

$docXml    = $zip->getFromName('word/document.xml');
$headerXml = $zip->getFromName('word/header1.xml') ?: '';
$footerXml = $zip->getFromName('word/footer1.xml') ?: '';
$zip->close();

// Contar imágenes antes para verificación posterior
$imgCountOrig = substr_count($docXml, 'r:embed=');

// ═══════════════════════════════════════════════════════════
//  PASO PLACEHOLDER A: Reemplazar {{CAMPO}} en el XML crudo
//  Funciona cuando el placeholder está en un solo w:r
// ═══════════════════════════════════════════════════════════
$equipoDesc = trim(($diag['tipo'] ?? '') . ' ' . ($diag['marca'] ?? '') . ' ' . ($diag['modelo'] ?? ''));
$camposPlaceholder = [
    // Ticket / fechas
    '{{TICKET}}'        => $diag['codigo']        ?? '',
    '{{FECHA_LARGA}}'   => $hoyLargo,
    '{{FECHA_CORTA}}'   => $hoyCorto,
    '{{FECHA_HOY}}'     => $hoyLargo,
    '{{DIA}}'           => $fechaDoc->format('d'),
    '{{MES}}'           => $mesesEs[(int)$fechaDoc->format('n') - 1],
    '{{AÑO}}'           => $fechaDoc->format('Y'),
    // Equipo
    '{{TIPO}}'          => $diag['tipo']           ?? '',
    '{{MARCA}}'         => $diag['marca']          ?? '',
    '{{MODELO}}'        => $diag['modelo']         ?? '',
    '{{SERIAL}}'        => $diag['serial']         ?? '',
    '{{PLACA}}'         => $diag['placa']          ?? '',
    '{{ESTADO}}'        => $diag['estado_actual']  ?? '',
    '{{EQUIPO}}'        => $equipoDesc,
    // Entrada
    '{{DEPENDENCIA}}'   => $diag['dependencia']    ?? '',
    '{{QUIEN_ENTREGA}}' => $diag['quien_entrega']  ?? '',
    '{{MOTIVO}}'        => $diag['motivo']         ?? '',
];
// Mezclar campos manuales del wizard (USUARIOELA, CARGO1, TIPODIS1, etc.)
foreach ($camposManuales as $campo => $valor) {
    $camposPlaceholder['{{' . strtoupper(trim($campo)) . '}}'] = (string)$valor;
}

// Reemplazar en XML crudo: tanto {{CAMPO}} como {{ CAMPO }} (con espacios) y alias especiales
// Primero construir versiones con espacios y alias
$camposConEspacios = [];
foreach ($camposPlaceholder as $ph => $val) {
    // Extrae el nombre del campo de {{NOMBRE}}
    $nombre = substr($ph, 2, -2); // quitar {{ y }}
    // Variante con espacios: {{ NOMBRE }}
    $camposConEspacios['{{ ' . $nombre . ' }}'] = $val;
    $camposConEspacios['{{' . $nombre . ' }}']  = $val; // un espacio al final
    $camposConEspacios['{{ ' . $nombre . '}}']  = $val; // un espacio al inicio
}
// Alias especiales del template (nombre visual → campo normalizado)
$aliasEspeciales = [
    '{{ Ticket }}'    => $camposPlaceholder['{{TICKET}}']  ?? '',
    '{{ No. PLACA }}' => $camposPlaceholder['{{PLACA}}']   ?? '',
    '{{No. PLACA}}'   => $camposPlaceholder['{{PLACA}}']   ?? '',
];

$todosLosCampos = array_merge($camposPlaceholder, $camposConEspacios, $aliasEspeciales);
foreach ($todosLosCampos as $ph => $val) {
    $docXml    = str_replace($ph, htmlspecialchars((string)$val, ENT_XML1), $docXml);
    if ($headerXml) $headerXml = str_replace($ph, htmlspecialchars((string)$val, ENT_XML1), $headerXml);
    if ($footerXml) $footerXml = str_replace($ph, htmlspecialchars((string)$val, ENT_XML1), $footerXml);
}

$dom = new DOMDocument('1.0', 'UTF-8');
$dom->preserveWhiteSpace = true;
$dom->formatOutput       = false;
$dom->loadXML($docXml, LIBXML_PARSEHUGE | LIBXML_NONET);

$xp = new DOMXPath($dom);
$xp->registerNamespace('w',  $NS);
$xp->registerNamespace('mc', 'http://schemas.openxmlformats.org/markup-compatibility/2006');

// ── Función: texto completo de un nodo ───────────────────
function nodoTexto(DOMXPath $xp, DOMNode $nodo): string {
    $ts = $xp->query('.//w:t', $nodo);
    $s  = '';
    foreach ($ts as $t) $s .= $t->nodeValue;
    return trim($s);
}

// ── Función: el párrafo contiene imágenes/dibujos ────────
function paraConImagen(DOMXPath $xp, DOMElement $p): bool {
    return $xp->query('.//w:drawing | .//w:pict | .//w:object', $p)->length > 0;
}

// ── Función: reemplazar texto de un párrafo ──────────────
function reemplazarParrafo(DOMElement $para, string $nuevoTexto, DOMDocument $dom, DOMXPath $xp): void {
    if (paraConImagen($xp, $para)) return; // Nunca tocar párrafos con imágenes

    $NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    // Guardar propiedades del primer run
    $rPr    = null;
    $pPrClone = null;
    // Formato del texto real: el primer run con texto visible, no un espacio suelto (que puede traer otro color)
    $primRun = $xp->query('w:r[w:t[normalize-space(.) != ""]]', $para)->item(0)
            ?? $xp->query('w:r', $para)->item(0);
    if ($primRun) {
        $rPrNodo = $xp->query('w:rPr', $primRun)->item(0);
        if ($rPrNodo) $rPr = $rPrNodo->cloneNode(true);
    }
    // Preservar propiedades de párrafo (alineación, espaciado, etc.)
    $pPr = $xp->query('w:pPr', $para)->item(0);
    if ($pPr) $pPrClone = $pPr->cloneNode(true);

    // Eliminar todo el contenido excepto w:pPr
    $children = [];
    foreach ($para->childNodes as $child) $children[] = $child;
    foreach ($children as $child) {
        if ($child instanceof DOMElement && $child->localName !== 'pPr') {
            $para->removeChild($child);
        }
    }
    // Restaurar pPr si fue eliminado
    if ($pPrClone && !$xp->query('w:pPr', $para)->item(0)) {
        $para->insertBefore($pPrClone, $para->firstChild);
    }

    // Crear nuevo run con el texto
    $newRun = $dom->createElementNS($NS, 'w:r');
    if ($rPr) $newRun->appendChild($rPr);
    $newT = $dom->createElementNS($NS, 'w:t');
    $newT->nodeValue = $nuevoTexto;
    $newT->setAttribute('xml:space', 'preserve');
    $newRun->appendChild($newT);
    $para->appendChild($newRun);
}

// ── Función: siguiente párrafo hermano en w:body ─────────
function siguienteParrafo(DOMElement $para): ?DOMElement {
    $next = $para->nextSibling;
    while ($next) {
        if ($next instanceof DOMElement && $next->localName === 'p') return $next;
        $next = $next->nextSibling;
    }
    return null;
}

// ── Función: reemplazar fechas en un texto ────────────────
function reemplazarFechas(string $txt, string $hoyCorto, string $hoyLargo): string {
    // Formato largo: "27 de julio de 2026"
    $meses = 'enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre';
    $txt = preg_replace('/\b\d{1,2}\s+de\s+(' . $meses . ')\s+de\s+\d{4}/ui', $hoyLargo, $txt);
    // Formato corto: "27-07-2026" o "27/07/2026"
    $txt = preg_replace('/\b\d{1,2}[-\/]\d{1,2}[-\/]\d{4}\b/', $hoyCorto, $txt);
    // Formato Word: "27 de julio" sin año seguido de "2026"
    $txt = preg_replace('/\b\d{1,2}\s+de\s+(' . $meses . ')\b(?!\s+de\s+\d{4})/ui', $hoyLargo, $txt);
    return $txt;
}

// ═══════════════════════════════════════════════════════════
//  PASO PLACEHOLDER B: Reemplazar {{CAMPO}} a nivel de párrafo
//  Cubre placeholders que Word dividió entre varios w:r
// ═══════════════════════════════════════════════════════════
if (strpos($docXml, '{{') !== false) {
    $parasBody = $xp->query('//w:body//w:p');
    foreach ($parasBody as $pb) {
        if (paraConImagen($xp, $pb)) continue;
        $fullTxt = nodoTexto($xp, $pb);
        if (strpos($fullTxt, '{{') === false) continue;
        $nuevTxt = $fullTxt;
        foreach ($todosLosCampos as $ph => $val) {
            $nuevTxt = str_replace($ph, (string)$val, $nuevTxt);
        }
        if ($nuevTxt !== $fullTxt) {
            reemplazarParrafo($pb, $nuevTxt, $dom, $xp);
        }
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO 0: Reemplazar datos en párrafos de texto libre
//  (ticket, fechas, dependencia en el párrafo introductorio)
// ═══════════════════════════════════════════════════════════
$todosParrafos = $xp->query('//w:body//w:p');
foreach ($todosParrafos as $p) {
    if (paraConImagen($xp, $p)) continue;

    $txt = nodoTexto($xp, $p);
    if ($txt === '') continue;

    $original = $txt;

    // Reemplazar número de ticket antiguo
    $txt = preg_replace('/\(Ticket\s+[\w\-\/\.]+\)/u', '(Ticket ' . $diag['codigo'] . ')', $txt);

    // Reemplazar fechas
    $txt = reemplazarFechas($txt, $hoyCorto, $hoyLargo);

    // Reemplazar dependencia en párrafo introductorio
    // Variante A: "...el (Ticket X), de [DepOld]..." → poner dependencia real
    if (strpos($txt, '(Ticket ' . $diag['codigo'] . ')') !== false) {
        $txt = preg_replace(
            '/\(Ticket\s+' . preg_quote($diag['codigo'], '/') . '\),\s*de\s+[^,\.]+/u',
            '(Ticket ' . $diag['codigo'] . '), de ' . $diag['dependencia'],
            $txt
        );
    }

    if ($txt !== $original) {
        reemplazarParrafo($p, $txt, $dom, $xp);
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO 1: Rellenar tabla del equipo
// ═══════════════════════════════════════════════════════════
$tbls = $xp->query('//w:body/w:tbl');
foreach ($tbls as $tbl) {
    $headerText = '';
    foreach ($xp->query('.//w:tr[1]//w:t', $tbl) as $t) $headerText .= ' ' . $t->nodeValue;

    if (stripos($headerText, 'EQUIPO') === false &&
        stripos($headerText, 'MARCA')  === false) continue;

    $filas = $xp->query('.//w:tr', $tbl);
    for ($ri = 1; $ri < $filas->length; $ri++) {
        $fila   = $filas->item($ri);
        $celdas = $xp->query('.//w:tc', $fila);
        if ($celdas->length < 4) continue;

        $rowText = '';
        foreach ($celdas as $c) $rowText .= nodoTexto($xp, $c) . '|';
        if (stripos($rowText, 'EQUIPO') !== false && stripos($rowText, 'MARCA') !== false) continue;
        if (trim(str_replace('|', '', $rowText)) === '') continue;

        $n = $celdas->length;
        if ($n >= 7) {
            $map = [1 => $diag['tipo'], 2 => $diag['marca'], 3 => $diag['modelo'],
                    4 => $diag['serial'], 5 => $diag['placa'], 6 => $diag['estado_actual']];
        } elseif ($n >= 6) {
            $map = [1 => $diag['tipo'], 2 => $diag['modelo'],
                    3 => $diag['serial'], 4 => $diag['placa'], 5 => $diag['estado_actual']];
        } elseif ($n >= 5) {
            $map = [1 => $diag['marca'], 2 => $diag['modelo'],
                    3 => $diag['serial'], 4 => $diag['placa']];
        } else {
            $map = [];
        }

        foreach ($map as $idx => $valor) {
            if ($celdas->length <= $idx) continue;
            $paras = $xp->query('.//w:p', $celdas->item($idx));
            if ($paras->length > 0) {
                reemplazarParrafo($paras->item(0), mb_strtoupper((string)($valor ?? '')), $dom, $xp);
            }
        }
        break;
    }
    break; // Solo primera tabla de equipo
}

// ═══════════════════════════════════════════════════════════
//  PASO 1.5: Rellenar tablas de componentes (TIPO DE UNIDAD)
//  Tabla 2 = componentes retirados, Tabla 3 = instalados
// ═══════════════════════════════════════════════════════════
if (!empty($compRetirados) || !empty($compInstalados)) {
    $compTblIdx  = 0; // 0 = retirados, 1 = instalados
    $compDataSets = [$compRetirados, $compInstalados];

    $allTbls = $xp->query('//w:body/w:tbl');
    foreach ($allTbls as $tbl) {
        $hdrRow1 = '';
        foreach ($xp->query('.//w:tr[1]//w:t', $tbl) as $t) $hdrRow1 .= ' ' . $t->nodeValue;
        if (stripos($hdrRow1, 'TIPO DE UNIDAD') === false) continue;
        if ($compTblIdx > 1) break;

        $compData = $compDataSets[$compTblIdx];
        $compTblIdx++;
        if (empty($compData)) continue;

        $filasTbl = $xp->query('.//w:tr', $tbl);
        // Trabajar sobre la fila de datos (index 1)
        $dataRow = $filasTbl->item(1);
        if (!$dataRow) continue;

        foreach ($compData as $ci => $comp) {
            // Usar fila 1 como plantilla para el primer componente, clonar para adicionales
            if ($ci === 0) {
                $fila = $dataRow;
            } else {
                $fila = $dataRow->cloneNode(true);
                $dataRow->parentNode->insertBefore($fila, $dataRow->nextSibling);
            }

            $celdas = $xp->query('.//w:tc', $fila);
            // Columnas: 0=No, 1=tipo, 2=marca, 3=modelo, 4=capacidad, 5=placa, 6=serial, 7=estado
            $compMap = [
                0 => (string)($ci + 1),
                1 => mb_strtoupper($comp['tipo']     ?? ''),
                2 => mb_strtoupper($comp['marca']    ?? ''),
                3 => mb_strtoupper($comp['modelo']   ?? ''),
                4 => mb_strtoupper($comp['capacidad']?? ''),
                5 => mb_strtoupper($comp['placa']    ?? 'N/A'),
                6 => mb_strtoupper($comp['serial']   ?? ''),
                7 => mb_strtoupper($comp['estado']   ?? ''),
            ];
            foreach ($compMap as $idx => $val) {
                if ($celdas->length <= $idx) continue;
                $paras = $xp->query('.//w:p', $celdas->item($idx));
                if ($paras->length > 0) {
                    reemplazarParrafo($paras->item(0), $val, $dom, $xp);
                }
            }
        }
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO 3: Guardar XML en el ZIP
//          Verificar que las imágenes no se perdieron
// ═══════════════════════════════════════════════════════════
$nuevoXml = $dom->saveXML();

// Si se perdieron referencias a imágenes, hacer fallback
$imgCountNew = substr_count($nuevoXml, 'r:embed=');
if ($imgCountOrig > 0 && $imgCountNew < $imgCountOrig) {
    // Fallback: escribir XML preservando drawing elements originales
    // Buscar todos los bloques w:drawing del XML original e inyectarlos en el nuevo
    preg_match_all('/<w:drawing[\s\S]*?<\/w:drawing>/U', $docXml, $drawOrig);
    preg_match_all('/<w:drawing[\s\S]*?<\/w:drawing>/U', $nuevoXml, $drawNew);
    if (count($drawOrig[0]) > count($drawNew[0])) {
        // Simple fallback: usar el XML original para secciones sin tocar
        // y solo aplicar los cambios de texto por regex
        $nuevoXml = $docXml;
        // Reemplazar ticket en crudo (texto puede estar en un solo w:t)
        $nuevoXml = preg_replace('/\(Ticket\s+[\w\-\/\.]+\)/', '(Ticket ' . htmlspecialchars($diag['codigo'], ENT_XML1) . ')', $nuevoXml);
        $nuevoXml = preg_replace('/\b\d{1,2}[-\/]\d{1,2}[-\/]\d{4}\b/', $hoyCorto, $nuevoXml);
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO C: Reemplazar shapes azules (accent1) con fotos de evidencia
// ═══════════════════════════════════════════════════════════
$fotos = [];
if (!empty($_FILES['evidencias']['tmp_name'])) {
    $tmp   = $_FILES['evidencias']['tmp_name'];
    $names = $_FILES['evidencias']['name'];
    if (is_array($tmp)) {
        foreach ($tmp as $i => $t) {
            if ($t && is_uploaded_file($t)) {
                $fotos[] = ['tmp' => $t, 'name' => $names[$i]];
            }
        }
    } elseif (is_uploaded_file($tmp)) {
        $fotos[] = ['tmp' => $tmp, 'name' => $names];
    }
}

if (!empty($fotos)) {
    // Leer rels actuales del documento
    $zip3 = new ZipArchive();
    $zip3->open($outPath);
    $relsXml = $zip3->getFromName('word/_rels/document.xml.rels');
    $zip3->close();

    // Encontrar el rId más alto existente
    preg_match_all('/Id="rId(\d+)"/', $relsXml, $rmatch);
    $maxRid = $rmatch[1] ? max(array_map('intval', $rmatch[1])) : 10;

    // Patrón exacto de un shape azul (accent1 fillRef idx=1) dentro de <w:drawing>
    $shapePattern = '/<w:drawing>(?:(?!<w:drawing>)[\s\S])*?<a:fillRef idx="1"><a:schemeClr val="accent1"\/>(?:(?!<\/w:drawing>)[\s\S])*?<\/w:drawing>/';
    preg_match_all($shapePattern, $nuevoXml, $shapeMatches, PREG_OFFSET_CAPTURE);

    // Orden de lectura: por fila (párrafos cercanos = misma fila) y de izquierda a derecha.
    // En la plantilla los espacios están en el XML de derecha a izquierda.
    $espacios = [];
    foreach ($shapeMatches[0] as [$dibujo, $offset]) {
        $parrafo = preg_match_all('/<w:p[ >]/', substr($nuevoXml, 0, $offset));
        $posX    = preg_match('/<wp:positionH[^>]*><wp:posOffset>(-?\d+)</', $dibujo, $mh) ? (int)$mh[1] : 0;
        $espacios[] = ['dibujo' => $dibujo, 'parrafo' => $parrafo, 'x' => $posX];
    }
    usort($espacios, fn($a, $b) => $a['parrafo'] <=> $b['parrafo']);
    $fila = 0; $anterior = null;
    foreach ($espacios as &$e) {
        if ($anterior !== null && $e['parrafo'] - $anterior > 3) $fila++;   // salto grande = nueva fila
        $anterior = $e['parrafo'];
        $e['fila'] = $fila;
    }
    unset($e);
    usort($espacios, fn($a, $b) => [$a['fila'], $a['x']] <=> [$b['fila'], $b['x']]);
    $blueShapes = array_column($espacios, 'dibujo');

    $zip4 = new ZipArchive();
    $zip4->open($outPath);
    $newRels = '';

    foreach ($fotos as $idx => $foto) {
        if ($idx >= count($blueShapes)) break;

        // Tipo MIME → extensión
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $foto['tmp']);
        finfo_close($finfo);
        $extMap = ['image/jpeg'=>'jpeg','image/jpg'=>'jpeg','image/png'=>'png',
                   'image/gif'=>'gif','image/webp'=>'webp'];
        $ext = $extMap[$mime] ?? 'jpeg';

        // Nombre único de la imagen dentro del zip
        $imgRid     = 'rId' . ($maxRid + $idx + 1);
        $imgZipName = 'word/media/evidencia_' . ($idx + 1) . '.' . $ext;
        $zip4->addFile($foto['tmp'], $imgZipName);

        // Extraer cx/cy del shape original para mantener el tamaño
        preg_match('/<wp:extent cx="(\d+)" cy="(\d+)"/', $blueShapes[$idx], $sizeM);
        $cx = $sizeM[1] ?? '1983644';
        $cy = $sizeM[2] ?? '1578634';

        // Extraer posición del anchor original
        preg_match('/<wp:positionH[^>]*><wp:posOffset>(-?\d+)<\/wp:posOffset>/', $blueShapes[$idx], $posHM);
        preg_match('/<wp:positionV[^>]*><wp:posOffset>(-?\d+)<\/wp:posOffset>/', $blueShapes[$idx], $posVM);
        preg_match('/relativeHeight="(\d+)"/', $blueShapes[$idx], $heightM);
        preg_match('/relativeFrom="(\w+)"[^>]*>\s*<wp:posOffset>' . preg_quote($posHM[1] ?? '0', '/') . '/', $blueShapes[$idx], $relHM);
        $posH     = $posHM[1] ?? '0';
        $posV     = $posVM[1] ?? '0';
        $relH     = 'column';
        $relV     = 'paragraph';
        $relHeight = $heightM[1] ?? '251672576';

        // Extraer relativeFrom de positionH y positionV
        if (preg_match('/<wp:positionH relativeFrom="([^"]+)"/', $blueShapes[$idx], $rfhM)) $relH = $rfhM[1];
        if (preg_match('/<wp:positionV relativeFrom="([^"]+)"/', $blueShapes[$idx], $rfvM)) $relV = $rfvM[1];

        $picId  = $maxRid + $idx + 100;
        $newDrawing = <<<XML
<w:drawing><wp:anchor distT="0" distB="0" distL="114300" distR="114300" simplePos="0" relativeHeight="{$relHeight}" behindDoc="0" locked="0" layoutInCell="1" allowOverlap="1"><wp:simplePos x="0" y="0"/><wp:positionH relativeFrom="{$relH}"><wp:posOffset>{$posH}</wp:posOffset></wp:positionH><wp:positionV relativeFrom="{$relV}"><wp:posOffset>{$posV}</wp:posOffset></wp:positionV><wp:extent cx="{$cx}" cy="{$cy}"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/><wp:docPr id="{$picId}" name="Evidencia {$idx}"/><wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="{$picId}" name="Evidencia {$idx}"/><pic:cNvPicPr><a:picLocks noChangeAspect="1"/></pic:cNvPicPr></pic:nvPicPr><pic:blipFill><a:blip r:embed="{$imgRid}" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="{$cx}" cy="{$cy}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:anchor></w:drawing>
XML;

        $nuevoXml = str_replace($blueShapes[$idx], trim($newDrawing), $nuevoXml);

        // Acumular nueva relación
        $imgType = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
        $newRels .= "\n  " . '<Relationship Id="' . $imgRid . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" '
            . 'Target="media/evidencia_' . ($idx + 1) . '.' . $ext . '"/>';
    }

    // Insertar nuevas relaciones antes del cierre </Relationships>
    if ($newRels) {
        $relsXml = str_replace('</Relationships>', $newRels . "\n</Relationships>", $relsXml);
        $zip4->deleteName('word/_rels/document.xml.rels');
        $zip4->addFromString('word/_rels/document.xml.rels', $relsXml);
    }
    $zip4->close();
}

// ═══════════════════════════════════════════════════════════
//  Limpieza de la hoja de evidencias (siempre, haya o no fotos)
//   - Se elimina el marco rojo de guía.
//   - Se eliminan los recuadros azules que no recibieron foto.
//   - Los que recibieron foto quedan solo con la imagen (sin el respaldo azul de VML).
// ═══════════════════════════════════════════════════════════
$bloqueAC = '/<mc:AlternateContent>(?:(?!<mc:AlternateContent>)[\s\S])*?<\/mc:AlternateContent>/';
$limpio = preg_replace_callback($bloqueAC, function ($m) {
    $b = $m[0];
    $esMarcoRojo = str_contains($b, 'wps:wsp') && !str_contains($b, 'pic:pic') && !str_contains($b, '<w:txbxContent')
        && preg_match('/<a:ln[^>]*>\s*<a:solidFill>\s*<a:srgbClr val="FF0000"\/>/i', $b);
    if ($esMarcoRojo) return '';
    if (str_contains($b, '<a:fillRef idx="1"><a:schemeClr val="accent1"/>')) return '';
    if (str_contains($b, 'name="Evidencia ') && preg_match('/<w:drawing>[\s\S]*?<\/w:drawing>/', $b, $dr)) return $dr[0];
    return $b;
}, $nuevoXml);
if ($limpio !== null) $nuevoXml = $limpio;

// Recuadros azules sueltos (sin el envoltorio AlternateContent) que sigan sin foto
$patronAzul = '/<w:drawing>(?:(?!<w:drawing>)[\s\S])*?<a:fillRef idx="1"><a:schemeClr val="accent1"\/>(?:(?!<\/w:drawing>)[\s\S])*?<\/w:drawing>/';
$limpio = preg_replace($patronAzul, '', $nuevoXml);
if ($limpio !== null) $nuevoXml = $limpio;

// Encabezado/pie: reemplazo por párrafo para marcadores partidos entre runs
foreach (['headerXml', 'footerXml'] as $varParte) {
    if (!$$varParte || strpos(strip_tags($$varParte), '{{') === false) continue;
    $domH = new DOMDocument('1.0', 'UTF-8');
    $domH->preserveWhiteSpace = true;
    if (!@$domH->loadXML($$varParte, LIBXML_PARSEHUGE | LIBXML_NONET)) continue;
    $xpH = new DOMXPath($domH);
    $xpH->registerNamespace('w', $NS);
    foreach ($xpH->query('//w:p') as $ph) {
        if (paraConImagen($xpH, $ph)) continue;
        $txtH = nodoTexto($xpH, $ph);
        if (strpos($txtH, '{{') === false) continue;
        $nuevoH = $txtH;
        foreach ($todosLosCampos as $phd => $valH) $nuevoH = str_replace($phd, (string)$valH, $nuevoH);
        if ($nuevoH !== $txtH) reemplazarParrafo($ph, $nuevoH, $domH, $xpH);
    }
    $$varParte = $domH->saveXML();
}

$zip2 = new ZipArchive();
$zip2->open($outPath);
$zip2->deleteName('word/document.xml');
$zip2->addFromString('word/document.xml', $nuevoXml);
if ($headerXml) {
    $zip2->deleteName('word/header1.xml');
    $zip2->addFromString('word/header1.xml', $headerXml);
}
if ($footerXml) {
    $zip2->deleteName('word/footer1.xml');
    $zip2->addFromString('word/footer1.xml', $footerXml);
}
$zip2->close();

// ═══════════════════════════════════════════════════════════
//  PASO 4: Registrar en generated_documents
// ═══════════════════════════════════════════════════════════
$relPath    = 'storage/docs/generados/' . $outName;
$fieldValues = json_encode([
    'componentes_retirados'  => $compRetirados,
    'componentes_instalados' => $compInstalados,
    'equipo_tipo'    => $diag['tipo'],
    'equipo_marca'   => $diag['marca'],
    'equipo_modelo'  => $diag['modelo'],
    'equipo_serial'  => $diag['serial'],
    'equipo_placa'   => $diag['placa'],
    'dependencia'    => $diag['dependencia'],
    'fecha_generado' => $hoyLargo,
]);

$ins = $pdo->prepare(
    'INSERT INTO generated_documents (template_id, diagnostico_id, document_path, field_values, created_by)
     VALUES (?, ?, ?, ?, ?)'
);
$ins->execute([$tplId, $diagId, $relPath, $fieldValues, 'Sistema']);
$docId = $pdo->lastInsertId();
registrarMovimiento('generated_documents', (int)$docId, 'CREAR',
    "Documento {$outName} generado para el ticket {$diag['codigo']} (plantilla ID {$tplId})");

// ═══════════════════════════════════════════════════════════
//  Discos de Insumos usados en este documento
//  Se guarda una copia de los datos del disco (leída de la BD, no del navegador)
// ═══════════════════════════════════════════════════════════
// (ya validados arriba: ninguno está usado en otro diagnóstico)
if ($discosAUsar) {
    $insUso = $pdo->prepare(
        'INSERT INTO insumos_usos
            (insumo_id, rol, tipo, marca, modelo, capacidad_gb, serial,
             diagnostico_id, ticket, placa, template_id, plantilla, documento_id, documento, usuario)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($discosAUsar as $item) {
        if ($item['ya']) continue;   // ya estaba registrado para este diagnóstico: no cuenta como otro uso
        $d = $item['disco']; $rol = $item['rol'];
        try {
            $insUso->execute([
                $d['id'], $rol, $d['tipo'], $d['marca'], $d['modelo'], $d['capacidad_gb'], $d['serial'],
                $diagId, $diag['codigo'], $diag['placa'], $tplId, $plantilla['name'], (int)$docId, $outName,
                $_SESSION['usuario'] ?? 'admin',
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') continue;   // otro usuario lo registró al mismo tiempo: la restricción única lo impide
            throw $e;
        }
        registrarMovimiento('insumos', (int)$d['id'], 'EDITAR',
            "Disco {$d['tipo']} {$d['marca']} {$d['modelo']} " . formatearCapacidad((int)$d['capacidad_gb'])
            . " (serial {$d['serial']}) usado como {$rol} en el ticket {$diag['codigo']}, equipo con placa {$diag['placa']}, con la plantilla «{$plantilla['name']}»",
            'Disco usado en diagnóstico');
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO 4b: Convertir a PDF con LibreOffice headless
// ═══════════════════════════════════════════════════════════
$pdfOk      = false;
$pdfRelPath = null;
$loExe = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';
if (file_exists($loExe) && function_exists('exec')) {
    $outDir  = dirname($outPath);
    $pdfName = substr($outName, 0, -5) . '.pdf';
    $pdfPath = $outDir . DIRECTORY_SEPARATOR . $pdfName;
    $cmd     = '"' . $loExe . '" --headless --convert-to pdf --outdir "'
             . $outDir . '" "' . $outPath . '"';
    exec($cmd, $loOut, $exitCode);
    if ($exitCode === 0 && file_exists($pdfPath)) {
        $pdfOk      = true;
        $pdfRelPath = 'storage/docs/generados/' . $pdfName;
    }
}

// ═══════════════════════════════════════════════════════════
//  PASO 5: URL para ONLYOFFICE
// ═══════════════════════════════════════════════════════════
$docUrl      = 'http://host.docker.internal/masti-inventario/' . $relPath;
$callbackUrl = 'http://host.docker.internal/masti-inventario/api/onlyoffice-callback-ia.php'
             . '?doc_id=' . $docId . '&file=' . urlencode($outName);
$docKey      = 'masti_ia_' . $docId . '_' . md5($outPath . time());

echo json_encode([
    'ok'           => true,
    'doc_id'       => $docId,
    'archivo'      => $outName,
    'path'         => $relPath,
    'doc_url'      => $docUrl,
    'callback_url' => $callbackUrl,
    'doc_key'      => $docKey,
    'img_preservadas' => $imgCountNew >= $imgCountOrig,
    'pdf_ok'       => $pdfOk,
    'pdf_path'     => $pdfRelPath,
]);
