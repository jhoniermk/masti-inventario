<?php
/**
 * API: Generar contenido de diagnóstico con Ollama qwen3:4b
 * POST: diagnostico_id, descripcion
 * Devuelve JSON con diagnostico_tecnico, procedimiento_realizado, concepto_tecnico
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']); exit;
}

$diagId     = (int)($_POST['diagnostico_id'] ?? 0);
$descripcion = trim($_POST['descripcion'] ?? '');

if (!$diagId || $descripcion === '') {
    echo json_encode(['ok' => false, 'error' => 'Faltan parámetros']); exit;
}

$pdo = getPDO();

// Obtener datos del equipo y la entrada
$stmt = $pdo->prepare(
    'SELECT d.id, d.diagnostico_tecnico, d.procedimiento,
            e.tipo, e.marca, e.modelo, e.serial, e.placa, e.estado AS estado_actual,
            e.dependencia, e.quien_entrega, e.motivo, e.codigo
     FROM diagnosticos d
     JOIN entradas e ON e.id = d.entrada_id
     WHERE d.id = ?'
);
$stmt->execute([$diagId]);
$diag = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$diag) {
    echo json_encode(['ok' => false, 'error' => 'Diagnóstico no encontrado']); exit;
}

// Fecha de hoy en formato largo español
$mesesEs = ['enero','febrero','marzo','abril','mayo','junio',
            'julio','agosto','septiembre','octubre','noviembre','diciembre'];
$fechaHoy = date('j') . ' de ' . $mesesEs[(int)date('n') - 1] . ' de ' . date('Y');

$sistemPrompt = <<<PROMPT
Eres un redactor técnico de soporte de TI de la Universidad Tecnológica del Chocó.
Tu tarea es generar texto profesional para un diagnóstico técnico institucional.

REGLAS OBLIGATORIAS:
- Usa SOLO información real proporcionada por el técnico. No inventes componentes, pruebas, resultados ni valores.
- Menciona la marca, el modelo y el tipo de equipo de forma natural en el texto.
- Usa la fecha proporcionada cuando menciones cuándo se realizó la intervención.
- Redacta en español formal y técnico. Cada campo: máximo 4 oraciones.
- Responde ÚNICAMENTE con un objeto JSON válido, sin texto adicional, sin bloques de código.

Formato de respuesta (JSON estricto, sin texto adicional):
{
  "diagnostico_tecnico": "...",
  "procedimiento_realizado": "...",
  "concepto_tecnico": "...",
  "componentes_retirados": [
    {"tipo": "DISCO HDD", "marca": "WD", "modelo": "WD10JPVX", "capacidad": "1 TB", "placa": "N/A", "serial": "WXK1A38ER57U", "estado": "Lento"}
  ],
  "componentes_instalados": [
    {"tipo": "DISCO SSD", "marca": "SAMSUNG", "modelo": "870 EVO", "capacidad": "512 GB", "placa": "N/A", "serial": "S5YLNX0T123456", "estado": "Instalado Nuevo"}
  ]
}

NOTAS sobre componentes:
- Si la descripción NO menciona reemplazo físico de componentes, devuelve arrays vacíos: "componentes_retirados": [], "componentes_instalados": [].
- Solo extrae componentes que el técnico describió explícitamente (disco, RAM, batería, fuente, etc.).
- Los valores deben ser MAYÚSCULAS, exactamente como el técnico los mencionó o se pueden inferir del contexto.
- "placa" es el número de inventario del componente; usa "N/A" si no se menciona.
PROMPT;

$userPrompt = <<<PROMPT
Genera el diagnóstico técnico para el siguiente equipo y situación:

EQUIPO:
- Ticket: {$diag['codigo']}
- Tipo: {$diag['tipo']}
- Marca: {$diag['marca']}
- Modelo: {$diag['modelo']}
- Serial: {$diag['serial']}
- Placa inventario: {$diag['placa']}
- Dependencia solicitante: {$diag['dependencia']}
- Falla reportada: {$diag['motivo']}

FECHA DE INTERVENCIÓN: {$fechaHoy}

DESCRIPCIÓN DEL TÉCNICO:
{$descripcion}

Instrucciones:
- En "diagnostico_tecnico": describe el estado del equipo mencionando marca y modelo. Usa la fecha de intervención.
- En "procedimiento_realizado": describe las acciones realizadas mencionando los componentes o acciones concretas de la descripción.
- En "concepto_tecnico": emite un concepto técnico final breve con recomendación si aplica.
- En "componentes_retirados": si el técnico menciona haber retirado o reemplazado algún componente físico, extrae su información. Si no, array vacío [].
- En "componentes_instalados": si el técnico menciona haber instalado un componente nuevo, extrae su información. Si no, array vacío [].
- Basa todo en la información anterior. No inventes datos que el técnico no mencionó.
PROMPT;

$payload = [
    'model'    => 'qwen3:4b',
    'messages' => [
        ['role' => 'system', 'content' => $sistemPrompt],
        ['role' => 'user',   'content' => $userPrompt],
    ],
    'stream'  => false,
    'think'   => false,
    'format'  => 'json',
    'options' => [
        'temperature' => 0.3,
        'num_predict' => 1200,
    ],
];

$ch = curl_init('http://127.0.0.1:11434/api/chat');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 180,
]);

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || $response === false) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo conectar con Ollama: ' . $curlErr]); exit;
}

$ollamaData = json_decode($response, true);
if (!$ollamaData) {
    echo json_encode(['ok' => false, 'error' => 'Respuesta inválida de Ollama']); exit;
}

$content = $ollamaData['message']['content'] ?? '';

// Limpiar bloques <think>...</think> por si acaso
$content = preg_replace('/<think>.*?<\/think>/si', '', $content);
$content = trim($content);

// Extraer JSON de la respuesta
if (preg_match('/\{.*\}/s', $content, $m)) {
    $content = $m[0];
}

$campos = json_decode($content, true);

if (!$campos || !isset($campos['diagnostico_tecnico'])) {
    echo json_encode([
        'ok' => false,
        'error' => 'Ollama no devolvió el formato JSON esperado',
        'raw' => mb_substr($content, 0, 500),
    ]); exit;
}

echo json_encode([
    'ok'                    => true,
    'diagnostico_tecnico'   => $campos['diagnostico_tecnico']   ?? '',
    'procedimiento_realizado' => $campos['procedimiento_realizado'] ?? '',
    'concepto_tecnico'      => $campos['concepto_tecnico']      ?? '',
    'componentes_retirados'  => $campos['componentes_retirados']  ?? [],
    'componentes_instalados' => $campos['componentes_instalados'] ?? [],
    'equipo' => [
        'tipo'   => $diag['tipo'],
        'marca'  => $diag['marca'],
        'modelo' => $diag['modelo'],
        'serial' => $diag['serial'],
        'placa'  => $diag['placa'],
        'estado' => $diag['estado_actual'],
        'codigo' => $diag['codigo'],
        'dependencia' => $diag['dependencia'],
    ],
]);
