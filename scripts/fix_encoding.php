<?php
/**
 * fix_encoding.php – Corrige doble encoding UTF-8 en MASTI
 *
 * PROBLEMA: utf8mb4_unicode_ci trata LIKE '%Ã%' como accent-insensitive
 * SOLUCIÓN: Detección por HEX() de bytes exactos
 *
 * Tipo 1 (Latin-1 → UTF-8): "RamÃ­rez" → bytes c3 83 en almacenamiento
 *   Detectar: HEX(col) LIKE '%C383%'
 *   Fix:      CONVERT(BINARY(CONVERT(col USING latin1)) USING utf8mb4)
 *
 * Tipo 2 (CP850 → UTF-8): "Gesti├│n" → bytes e2 94 9c en almacenamiento
 *   Detectar: HEX(col) LIKE '%E2949C%'
 *   Fix:      CONVERT(BINARY(CONVERT(col USING cp850)) USING utf8mb4)
 *
 * Uso:
 *   php scripts/fix_encoding.php           → simulación (sin cambios)
 *   php scripts/fix_encoding.php --apply   → aplica correcciones
 */
require_once __DIR__ . '/../config/database.php';

$dryRun = !in_array('--apply', $argv ?? []);
$pdo    = getPDO();

$columnas = [
    'prestamos'    => ['persona_recibe','dependencia_destino','dependencia_origen','persona_entrega','observaciones','accesorios'],
    'entradas'     => ['dependencia','quien_entrega','cargo','motivo','accesorios','observaciones'],
    'salidas'      => ['persona_recibe','dependencia_destino','cargo_recibe','accesorios_entregados','observaciones'],
    'computadores' => ['procesador','observaciones'],
    'diagnosticos' => ['diagnostico_tecnico','procedimiento'],
    'movimientos'  => ['descripcion','usuario'],
    'document_fields'    => ['label','placeholder'],
    'document_templates' => ['name','description','created_by'],
];

// Patrones HEX para detección exacta de bytes
$tipos = [
    // Tipo Latin-1: el byte 0xC3 (inicio de secuencia UTF-8) fue almacenado como carácter
    //   Ã (U+00C3) y recodificado: sus bytes c3 83 aparecen en el HEX del campo
    'latin1' => 'C383',
    // Tipo CP850: ├ (U+251C) en UTF-8 = e2 94 9c aparece cuando el byte 0xC3
    //   de CP850 fue recodificado a UTF-8 como ├
    'cp850'  => 'E2949C',
];

if ($dryRun) {
    echo "=== SIMULACIÓN (sin cambios reales) ===\n\n";
}

$totalFix = 0;

function fixColumna(PDO $pdo, string $tabla, string $col, string $using, string $hexPat, bool $dryRun, int &$total): void {
    // Verificar que la columna existe
    try { $pdo->query("SELECT `$col` FROM `$tabla` LIMIT 0"); }
    catch (PDOException $e) { return; }

    $stmt = $pdo->prepare(
        "SELECT id, `$col`,
                CONVERT(BINARY(CONVERT(`$col` USING $using)) USING utf8mb4) AS corregido
         FROM `$tabla`
         WHERE HEX(`$col`) LIKE ?
         LIMIT 200"
    );
    $stmt->execute(["%{$hexPat}%"]);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($filas)) return;

    $tipo = strtoupper($using);
    echo "[{$tipo}] $tabla.$col — " . count($filas) . " registro(s):\n";
    foreach ($filas as $f) {
        echo "  ID {$f['id']}: \"{$f[$col]}\" → \"{$f['corregido']}\"\n";
        $total++;
    }

    if (!$dryRun) {
        $n = $pdo->exec(
            "UPDATE `$tabla`
             SET `$col` = CONVERT(BINARY(CONVERT(`$col` USING $using)) USING utf8mb4)
             WHERE HEX(`$col`) LIKE '%{$hexPat}%'"
        );
        echo "  → $n fila(s) actualizadas [{$using}]\n";
    }
}

// Primero CP850 (├ series), luego LATIN1 (Ã series)
// El orden importa: CP850 limpia sus filas primero, así LATIN1 no las toca
foreach ($columnas as $tabla => $cols) {
    foreach ($cols as $col) {
        fixColumna($pdo, $tabla, $col, 'cp850',  $tipos['cp850'],  $dryRun, $totalFix);
        fixColumna($pdo, $tabla, $col, 'latin1', $tipos['latin1'], $dryRun, $totalFix);
    }
}

echo "\n" . ($dryRun
    ? "Total que se corregiría: $totalFix registros.\nEjecuta con --apply para aplicar.\n"
    : "✓ Total corregido: $totalFix registros.\n");
