<?php
/**
 * Conexión a MySQL mediante PDO
 */

// Leer desde variables de entorno; si no existen, usar valores locales (XAMPP)
define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
define('DB_NAME',    getenv('DB_NAME')    ?: 'masti_inventario');
define('DB_USER',    getenv('DB_USER')    ?: 'root');
define('DB_PASS',    getenv('DB_PASS')    ?: '');
define('DB_CHARSET', 'utf8mb4');

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB Error: ' . $e->getMessage());
            http_response_code(500);
            die('<div style="font-family:sans-serif;padding:2rem;color:#dc2626">
                <h2>Error de conexión</h2>
                <p>No se pudo conectar a la base de datos. Verifica que MySQL esté activo en XAMPP y que la base de datos <strong>' . DB_NAME . '</strong> exista.</p>
                <p>Importa el archivo <code>database/masti.sql</code> en phpMyAdmin para crearla.</p>
                </div>');
        }
    }
    return $pdo;
}

/** Conexión de solo lectura a la base de datos de osTicket (verificación de identidad del agente). */
function getPDOOsTicket(): PDO {
    static $pdoOst = null;
    if ($pdoOst === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=osticket;charset=' . DB_CHARSET;
        $pdoOst = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdoOst;
}

/**
 * URL al ticket real dentro del panel de osTicket a partir del número de
 * ticket (el campo "number" de osTicket, guardado en masti-inventario).
 * Resuelve el ticket_id interno de osTicket mediante una consulta de solo
 * lectura; devuelve null si el ticket no existe o no se pudo consultar.
 */
function urlTicketOsTicket(?string $numeroTicket): ?string {
    if ($numeroTicket === null || trim($numeroTicket) === '') return null;
    static $cache = [];
    if (array_key_exists($numeroTicket, $cache)) return $cache[$numeroTicket];
    try {
        $stmt = getPDOOsTicket()->prepare('SELECT ticket_id FROM ost_ticket WHERE number = ? LIMIT 1');
        $stmt->execute([$numeroTicket]);
        $ticketId = $stmt->fetchColumn();
        $cache[$numeroTicket] = $ticketId ? OSTICKET_URL . 'scp/tickets.php?id=' . (int)$ticketId : null;
    } catch (Throwable $e) {
        error_log('urlTicketOsTicket error: ' . $e->getMessage());
        $cache[$numeroTicket] = null;
    }
    return $cache[$numeroTicket];
}

/**
 * Datos del solicitante de un ticket de osTicket: nombre completo, cargo y
 * oficina/dependencia (campos personalizados del formulario del ticket).
 * Se usan para precargar las variables {{USUARIOFINAL}}, {{CARGO2}} y
 * {{OFICINA2}} del documento de diagnóstico. Devuelve null si el ticket no existe.
 */
function datosSolicitanteOsTicket(?string $numeroTicket): ?array {
    if ($numeroTicket === null || trim($numeroTicket) === '') return null;
    try {
        $pdoOst = getPDOOsTicket();

        $stmt = $pdoOst->prepare(
            'SELECT u.name FROM ost_ticket t JOIN ost_user u ON u.id = t.user_id WHERE t.number = ? LIMIT 1'
        );
        $stmt->execute([$numeroTicket]);
        $nombre = $stmt->fetchColumn();
        if ($nombre === false) return null;

        $stmt = $pdoOst->prepare(
            "SELECT ff.name, fev.value
             FROM ost_ticket t
             JOIN ost_form_entry fe ON fe.object_id = t.ticket_id AND fe.object_type = 'T'
             JOIN ost_form_entry_values fev ON fev.entry_id = fe.id
             JOIN ost_form_field ff ON ff.id = fev.field_id
             WHERE t.number = ? AND ff.name IN ('cargo', 'oficina')"
        );
        $stmt->execute([$numeroTicket]);
        $campos = ['cargo' => '', 'oficina' => ''];
        foreach ($stmt->fetchAll() as $fila) {
            $campos[$fila['name']] = trim((string)$fila['value']);
        }

        return ['nombre' => trim((string)$nombre), 'cargo' => $campos['cargo'], 'oficina' => $campos['oficina']];
    } catch (Throwable $e) {
        error_log('datosSolicitanteOsTicket error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Cargo configurado del agente (quien elabora los documentos). osTicket no
 * guarda un puesto/cargo del agente, así que se configura una vez dentro de
 * MASTI y se usa para precargar {{CARGO1}} en "Elaboró". Vacío si no se ha configurado.
 */
function cargoAgente(int $staffId): string {
    if ($staffId <= 0) return '';
    $stmt = getPDO()->prepare('SELECT cargo FROM agentes_cargo WHERE staff_id = ?');
    $stmt->execute([$staffId]);
    $cargo = $stmt->fetchColumn();
    return $cargo !== false ? $cargo : '';
}

/** Guarda (crea o actualiza) el cargo configurado del agente. */
function guardarCargoAgente(int $staffId, string $cargo): void {
    getPDO()->prepare(
        'INSERT INTO agentes_cargo (staff_id, cargo) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE cargo = VALUES(cargo)'
    )->execute([$staffId, $cargo]);
}

/** Nombre de módulo legible para una tabla de origen. */
function movimientoModulo(string $tabla): string {
    return match ($tabla) {
        'computadores'                                   => 'Equipos',
        'entradas'                                       => 'Entradas',
        'ticket_solicitudes'                              => 'Entradas',
        'diagnosticos'                                   => 'Diagnosticos',
        'salidas'                                        => 'Salidas',
        'prestamos'                                      => 'Prestamos',
        'insumos'                                        => 'Insumos',
        'document_templates', 'document_fields'          => 'Plantillas',
        'generated_documents'                            => 'Documentos',
        'reportes'                                       => 'Reportes',
        default                                          => ucfirst($tabla),
    };
}

/** Tipo de movimiento por defecto según tabla y acción. */
function movimientoTipoPorDefecto(string $tabla, string $accion): string {
    $mapa = [
        'computadores'        => ['CREAR' => 'Registro de equipo',      'EDITAR' => 'Equipo actualizado'],
        'entradas'            => ['CREAR' => 'Entrada registrada',      'EDITAR' => 'Entrada actualizada'],
        'ticket_solicitudes'  => ['CREAR' => 'Solicitud desde ticket',  'APROBAR' => 'Solicitud aprobada', 'RECHAZAR' => 'Solicitud rechazada', 'CANCELAR' => 'Solicitud cancelada'],
        'diagnosticos'        => ['CREAR' => 'Diagnostico iniciado',    'EDITAR' => 'Diagnostico actualizado'],
        'salidas'             => ['CREAR' => 'Salida registrada',       'EDITAR' => 'Salida actualizada'],
        'prestamos'           => ['CREAR' => 'Prestamo',                'EDITAR' => 'Prestamo actualizado'],
        'insumos'             => ['CREAR' => 'Disco registrado',        'EDITAR' => 'Disco actualizado'],
        'document_templates'  => ['CREAR' => 'Plantilla subida',        'EDITAR' => 'Plantilla actualizada', 'ELIMINAR' => 'Plantilla eliminada'],
        'document_fields'     => ['CREAR' => 'Campo de plantilla guardado', 'EDITAR' => 'Campo de plantilla guardado', 'ELIMINAR' => 'Campo de plantilla eliminado'],
        'generated_documents' => ['CREAR' => 'Documento generado',      'EDITAR' => 'Documento editado'],
        'reportes'            => ['VER'   => 'Reporte exportado'],
    ];
    return $mapa[$tabla][$accion] ?? ucfirst(strtolower($accion));
}

/**
 * Registra un movimiento en el historial. Siempre completa código, módulo,
 * tipo de movimiento y usuario. $tipoMovimiento permite sobrescribir el tipo por defecto.
 */
function registrarMovimiento(string $tabla, int $id, string $accion, string $descripcion = '', ?string $tipoMovimiento = null): void {
    try {
        $pdo     = getPDO();
        $modulo  = movimientoModulo($tabla);
        $tipoMov = $tipoMovimiento ?? movimientoTipoPorDefecto($tabla, $accion);
        $usuario = $_SESSION['usuario'] ?? 'admin';

        $propia = !$pdo->inTransaction();
        if ($propia) $pdo->beginTransaction();
        $anio = date('Y');
        $sig  = (int)$pdo->query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED)), 0) + 1
             FROM movimientos WHERE codigo LIKE 'MV-{$anio}-%' FOR UPDATE"
        )->fetchColumn();
        $codigo = sprintf('MV-%s-%03d', $anio, $sig);

        $stmt = $pdo->prepare(
            'INSERT INTO movimientos (codigo, tabla_origen, modulo, registro_id, tipo_accion, tipo_movimiento, descripcion, usuario, ip)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$codigo, $tabla, $modulo, $id, $accion, $tipoMov, $descripcion, $usuario, $_SERVER['REMOTE_ADDR'] ?? '']);
        if ($propia) $pdo->commit();
    } catch (PDOException $e) {
        if (!empty($propia) && isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        error_log('Movimiento error: ' . $e->getMessage());
    }
}
