<?php
/**
 * Configuración general de la aplicación
 */

// URL base: en producción se sirve desde la raíz; localmente desde /masti-inventario/
define('BASE_URL', getenv('BASE_URL') ?: '/masti-inventario/');

// URL base del panel de osTicket (aplicación hermana en el mismo servidor).
define('OSTICKET_URL', getenv('OSTICKET_URL') ?: '/osticket/');

// Nombre y datos institucionales
define('APP_NOMBRE',       'MASTI');
define('APP_SUBTITULO',    'Inventario de Equipos');
define('APP_INSTITUCION',  'Universidad Tecnológica del Chocó Diego Luis Córdoba');
define('APP_DEPENDENCIA',  'Oficina de Gestión Informática – Sistemas y Soporte Técnico');
define('APP_VERSION',      '1.0.0');

// Zona horaria
date_default_timezone_set('America/Bogota');

// Errores: desactivados en producción
$isProduction = (getenv('APP_ENV') === 'production');
ini_set('display_errors', $isProduction ? '0' : '1');
error_reporting($isProduction ? 0 : E_ALL);

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Identidad del agente que abre el sistema desde el panel de osTicket
// (enlace "MASTI Inventario" -> ?staff_id=ID). Se valida contra la base de
// datos de osTicket (mismo usuario, no solo un nombre de paso) y se guarda
// en la sesión para que se mantenga en las demás páginas del inventario.
require_once __DIR__ . '/database.php';

if (isset($_GET['staff_id']) && ctype_digit((string)$_GET['staff_id'])) {
    try {
        $pdoOst = getPDOOsTicket();
        $stmt = $pdoOst->prepare(
            "SELECT s.staff_id, s.firstname, s.lastname, s.username, s.isadmin, d.name AS dept_nombre
             FROM ost_staff s LEFT JOIN ost_department d ON d.id = s.dept_id
             WHERE s.staff_id = ? AND s.isactive = 1"
        );
        $stmt->execute([(int)$_GET['staff_id']]);
        $staff = $stmt->fetch();
        if ($staff) {
            $_SESSION['staff_id']      = (int)$staff['staff_id'];
            $_SESSION['usuario']       = trim($staff['firstname'] . ' ' . $staff['lastname']);
            $_SESSION['usuario_login'] = $staff['username'];
            $_SESSION['dependencia']   = $staff['dept_nombre'] ?: 'Mesa de Ayuda MASTI';
            $_SESSION['staff_isadmin'] = (bool)$staff['isadmin'];
        }
    } catch (Throwable $e) {
        error_log('Auth osTicket error: ' . $e->getMessage());
    }
}

// El inventario solo es accesible a través de osTicket: sin una identidad de
// agente válida en la sesión, se redirige al login del panel de osTicket.
if (empty($_SESSION['staff_id'])) {
    header('Location: ' . OSTICKET_URL . 'scp/login.php');
    exit;
}
