<?php
/**
 * Genera el "Manual de Instalación" (MASTI Inventario + osTicket) a partir de
 * la plantilla institucional oficial (assets/plantillas/plantilla_instalacion.docx).
 *
 * Igual que en reportes/pdf_insumos.php: no se toca el encabezado, el pie de
 * página ni el título de la plantilla — solo se agrega contenido al final del
 * cuerpo del documento (antes de <w:sectPr>), y luego se convierte a PDF con
 * LibreOffice.
 *
 * Uso (CLI):  php scripts/generar_manual_instalacion.php
 */

$root    = dirname(__DIR__);
$tplPath = $root . '/assets/plantillas/plantilla_instalacion.docx';
$imgDir  = $root . '/assets/manual_instalacion/img/';
$outDir  = $root . '/storage/docs/generados/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);

$docName = 'manual_instalacion_masti_osticket.docx';
$pdfName = 'manual_instalacion_masti_osticket.pdf';
$docPath = $outDir . $docName;
$pdfPath = $outDir . $pdfName;

// ═══════════════════════════════════════════════════════════
//  Helpers OOXML — texto en negro, negrilla para lo importante
// ═══════════════════════════════════════════════════════════
function xesc(string $s): string {
    return htmlspecialchars($s, ENT_XML1, 'UTF-8');
}

function rPr(array $o = []): string {
    $font = $o['font'] ?? 'Calibri';
    $size = $o['size'] ?? 22; // medios puntos (22 = 11pt)
    $color = $o['color'] ?? '000000';
    $xml  = '<w:rPr><w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '" w:cs="' . $font . '"/>';
    if (!empty($o['bold']))   $xml .= '<w:b/>';
    if (!empty($o['italic'])) $xml .= '<w:i/>';
    $xml .= '<w:color w:val="' . $color . '"/>';
    $xml .= '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>';
    return $xml;
}

function runXml(string $text, array $o = []): string {
    return '<w:r>' . rPr($o) . '<w:t xml:space="preserve">' . xesc($text) . '</w:t></w:r>';
}

function pPrXml(array $o = []): string {
    $xml = '<w:pPr>';
    if (!empty($o['pageBreak'])) $xml .= '<w:pageBreakBefore/>';
    $before = $o['before'] ?? null;
    $after  = $o['after']  ?? 120;
    $xml .= '<w:spacing' . ($before !== null ? ' w:before="' . $before . '"' : '') . ' w:after="' . $after . '" w:line="276" w:lineRule="auto"/>';
    if (!empty($o['keepNext'])) $xml .= '<w:keepNext/>';
    if (!empty($o['indent']))   $xml .= '<w:ind w:left="' . $o['indent'] . '"/>';
    if (!empty($o['align']))    $xml .= '<w:jc w:val="' . $o['align'] . '"/>';
    if (!empty($o['pBdr']) && is_array($o['pBdr'])) {
        $xml .= '<w:pBdr>';
        foreach ($o['pBdr'] as $side => $color) {
            $xml .= '<w:' . $side . ' w:val="single" w:sz="12" w:space="6" w:color="' . $color . '"/>';
        }
        $xml .= '</w:pBdr>';
    }
    if (!empty($o['shd'])) $xml .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['shd'] . '"/>';
    $xml .= '</w:pPr>';
    return $xml;
}

function p(string $text, array $o = []): string {
    return '<w:p>' . pPrXml($o) . runXml($text, $o) . '</w:p>';
}

function pMixed(array $segments, array $o = []): string {
    $runs = '';
    foreach ($segments as $seg) $runs .= runXml($seg[0], $seg[1] ?? []);
    return '<w:p>' . pPrXml($o) . $runs . '</w:p>';
}

function emptyP(int $after = 120): string {
    return '<w:p><w:pPr><w:spacing w:after="' . $after . '"/></w:pPr></w:p>';
}

// ── Títulos y texto (todo en negro; la negrilla marca lo importante) ──
function h1(string $num, string $title): string {
    return p($num . '. ' . mb_strtoupper($title, 'UTF-8'), [
        'font' => 'Century Gothic', 'bold' => true, 'size' => 32,
        'before' => 0, 'after' => 240, 'pageBreak' => true, 'keepNext' => true,
        'pBdr' => ['bottom' => '16A34A'],
    ]);
}

function h2(string $title): string {
    return p($title, [
        'font' => 'Century Gothic', 'bold' => true, 'size' => 24,
        'before' => 200, 'after' => 120, 'keepNext' => true,
    ]);
}

function h3(string $title): string {
    return p($title, [
        'bold' => true, 'size' => 22, 'before' => 140, 'after' => 80, 'keepNext' => true,
    ]);
}

function body(string $text): string {
    return p($text, ['size' => 22, 'align' => 'both', 'after' => 140]);
}

// Párrafo con partes en negrilla: $parts = [["texto", true/false], ...]
function bodyB(array $parts, array $extra = []): string {
    $segs = [];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, array_merge(['align' => 'both', 'after' => 140], $extra));
}

function bullet(string $text, bool $bold = false): string {
    return pMixed([
        ['•  ', ['size' => 22, 'bold' => true]],
        [$text, ['size' => 22, 'bold' => $bold]],
    ], ['indent' => 360, 'after' => 80, 'align' => 'both']);
}

function bulletB(array $parts): string {
    $segs = [['•  ', ['size' => 22, 'bold' => true]]];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, ['indent' => 360, 'after' => 80, 'align' => 'both']);
}

function step(string $n, string $text): string {
    return pMixed([
        ["Paso {$n}: ", ['bold' => true, 'size' => 22]],
        [$text, ['size' => 22]],
    ], ['after' => 100, 'align' => 'both']);
}

function stepB(string $n, array $parts): string {
    $segs = [["Paso {$n}: ", ['bold' => true, 'size' => 22]]];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, ['after' => 100, 'align' => 'both']);
}

function codeLine(string $text): string {
    return p($text, ['font' => 'Courier New', 'size' => 20, 'shd' => 'F1F5F3', 'after' => 40, 'indent' => 200]);
}

function callout(string $label, string $text, string $bg = 'EAF7EF', string $bar = '16A34A'): string {
    return pMixed([
        ["{$label}: ", ['bold' => true, 'size' => 22]],
        [$text, ['size' => 22]],
    ], ['pBdr' => ['left' => $bar], 'shd' => $bg, 'indent' => 200, 'after' => 160, 'before' => 80, 'align' => 'both']);
}

function pendingScreenshot(string $desc): string {
    return pMixed([
        ['[Captura pendiente] ', ['bold' => true, 'size' => 22]],
        [$desc, ['italic' => true, 'size' => 22]],
    ], ['pBdr' => ['left' => 'F59E0B'], 'shd' => 'FEF3C7', 'indent' => 200, 'after' => 200, 'before' => 120, 'align' => 'both']);
}

function caption(string $text): string {
    return p($text, ['italic' => true, 'size' => 18, 'after' => 220, 'align' => 'center']);
}

function imageXml(string $relId, int $wEmu, int $hEmu, int $picId, string $name): string {
    $drawing = '<w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
        . '<wp:extent cx="' . $wEmu . '" cy="' . $hEmu . '"/>'
        . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
        . '<wp:docPr id="' . $picId . '" name="' . xesc($name) . '"/>'
        . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
        . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
        . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:nvPicPr><pic:cNvPr id="' . $picId . '" name="' . xesc($name) . '"/><pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . $relId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $wEmu . '" cy="' . $hEmu . '"/></a:xfrm>'
        . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
        . '<a:ln w="9525"><a:solidFill><a:srgbClr val="D9E2E8"/></a:solidFill></a:ln>'
        . '</pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing>';
    return '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr><w:r>' . $drawing . '</w:r></w:p>';
}

// ═══════════════════════════════════════════════════════════
//  Imágenes a insertar
// ═══════════════════════════════════════════════════════════
$imagenes = [
    'xampp_download'            => ['07_xampp_download.jpg', 5029200, 3828479],
    'composer_download'         => ['08_composer_download.jpg', 5029200, 3828479],
    'osticket_download_site'    => ['09_osticket_download_site.jpg', 5029200, 3828479],
    'osticket_github_releases'  => ['10_osticket_github_releases.jpg', 5029200, 3828479],
    'phpmyadmin_crear_bd'       => ['11_phpmyadmin_crear_bd.png', 4114800, 802985],
    'osticket_installer_prereq'=> ['12_osticket_installer_prereq.jpg', 5029200, 3828479],
    'osticket_installer_form'  => ['13_osticket_installer_form.jpg', 5029200, 3828479],
    'osticket_installer_filled'=> ['14_osticket_installer_form_filled.jpg', 5029200, 3771900],
    'osticket_installer_error' => ['15_osticket_installer_error.jpg', 5029200, 3771900],
    'osticket_installer_ok'    => ['16_osticket_installer_success.jpg', 5029200, 3771900],
    'osticket_demo_login'      => ['17_osticket_demo_login.jpg', 5029200, 3828479],
    'phpmyadmin_importar'      => ['18_phpmyadmin_importar.png', 4572000, 2612016],
    'phpmyadmin_tablas'        => ['19_phpmyadmin_tablas_creadas.png', 4572000, 3842017],
    'memorias_ram_ok'          => ['20_memorias_ram_ok.png', 2286000, 228600],
    'libreoffice_download'     => ['21_libreoffice_download.jpg', 5029200, 3828479],
    'docker_download'          => ['22_docker_download.jpg', 5029200, 3771900],
    'xampp_dashboard_ok'       => ['23_xampp_dashboard_ok.jpg', 5029200, 3828479],
    'phpinfo'                  => ['24_phpinfo.jpg', 5029200, 3828479],
    'masti_panel_inicio'       => ['25_masti_panel_inicio.jpg', 5029200, 3828479],
    'masti_equipos'            => ['26_masti_equipos.jpg', 5029200, 3828479],
    'masti_entradas'           => ['27_masti_entradas.jpg', 5029200, 3828479],
    'masti_diagnosticos'       => ['28_masti_diagnosticos.jpg', 5029200, 3828479],
    'masti_salidas'            => ['29_masti_salidas.jpg', 5029200, 3828479],
    'masti_prestamos'          => ['30_masti_prestamos.jpg', 5029200, 3828479],
    'masti_historial'          => ['31_masti_historial.jpg', 5029200, 3828479],
    'masti_plantillas'         => ['32_masti_plantillas.jpg', 5029200, 3828479],
    'osticket_dashboard'       => ['02_osticket_dashboard.jpg', 5029200, 3771900],
    'db_confirmacion'          => ['01_db_confirmacion.png', 4114800, 2208088],
    'header_masti'             => ['03_osticket_header_masti.png', 5029200, 534353],
    'masti_dashboard'          => ['04_masti_dashboard.jpg', 5029200, 3828479],
    'masti_insumos'            => ['05_masti_insumos.jpg', 5029200, 3828479],
    'insumos_exportar'         => ['06_masti_insumos_exportar.jpg', 5029200, 3771900],
];

$relIds = [];
$picIdCounter = 100;
$i = 0;
foreach ($imagenes as $key => $def) {
    $i++;
    $relIds[$key] = ['rid' => 'rId' . (200 + $i), 'picId' => ++$picIdCounter];
}

function img(string $key): string {
    global $imagenes, $relIds;
    [$file, $w, $h] = $imagenes[$key];
    $r = $relIds[$key];
    return imageXml($r['rid'], $w, $h, $r['picId'], $file);
}

// ═══════════════════════════════════════════════════════════
//  Contenido del manual
// ═══════════════════════════════════════════════════════════
$fecha = 'Noviembre de 2026';
$contenido = '';

$contenido .= body('Este documento describe, al 100% y paso a paso, el proceso de descarga, instalación, configuración y verificación del sistema de inventario y diagnóstico de equipos MASTI, integrado con la mesa de ayuda osTicket, sobre un entorno Windows con XAMPP. Cada paso incluye una captura de pantalla real del sistema donde fue técnicamente posible tomarla.');
$contenido .= pMixed([
    ['Elaborado por: ', ['bold' => true, 'size' => 20]],
    ['Jhonier Nairobi Mosquera Perea — Practicante de Ingeniería en Telecomunicaciones', ['size' => 20]],
], ['after' => 40]);
$contenido .= pMixed([
    ['Dependencia: ', ['bold' => true, 'size' => 20]],
    ['Oficina de Gestión Informática — Universidad Tecnológica del Chocó', ['size' => 20]],
], ['after' => 40]);
$contenido .= pMixed([
    ['Fecha: ', ['bold' => true, 'size' => 20]],
    [$fecha, ['size' => 20]],
], ['after' => 220]);

// ── 1. Objetivo y alcance ─────────────────────────────────
$contenido .= h1('1', 'Objetivo y alcance');
$contenido .= body('Documentar, de forma completa y reproducible, la instalación del sistema MASTI Inventario y su integración con la mesa de ayuda osTicket, para que el personal de soporte técnico de la Oficina de Gestión Informática pueda instalar, migrar o reinstalar el sistema en un equipo con Windows y XAMPP sin depender de quien lo desarrolló.');
$contenido .= body('Este manual cubre, sin omitir ningún paso:');
$contenido .= bulletB([['Dónde descargar ', false], ['cada programa necesario', true], [' (XAMPP, Composer, osTicket, LibreOffice y Docker Desktop) y ', false], ['por qué se usa cada uno', true], ['.', false]]);
$contenido .= bullet('La instalación completa de osTicket (mesa de ayuda), incluyendo su asistente de instalación real, pantalla por pantalla.');
$contenido .= bullet('La instalación del módulo MASTI Inventario (equipos, diagnósticos, insumos, préstamos, plantillas documentales) y la creación de su base de datos, tabla por tabla.');
$contenido .= bullet('El enlace automático entre osTicket y MASTI (inicio de sesión compartido por agente).');
$contenido .= bullet('La instalación de ONLYOFFICE Document Server, usado para editar las plantillas institucionales.');
$contenido .= bullet('La instalación de LibreOffice, usado para generar los documentos PDF a partir de las plantillas.');
$contenido .= bodyB([['Dirigido a: ', true], ['personal de soporte técnico o sistemas que vaya a desplegar, migrar o dar mantenimiento al sistema.', false]]);

// ── 2. Arquitectura del sistema ───────────────────────────
$contenido .= h1('2', 'Arquitectura del sistema');
$contenido .= body('El sistema está compuesto por los siguientes elementos, todos ejecutándose sobre el mismo servidor XAMPP:');
$contenido .= bulletB([['osTicket: ', true], ['mesa de ayuda donde los agentes inician sesión y gestionan tickets. Usa su propia base de datos "osticket" (prefijo de tablas ost_).', false]]);
$contenido .= bulletB([['MASTI Inventario: ', true], ['aplicación PHP independiente (carpeta masti-inventario) con su propia base de datos "masti_inventario", donde se gestionan equipos, diagnósticos técnicos, insumos (discos y memorias RAM), préstamos y plantillas documentales.', false]]);
$contenido .= bulletB([['Puente osTicket ↔ MASTI: ', true], ['un enlace "MASTI Inventario" se agrega a la barra superior del panel de agentes de osTicket. Al hacer clic, MASTI recibe el identificador del agente (staff_id) y lo valida contra las tablas de osTicket (ost_staff / ost_department) mediante una conexión de solo lectura, iniciando sesión automáticamente sin pedir una contraseña adicional.', false]]);
$contenido .= bulletB([['LibreOffice (headless): ', true], ['convierte a PDF las plantillas institucionales (diagnósticos, insumos, manuales) ya diligenciadas por el sistema.', false]]);
$contenido .= bulletB([['ONLYOFFICE Document Server (contenedor Docker, opcional): ', true], ['permite editar en línea, desde el navegador, las plantillas DOCX institucionales.', false]]);
$contenido .= body('En resumen, el flujo es: Navegador → Apache/XAMPP → osTicket (PHP + MySQL) ⇄ puente por sesión ⇄ MASTI Inventario (PHP + MySQL) → LibreOffice (DOCX → PDF) / ONLYOFFICE (edición de plantillas).');

// ── 3. Requisitos previos ─────────────────────────────────
$contenido .= h1('3', 'Requisitos previos');
$contenido .= body('Antes de iniciar, se debe contar con un equipo con Windows 10 u 11, permisos de administrador, al menos 8 GB de RAM y 10 GB de espacio libre en disco. Los siguientes programas se descargan e instalan uno por uno en las secciones 4 a 10 de este manual; aquí solo se resume qué es cada uno y para qué sirve:');
$contenido .= bulletB([['XAMPP: ', true], ['agrupa Apache (servidor web), MySQL/MariaDB (base de datos) y PHP (lenguaje del sistema). Es la base sobre la que corre todo lo demás.', false]]);
$contenido .= bulletB([['Composer: ', true], ['instala las librerías PHP que usa MASTI (generación de documentos y Excel).', false]]);
$contenido .= bulletB([['osTicket: ', true], ['la mesa de ayuda; MASTI se integra con ella para que los agentes entren a MASTI con la misma sesión.', false]]);
$contenido .= bulletB([['LibreOffice: ', true], ['convierte a PDF las plantillas institucionales ya diligenciadas por MASTI.', false]]);
$contenido .= bulletB([['Docker Desktop: ', true], ['solo si se requiere editar en línea las plantillas DOCX (ONLYOFFICE); es opcional.', false]]);
$contenido .= bullet('Las carpetas de código fuente de MASTI Inventario, entregadas por el desarrollador (MASTI no se descarga de internet: es software propio de la universidad).');

// ── 4. Descarga e instalación de XAMPP ────────────────────
$contenido .= h1('4', 'Descarga e instalación de XAMPP');
$contenido .= body('XAMPP es el programa que se instala primero. Sin él no hay servidor web (Apache), ni base de datos (MySQL/MariaDB), ni PHP para ejecutar osTicket o MASTI: todo el sistema corre encima de XAMPP.');
$contenido .= h2('4.1 Descargar XAMPP');
$contenido .= stepB('1', [['Abrir el navegador y entrar a la página oficial: ', false], ['https://www.apachefriends.org/download.html', true], ['.', false]]);
$contenido .= img('xampp_download');
$contenido .= caption('Página oficial de descarga de XAMPP (apachefriends.org/download.html).');
$contenido .= stepB('2', [['En la sección "XAMPP for Windows", hacer clic en el botón ', false], ['Download (64 bit)', true], [' de la versión más reciente con PHP 8.2 o superior (en la captura, cualquiera de las tres versiones listadas sirve).', false]]);
$contenido .= callout('Por qué esta versión', 'MASTI requiere PHP 8.2 o superior (ver composer.json del proyecto); cualquier versión de XAMPP que incluya PHP 8.2+ es válida.');
$contenido .= h2('4.2 Ejecutar el instalador');
$contenido .= callout('Instalación por línea de comandos (alternativa sin asistente gráfico)', 'El instalador de XAMPP también acepta instalación desatendida, sin abrir ninguna ventana, ejecutando desde una terminal con permisos de administrador:');
$contenido .= codeLine('xampp-windows-x64-8.2.12-0-VS16-installer.exe --mode unattended');
$contenido .= body('Esto instala XAMPP con sus componentes por defecto en C:\\xampp sin mostrar ningún asistente. Es útil para automatizar la instalación en varios equipos; para una primera instalación manual, se recomienda seguir los pasos 3 a 7 con el asistente gráfico normal.');
$contenido .= stepB('3', [['Ejecutar el archivo descargado (xampp-windows-x64-8.x.xx-installer.exe) como administrador.', false]]);
$contenido .= stepB('4', [['Pantalla "Select Components": dejar marcados al menos ', false], ['Apache', true], [', ', false], ['MySQL', true], [', ', false], ['PHP', true], [' y ', false], ['phpMyAdmin', true], ['.', false]]);
$contenido .= step('5', 'Pantalla "Installation folder": dejar la ruta por defecto C:\\xampp.');
$contenido .= step('6', 'Si Windows muestra una advertencia del Firewall o de Antivirus, permitir el acceso de Apache y MySQL a la red.');
$contenido .= step('7', 'Esperar a que termine la instalación y dejar marcada la casilla "Do you want to start the Control Panel now?".');
$contenido .= h2('4.3 Iniciar los servicios de XAMPP');
$contenido .= step('8', 'En el "Panel de Control de XAMPP" (XAMPP Control Panel), hacer clic en "Start" junto a Apache y junto a MySQL, hasta que ambos aparezcan en verde ("Running").');
$contenido .= body('Para confirmar por línea de comandos, sin depender de la ventana del Panel de Control, que Apache y MySQL ya están corriendo, se puede abrir PowerShell y ejecutar:');
$contenido .= codeLine('Get-Process httpd,mysqld | Select-Object Name,Id,StartTime');
$contenido .= bodyB([['Salida real obtenida en este equipo al momento de redactar este manual:', true]]);
$contenido .= codeLine('Name    Id StartTime');
$contenido .= codeLine('----    -- ---------');
$contenido .= codeLine('httpd   6780 24/11/2026 8:42:04 p. m.');
$contenido .= codeLine('httpd  17524 24/11/2026 8:42:03 p. m.');
$contenido .= codeLine('mysqld 12728 24/11/2026 8:42:03 p. m.');
$contenido .= body('Dos procesos httpd.exe (el proceso principal y un proceso hijo) y un proceso mysqld.exe confirman que Apache y MySQL están activos, exactamente lo mismo que mostraría el Panel de Control en verde ("Running").');
$contenido .= h2('4.4 Comprobar que XAMPP quedó activo y en uso');
$contenido .= bodyB([['Con Apache ya iniciado, abrir en el navegador ', false], ['http://localhost/dashboard/', true], ['. Esta página la instala el propio XAMPP y confirma, desde el navegador, que el servidor está activo y en uso.', false]]);
$contenido .= img('xampp_dashboard_ok');
$contenido .= caption('Página de bienvenida de XAMPP ("You have successfully installed XAMPP on this system!"), prueba real de que Apache y PHP ya están activos.');

// ── 5. Descarga e instalación de Composer ─────────────────
$contenido .= h1('5', 'Descarga e instalación de Composer');
$contenido .= body('Composer es el gestor de dependencias de PHP. MASTI lo necesita para instalar automáticamente dos librerías: mpdf/mpdf (que genera los documentos Word/PDF) y phpoffice/phpspreadsheet (que genera los reportes en Excel). Sin Composer, esas carpetas de librerías no existen y el sistema no funciona.');
$contenido .= h2('5.1 Descargar Composer');
$contenido .= stepB('1', [['Entrar a la página oficial: ', false], ['https://getcomposer.org/download/', true], ['.', false]]);
$contenido .= img('composer_download');
$contenido .= caption('Página oficial de descarga de Composer (getcomposer.org/download), con el instalador para Windows.');
$contenido .= stepB('2', [['Hacer clic en el enlace ', false], ['Composer-Setup.exe', true], [' (sección "Windows Installer"). El instalador detecta automáticamente el PHP de XAMPP.', false]]);
$contenido .= h2('5.2 Ejecutar el instalador');
$contenido .= step('3', 'Ejecutar Composer-Setup.exe. En la pantalla donde pide la ruta de PHP, confirmar que apunte a C:\\xampp\\php\\php.exe (el instalador normalmente la detecta solo).');
$contenido .= step('4', 'Si la red usa un proxy, indicarlo en la pantalla correspondiente; en la mayoría de los casos se deja en blanco.');
$contenido .= step('5', 'Finalizar el asistente. Composer queda disponible en cualquier terminal nueva como el comando composer.');
$contenido .= callout('Instalación por línea de comandos (alternativa sin asistente gráfico)', 'Composer también se puede instalar sin ningún instalador gráfico, con solo tres comandos de PHP (método "manual" documentado en getcomposer.org/download):');
$contenido .= codeLine('php -r "copy(\'https://getcomposer.org/installer\', \'composer-setup.php\');"');
$contenido .= codeLine('php composer-setup.php');
$contenido .= codeLine('php -r "unlink(\'composer-setup.php\');"');
$contenido .= body('Esto descarga el instalador oficial, lo ejecuta y genera un archivo composer.phar en la carpeta actual, sin abrir ninguna ventana. Es el método que usan los servidores sin entorno gráfico.');
$contenido .= h2('5.3 Verificar la instalación');
$contenido .= step('6', 'Abrir una terminal nueva y ejecutar:');
$contenido .= codeLine('composer --version');
$contenido .= callout('Qué esperar', 'El comando debe responder con una línea como "Composer version 2.x.x". Si en cambio dice que el comando no se reconoce, hay que cerrar y volver a abrir la terminal (o reiniciar el equipo) para que la variable PATH se actualice.');

// ── 6. Instalación de osTicket ────────────────────────────
$contenido .= h1('6', 'Instalación de osTicket');
$contenido .= body('osTicket es la mesa de ayuda (help desk) donde el personal de soporte técnico atiende solicitudes de los usuarios. MASTI no reemplaza a osTicket: se integra con él, para que cada agente entre a MASTI con la misma sesión con la que ya trabaja en osTicket.');
$contenido .= h2('6.1 Descargar osTicket');
$contenido .= stepB('1', [['La descarga oficial está en ', false], ['https://osticket.com/download/', true], [' (edición Open Source, gratuita).', false]]);
$contenido .= img('osticket_download_site');
$contenido .= caption('Página oficial de descarga de osTicket, edición Open Source (osticket.com/download).');
$contenido .= stepB('2', [['Para obtener el archivo directamente, también se puede ir a la página oficial de versiones en GitHub: ', false], ['https://github.com/osTicket/osTicket/releases', true], [' y descargar el archivo .zip de la versión más reciente (en el momento de escribir este manual, osTicket-v1.18.4.zip).', false]]);
$contenido .= img('osticket_github_releases');
$contenido .= caption('Página oficial de versiones de osTicket en GitHub, con el archivo osTicket-v1.18.4.zip listo para descargar.');
$contenido .= h2('6.2 Copiar el código fuente');
$contenido .= step('3', 'Extraer el archivo .zip descargado. Dentro aparecen dos carpetas: scripts/ y upload/.');
$contenido .= callout('Importante', 'La carpeta que se copia al servidor es upload/, no el .zip completo ni la carpeta scripts/. El contenido de upload/ es la aplicación en sí.');
$contenido .= step('4', 'Copiar todo el contenido de la carpeta upload/ dentro de C:\\xampp\\htdocs\\, en una carpeta llamada osticket, de modo que quede en C:\\xampp\\htdocs\\osticket.');
$contenido .= h2('6.3 Preparar el archivo de configuración');
$contenido .= stepB('5', [['Dentro de C:\\xampp\\htdocs\\osticket\\include\\, duplicar el archivo ', false], ['ost-sampleconfig.php', true], [' y renombrar la copia a ', false], ['ost-config.php', true], ['. El instalador de osTicket necesita que este archivo ya exista (aunque esté vacío de datos) para poder escribir en él la configuración real.', false]]);
$contenido .= h2('6.4 Crear la base de datos de osTicket');
$contenido .= step('6', 'Abrir phpMyAdmin en http://localhost/phpmyadmin.');
$contenido .= step('7', 'En la pestaña "Bases de datos", escribir el nombre osticket en el campo "Crear base de datos" y dejar el cotejamiento en utf8mb4_general_ci (o similar), luego hacer clic en "Crear".');
$contenido .= img('phpmyadmin_crear_bd');
$contenido .= caption('Pantalla "Crear base de datos" de phpMyAdmin, con el nombre ya escrito, lista para hacer clic en "Crear".');
$contenido .= h2('6.5 Ejecutar el asistente de instalación web');
$contenido .= body('A diferencia de XAMPP, Composer o LibreOffice, el instalador de osTicket es una página web, así que cada una de sus pantallas sí se puede mostrar en este manual.');
$contenido .= step('8', 'Abrir http://localhost/osticket/setup/install.php en el navegador.');
$contenido .= img('osticket_installer_prereq');
$contenido .= caption('Primera pantalla del asistente: verificación de requisitos del servidor (PHP, MySQLi, extensiones). Los requisitos obligatorios deben aparecer en verde.');
$contenido .= stepB('9', [['Hacer clic en ', false], ['Continue »', true], ['.', false]]);
$contenido .= img('osticket_installer_form');
$contenido .= caption('Segunda pantalla: "osTicket Basic Installation", con los datos del sistema y de la cuenta de administrador.');
$contenido .= bodyB([['Completar los campos de esta pantalla:', false]]);
$contenido .= bulletB([['Helpdesk Name: ', true], ['nombre visible de la mesa de ayuda (por ejemplo, el nombre de la universidad o dependencia).', false]]);
$contenido .= bulletB([['Default Email: ', true], ['correo que usará el sistema para notificaciones.', false]]);
$contenido .= bulletB([['First Name / Last Name / Email Address / Username / Password: ', true], ['datos de la cuenta del primer administrador. Se puede crear más agentes luego desde el panel.', false]]);
$contenido .= img('osticket_installer_filled');
$contenido .= caption('Formulario diligenciado: datos del administrador y configuración de la base de datos (MySQL Hostname, Database, Username, Password).');
$contenido .= bodyB([['En "Database Settings": MySQL Hostname ', false], ['localhost', true], [', MySQL Database ', false], ['osticket', true], [' (la base creada en el paso 7), y el usuario y la contraseña de MySQL que tenga permisos sobre ella.', false]]);
$contenido .= callout('Gotcha real encontrado al redactar este manual', 'osTicket exige escribir algo en "MySQL Password" aunque el usuario root de XAMPP no tenga contraseña (la deja en blanco por defecto): si el campo queda vacío, el asistente responde "Password required" y no deja continuar, incluso si la contraseña real de MySQL sí está en blanco.');
$contenido .= img('osticket_installer_error');
$contenido .= caption('Error real mostrado por el asistente cuando el campo "MySQL Password" se deja vacío: "Password required".');
$contenido .= bodyB([['Solución: ', true], ['si el usuario root de MySQL no tiene contraseña, crear (una sola vez) un usuario de MySQL dedicado con contraseña real para osTicket, por ejemplo desde phpMyAdmin → "Cuentas de usuarios" → "Agregar cuenta de usuario", y usar ese usuario y esa contraseña en este formulario.', false]]);
$contenido .= stepB('10', [['Revisar todos los datos y hacer clic en ', false], ['Install Now', true], ['.', false]]);
$contenido .= img('osticket_installer_ok');
$contenido .= caption('Pantalla final: "Congratulations! Your osTicket installation has been completed successfully."');
$contenido .= h2('6.6 Asegurar la instalación');
$contenido .= callout('Importante', 'Por seguridad, al finalizar la instalación se debe eliminar o renombrar la carpeta osticket/setup/, tal como lo indica el propio instalador en esta misma pantalla final.');
$contenido .= h2('6.7 Verificar el acceso');
$contenido .= step('11', 'Ingresar a http://localhost/osticket/scp/login.php con la cuenta de administrador creada en el paso 9.');
$contenido .= img('osticket_demo_login');
$contenido .= caption('Pantalla de ingreso de osTicket recién instalado, ya con el nombre configurado en "Helpdesk Name".');
$contenido .= step('12', 'Confirmar que el panel de agentes carga correctamente.');
$contenido .= img('osticket_dashboard');
$contenido .= caption('Panel de agentes de osTicket cargado correctamente tras iniciar sesión.');

// ── 7. Instalación de MASTI Inventario ────────────────────
$contenido .= h1('7', 'Instalación de MASTI Inventario');
$contenido .= body('MASTI Inventario es el sistema propio desarrollado para la Oficina de Gestión Informática. No se descarga de internet: la carpeta del proyecto la entrega directamente quien lo desarrolló o quien tenga la copia oficial del código.');
$contenido .= h2('7.1 Copiar el código fuente');
$contenido .= step('1', 'Copiar la carpeta masti-inventario dentro de C:\\xampp\\htdocs\\, de modo que quede en C:\\xampp\\htdocs\\masti-inventario.');
$contenido .= h2('7.2 Instalar las dependencias de PHP con Composer');
$contenido .= step('2', 'Abrir una terminal (CMD o PowerShell) dentro de la carpeta C:\\xampp\\htdocs\\masti-inventario y ejecutar:');
$contenido .= codeLine('composer install');
$contenido .= bodyB([['Esto descarga e instala, dentro de la carpeta vendor/, las librerías ', false], ['mpdf/mpdf', true], [' (genera los documentos Word/PDF a partir de las plantillas) y ', false], ['phpoffice/phpspreadsheet', true], [' (genera los reportes en Excel), tal como están definidas en composer.json. Sin este paso, el sistema no puede generar ningún documento.', false]]);
$contenido .= h2('7.3 Crear la base de datos de MASTI');
$contenido .= step('3', 'En phpMyAdmin, crear una nueva base de datos llamada masti_inventario (mismo procedimiento que en el paso 6.4: escribir el nombre y hacer clic en "Crear").');
$contenido .= h2('7.4 Importar la estructura de la base de datos, archivo por archivo');
$contenido .= bodyB([['Con la base de datos masti_inventario seleccionada, se importa cada uno de los siguientes archivos desde la pestaña ', false], ['"Importar"', true], [' de phpMyAdmin, ', false], ['en este orden exacto', true], [' (el primero crea las tablas base; cada uno de los siguientes agrega un módulo del sistema):', false]]);
$contenido .= img('phpmyadmin_importar');
$contenido .= caption('Pestaña "Importar" de phpMyAdmin: aquí se selecciona cada archivo .sql con el botón "Seleccionar archivo" y se hace clic en "Continuar".');
$contenido .= codeLine('1. database/masti.sql          (base: tablas "computadores" y "movimientos")');
$contenido .= codeLine('2. database/entradas.sql        (módulo Entradas por Diagnóstico)');
$contenido .= codeLine('3. database/diagnosticos.sql    (módulo Diagnósticos Técnicos)');
$contenido .= codeLine('4. database/salidas.sql         (módulo Salidas por Diagnóstico)');
$contenido .= codeLine('5. database/prestamos.sql       (módulo Préstamos)');
$contenido .= codeLine('6. database/historial.sql       (historial de movimientos)');
$contenido .= codeLine('7. database/plantillas.sql      (módulo Plantillas Documentales)');
$contenido .= codeLine('8. database/insumos.sql         (módulo Insumos: discos SSD/HDD/NVMe)');
$contenido .= codeLine('9. database/agentes.sql         (cargo del agente que elabora documentos)');
$contenido .= bodyB([['Para cada archivo: pestaña "Importar" → "Seleccionar archivo" → elegir el .sql correspondiente dentro de la carpeta database/ del proyecto → botón ', false], ['"Continuar"', true], ['. phpMyAdmin muestra un mensaje verde "La importación se ha realizado correctamente" después de cada uno.', false]]);
$contenido .= step('4', 'Al terminar de importar los 9 archivos, verificar en la pestaña "Estructura" que las 13 tablas quedaron creadas.');
$contenido .= img('phpmyadmin_tablas');
$contenido .= caption('Las 13 tablas de masti_inventario ya creadas (verificación real hecha sobre una base de datos de prueba para este manual).');
$contenido .= h2('7.5 Crear la tabla de memorias RAM');
$contenido .= bodyB([['A diferencia de los 9 archivos anteriores, este paso ', false], ['no', true], [' se hace con la pestaña "Importar": es un script PHP que se ejecuta abriéndolo directamente en el navegador, con los servicios de XAMPP ya iniciados.', false]]);
$contenido .= step('5', 'Abrir en el navegador:');
$contenido .= codeLine('http://localhost/masti-inventario/database/crear_memorias_ram.php');
$contenido .= img('memorias_ram_ok');
$contenido .= caption('Resultado real al ejecutar el script: "Tablas creadas OK" (crea las tablas memorias_ram y memorias_ram_usos).');
$contenido .= h2('7.6 Configurar la conexión a la base de datos (si aplica)');
$contenido .= bodyB([['Por defecto, el sistema usa las credenciales estándar de XAMPP (usuario ', false], ['root', true], [', sin contraseña). Si el servidor usa credenciales distintas, deben ajustarse mediante variables de entorno o editando los valores por defecto en ', false], ['config/database.php', true], ['.', false]]);
$contenido .= h2('7.7 Verificar que las bases de datos existen');
$contenido .= step('6', 'En phpMyAdmin, confirmar que las bases de datos masti_inventario y osticket aparecen en el listado del servidor.');
$contenido .= img('db_confirmacion');
$contenido .= caption('phpMyAdmin confirma la existencia de las bases de datos masti_inventario y osticket.');

// ── 8. Enlace osTicket ↔ MASTI Inventario ─────────────────
$contenido .= h1('8', 'Enlace osTicket ↔ MASTI Inventario');
$contenido .= body('MASTI Inventario no tiene una pantalla de inicio de sesión propia: se accede siempre desde el panel de agentes de osTicket, que ya validó la identidad del agente. El enlace de la barra superior de osTicket pasa el identificador del agente (staff_id) a MASTI, que lo valida contra las tablas de osTicket (ost_staff / ost_department) mediante una conexión de solo lectura antes de abrir el panel.');
$contenido .= h2('8.1 Iniciar sesión en osTicket');
$contenido .= step('1', 'Ingresar al panel de agentes de osTicket con una cuenta de agente activa.');
$contenido .= h2('8.2 Ubicar el enlace "MASTI Inventario"');
$contenido .= step('2', 'En la barra superior del panel, junto al nombre del agente, debe aparecer el enlace "MASTI Inventario".');
$contenido .= img('header_masti');
$contenido .= caption('Enlace "MASTI Inventario" visible en la barra superior del panel de agentes de osTicket.');
$contenido .= h2('8.3 Verificar el inicio de sesión automático');
$contenido .= step('3', 'Al hacer clic en el enlace, el sistema debe abrir MASTI Inventario ya autenticado con el mismo agente, sin solicitar una nueva contraseña.');
$contenido .= img('masti_dashboard');
$contenido .= caption('Panel de Inicio de MASTI Inventario, abierto automáticamente con la sesión del agente de osTicket.');
$contenido .= callout('Nota', 'Si el enlace no aparece, o MASTI muestra un error de sesión, revisar la sección 12 (Solución de problemas comunes) de este manual.');

$contenido .= h2('8.4 Recorrido por los módulos de MASTI Inventario');
$contenido .= body('Una vez dentro, el panel lateral izquierdo da acceso a los ocho módulos del sistema. A continuación se muestra cada uno ya en funcionamiento, con datos reales del entorno de la Oficina de Gestión Informática de la UTCH.');

$contenido .= h3('Panel de Inicio');
$contenido .= body('Resumen general: total de equipos, entradas recientes, diagnósticos pendientes y préstamos activos, con accesos rápidos a los demás módulos.');
$contenido .= img('masti_panel_inicio');
$contenido .= caption('Panel de Inicio de MASTI, con el resumen general del inventario.');

$contenido .= h3('Equipos de la Oficina');
$contenido .= body('Registro, consulta y administración de los computadores de la oficina de Gestión Informática: marca, modelo, serial, placa y estado de cada equipo.');
$contenido .= img('masti_equipos');
$contenido .= caption('Módulo "Equipos de la Oficina", con el listado de computadores registrados.');

$contenido .= h3('Entradas por Diagnóstico');
$contenido .= body('Registro, recepción y seguimiento de los computadores que ingresan para revisión técnica, ya sea manualmente o a partir de un ticket de osTicket (pestaña "Solicitudes desde tickets").');
$contenido .= img('masti_entradas');
$contenido .= caption('Módulo "Entradas por Diagnóstico", con el listado de ingresos registrados.');

$contenido .= h3('Diagnósticos Técnicos');
$contenido .= body('Registro, revisión y seguimiento del diagnóstico técnico realizado a cada equipo ingresado: pendientes, en diagnóstico, finalizados y con reparación.');
$contenido .= img('masti_diagnosticos');
$contenido .= caption('Módulo "Diagnósticos Técnicos", con el listado de diagnósticos registrados.');

$contenido .= h3('Salidas por Diagnóstico');
$contenido .= body('Registro, entrega y seguimiento de los computadores que salen después de su revisión técnica, con el estado final con el que se entregan.');
$contenido .= img('masti_salidas');
$contenido .= caption('Módulo "Salidas por Diagnóstico", con el listado de salidas registradas.');

$contenido .= h3('Préstamos');
$contenido .= body('Registro, control y seguimiento de los equipos entregados o recibidos en calidad de préstamo, incluyendo préstamos vencidos.');
$contenido .= img('masti_prestamos');
$contenido .= caption('Módulo "Préstamos", con el listado de préstamos activos y devueltos.');

$contenido .= h3('Historial de Movimientos');
$contenido .= body('Registro completo, a modo de bitácora, de todas las acciones realizadas sobre los equipos y los demás módulos del sistema (quién hizo qué y cuándo).');
$contenido .= img('masti_historial');
$contenido .= caption('Módulo "Historial de Movimientos", con la trazabilidad completa del sistema.');

$contenido .= h3('Plantillas Documentales');
$contenido .= body('Permite diseñar plantillas DOCX con marcadores de campo configurables, que luego el sistema completa automáticamente al generar un documento (por ejemplo, un acta de baja o de formateo de equipo).');
$contenido .= img('masti_plantillas');
$contenido .= caption('Módulo "Plantillas Documentales", con las plantillas institucionales configuradas.');

// ── 9. Instalación de ONLYOFFICE Document Server ──────────
$contenido .= h1('9', 'Instalación de ONLYOFFICE Document Server');
$contenido .= body('ONLYOFFICE se usa únicamente para editar en línea, desde el navegador, las plantillas institucionales en formato DOCX. Es un componente opcional: si no se requiere editar las plantillas desde el sistema, esta sección puede omitirse.');
$contenido .= h2('9.1 Descargar Docker Desktop');
$contenido .= bodyB([['ONLYOFFICE Document Server se distribuye como una imagen de contenedor, por lo que primero se necesita ', false], ['Docker Desktop', true], [' para poder ejecutarla en Windows.', false]]);
$contenido .= stepB('1', [['Entrar a la página oficial: ', false], ['https://www.docker.com/products/docker-desktop/', true], [' y hacer clic en "Download Docker Desktop".', false]]);
$contenido .= img('docker_download');
$contenido .= caption('Página oficial de Docker Desktop, con el botón de descarga.');
$contenido .= h2('9.2 Instalar y abrir Docker Desktop');
$contenido .= step('2', 'Ejecutar el instalador descargado y seguir el asistente, dejando las opciones por defecto (usar WSL 2 como backend, recomendado por Docker en Windows).');
$contenido .= step('3', 'Reiniciar el equipo si el instalador lo solicita.');
$contenido .= step('4', 'Abrir Docker Desktop y esperar a que el ícono de la ballena, en la bandeja del sistema, quede activo (Docker Desktop corriendo).');
$contenido .= callout('Instalación por línea de comandos (alternativa sin asistente gráfico)', 'Docker documenta oficialmente (docs.docker.com) una instalación silenciosa, sin asistente, ejecutando desde una terminal:');
$contenido .= codeLine('"Docker Desktop Installer.exe" install --quiet --accept-license');
$contenido .= body('Este comando instala Docker Desktop y acepta el acuerdo de servicio sin mostrar ninguna ventana. Aun así, es necesario reiniciar y abrir Docker Desktop una primera vez para que termine de configurarse.');
$contenido .= callout('Verificar por comandos que Docker quedó activo', 'Con Docker Desktop ya abierto, en cualquier terminal:');
$contenido .= codeLine('docker --version');
$contenido .= codeLine('docker ps');
$contenido .= body('El primer comando confirma que el CLI de Docker responde; el segundo lista los contenedores en ejecución (vacío si aún no se ha levantado ONLYOFFICE) y falla con un mensaje claro si Docker Desktop no está corriendo.');
$contenido .= h2('9.3 Levantar el contenedor de ONLYOFFICE');
$contenido .= step('5', 'Desde una terminal, ubicarse en la carpeta C:\\xampp\\htdocs\\masti-inventario y ejecutar:');
$contenido .= codeLine('docker compose up -d');
$contenido .= bodyB([['Esto descarga y levanta la imagen ', false], ['onlyoffice/documentserver', true], [' definida en docker-compose.yml, expuesta en el puerto 8888, usando la configuración de docker/onlyoffice-local.json (con JWT_ENABLED=false para uso en entorno local).', false]]);
$contenido .= h2('9.4 Verificar el servicio');
$contenido .= step('6', 'Abrir http://localhost:8888 en el navegador; debe mostrarse la página de bienvenida de ONLYOFFICE Document Server.');

// ── 10. Instalación de LibreOffice ──────────────────────────
$contenido .= h1('10', 'Instalación de LibreOffice');
$contenido .= body('LibreOffice se usa en modo "headless" (sin interfaz gráfica) para convertir a PDF las plantillas DOCX de diagnósticos, insumos y manuales ya diligenciadas por el sistema. Es el componente que hace posible, por ejemplo, exportar el reporte de Insumos como PDF institucional.');
$contenido .= h2('10.1 Descargar LibreOffice');
$contenido .= stepB('1', [['Entrar a la página oficial: ', false], ['https://www.libreoffice.org/download/download-libreoffice/', true], [' y hacer clic en el botón de descarga para Windows (x86-64).', false]]);
$contenido .= img('libreoffice_download');
$contenido .= caption('Página oficial de descarga de LibreOffice para Windows.');
$contenido .= h2('10.2 Instalar LibreOffice');
$contenido .= step('2', 'Ejecutar el instalador descargado y seguir el asistente, dejando la ruta de instalación por defecto: C:\\Program Files\\LibreOffice.');
$contenido .= callout('Instalación por línea de comandos (alternativa sin asistente gráfico)', 'El instalador de LibreOffice es un paquete MSI, por lo que también se puede instalar en modo silencioso con Windows Installer:');
$contenido .= codeLine('msiexec /i LibreOffice_25.x_Win_x86-64.msi /qn');
$contenido .= body('El modificador /qn instala sin mostrar ninguna interfaz. Como con cualquier instalación silenciosa de MSI, conviene ejecutarlo desde una terminal con permisos de administrador.');
$contenido .= h2('10.3 Confirmar la ruta esperada por el sistema');
$contenido .= bodyB([['El sistema invoca automáticamente ', false], ['C:\\Program Files\\LibreOffice\\program\\soffice.exe --headless --convert-to pdf', true], [' para generar cada documento; no se requiere ninguna configuración adicional si LibreOffice quedó instalado en la ruta por defecto.', false]]);
$contenido .= callout('Nota', 'La primera conversión tras iniciar el equipo puede tardar entre 10 y 20 segundos, porque LibreOffice arranca su proceso en segundo plano; las siguientes son más rápidas. Esto es normal y no indica un error.');
$contenido .= callout('Prueba real en este equipo', 'Este mismo manual que tienes en PDF fue generado ejecutando exactamente ese comando contra C:\\Program Files\\LibreOffice\\program\\soffice.exe en este equipo: la existencia de este PDF es, en sí misma, la prueba de que la instalación de LibreOffice funciona correctamente.');

// ── 11. Verificación de la instalación ─────────────────────
$contenido .= h1('11', 'Verificación de la instalación');
$contenido .= body('Con todos los componentes instalados, se recomienda verificar el funcionamiento completo del sistema siguiendo estos pasos:');
$contenido .= h2('11.1 Versión de PHP activa');
$contenido .= bodyB([['Abrir en el navegador ', false], ['http://localhost/dashboard/phpinfo.php', true], [' y confirmar que la versión de PHP mostrada es 8.2 o superior, y que Apache responde correctamente.', false]]);
$contenido .= img('phpinfo');
$contenido .= caption('Página phpinfo() de PHP, confirmando la versión activa y la configuración del servidor.');
$contenido .= h2('11.2 Módulo de Insumos');
$contenido .= step('1', 'Ingresar al módulo "Insumos" de MASTI y confirmar que el listado de discos registrados se muestra correctamente.');
$contenido .= img('masti_insumos');
$contenido .= caption('Módulo de Insumos de MASTI, mostrando el listado de discos registrados.');
$contenido .= h2('11.3 Generación de reportes');
$contenido .= step('2', 'Desde el mismo módulo, abrir el menú "Exportar" y confirmar que aparecen las opciones de exportación a Excel y a PDF (este último usa la plantilla institucional, generada con LibreOffice).');
$contenido .= img('insumos_exportar');
$contenido .= caption('Opciones de exportación (Excel y PDF con plantilla institucional) disponibles en el módulo de Insumos.');
$contenido .= h2('11.4 Lista de verificación final');
$contenido .= bulletB([['Apache y MySQL de XAMPP ', false], ['están activos', true], ['.', false]]);
$contenido .= bulletB([['osTicket es accesible ', false], ['y tiene al menos un agente creado', true], ['.', false]]);
$contenido .= bulletB([['Las bases de datos ', false], ['masti_inventario', true], [' y ', false], ['osticket', true], [' existen, con sus tablas completas.', false]]);
$contenido .= bulletB([['El enlace "MASTI Inventario" ', false], ['aparece en osTicket', true], [' y abre el panel sin pedir una nueva contraseña.', false]]);
$contenido .= bulletB([['El sistema ', false], ['genera documentos PDF', true], [' (diagnósticos, insumos) sin errores.', false]]);
$contenido .= bulletB([['(Opcional) ', false], ['ONLYOFFICE responde', true], [' correctamente en http://localhost:8888.', false]]);

// ── 12. Solución de problemas comunes ─────────────────────
$contenido .= h1('12', 'Solución de problemas comunes');
$contenido .= h2('El instalador de osTicket dice "Password required" en MySQL Password');
$contenido .= bodyB([['Aunque el usuario root de MySQL en XAMPP no tenga contraseña, el instalador exige escribir algo en ese campo. ', false], ['Solución:', true], [' crear un usuario de MySQL dedicado con una contraseña real (phpMyAdmin → Cuentas de usuarios → Agregar cuenta de usuario) y usarlo en el formulario, en lugar de root. Ver sección 6.5.', false]]);
$contenido .= h2('El enlace "MASTI Inventario" no aparece en osTicket');
$contenido .= body('Verificar que el archivo include/staff/header.inc.php de osTicket contiene el enlace, y que la sesión del agente está activa.');
$contenido .= h2('MASTI muestra "Sesión no válida" al ingresar desde osTicket');
$contenido .= body('Confirmar que el staff_id recibido corresponde a un agente activo en las tablas ost_staff / ost_department de la base de datos osticket, y que la conexión de solo lectura hacia esa base de datos está correctamente configurada en config/database.php.');
$contenido .= h2('Error de conexión a la base de datos');
$contenido .= bodyB([['Revisar las credenciales configuradas (usuario, contraseña, host) en ', false], ['config/database.php', true], [' y confirmar que el servicio MySQL de XAMPP está iniciado.', false]]);
$contenido .= h2('La generación de PDF tarda mucho o falla');
$contenido .= bodyB([['Confirmar que LibreOffice está instalado en ', false], ['C:\\Program Files\\LibreOffice\\program\\soffice.exe', true], ['. La primera conversión después de iniciar el equipo puede tardar más (ver nota en la sección 10.3); si el error persiste, revisar que ningún proceso soffice.exe haya quedado bloqueado en el Administrador de tareas y, de ser así, finalizarlo e intentar de nuevo.', false]]);
$contenido .= h2('ONLYOFFICE no carga en localhost:8888');
$contenido .= bodyB([['Confirmar que Docker Desktop está iniciado y que el contenedor está corriendo, ejecutando ', false], ['docker ps', true], [' en una terminal. Si no aparece en la lista, repetir el paso 9.3 (docker compose up -d) dentro de la carpeta del proyecto.', false]]);

$contenido .= emptyP(0);
$contenido .= p('— Fin del manual —', ['italic' => true, 'size' => 20, 'align' => 'center', 'before' => 200]);

// ═══════════════════════════════════════════════════════════
//  Copiar la plantilla y preparar el documento
// ═══════════════════════════════════════════════════════════
if (!file_exists($tplPath)) {
    fwrite(STDERR, "No se encontró la plantilla institucional de instalación.\n");
    exit(1);
}
copy($tplPath, $docPath);

$zip = new ZipArchive();
if ($zip->open($docPath) !== true) {
    fwrite(STDERR, "No se pudo abrir el documento de trabajo.\n");
    exit(1);
}
$docXml  = $zip->getFromName('word/document.xml');
$relsXml = $zip->getFromName('word/_rels/document.xml.rels');
$zip->close();

// 1) Insertar el contenido del manual antes de <w:sectPr>
$marcador = '</w:p><w:sectPr';
if (substr_count($docXml, $marcador) !== 1) {
    fwrite(STDERR, "La plantilla institucional cambió de estructura y no se pudo completar.\n");
    exit(1);
}
$docXml = str_replace($marcador, '</w:p>' . $contenido . '<w:sectPr', $docXml);

// 2) Agregar las relaciones de las imágenes nuevas
$nuevasRels = '';
foreach ($relIds as $key => $r) {
    $file = $imagenes[$key][0];
    $nuevasRels .= '<Relationship Id="' . $r['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $file . '"/>';
}
$relsXml = str_replace('</Relationships>', $nuevasRels . '</Relationships>', $relsXml);

// 3) Reescribir document.xml y document.xml.rels, y copiar las imágenes a word/media/
$zip2 = new ZipArchive();
$zip2->open($docPath);
$zip2->deleteName('word/document.xml');
$zip2->addFromString('word/document.xml', $docXml);
$zip2->deleteName('word/_rels/document.xml.rels');
$zip2->addFromString('word/_rels/document.xml.rels', $relsXml);
foreach ($imagenes as $key => $def) {
    $file = $def[0];
    $zip2->addFile($imgDir . $file, 'word/media/' . $file);
}
$zip2->close();

echo "Documento generado: {$docPath}\n";

// ═══════════════════════════════════════════════════════════
//  Convertir a PDF con LibreOffice headless
// ═══════════════════════════════════════════════════════════
$loExe = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';
if (!file_exists($loExe)) {
    fwrite(STDERR, "LibreOffice no está instalado; no se pudo generar el PDF.\n");
    exit(1);
}
$cmd = '"' . $loExe . '" --headless --convert-to pdf --outdir "' . $outDir . '" "' . $docPath . '"';
exec($cmd, $loOut, $exitCode);

if ($exitCode !== 0 || !file_exists($pdfPath)) {
    fwrite(STDERR, "No se pudo generar el PDF.\n");
    print_r($loOut);
    exit(1);
}

echo "PDF generado: {$pdfPath}\n";
