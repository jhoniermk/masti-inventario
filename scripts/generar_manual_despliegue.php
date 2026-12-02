<?php
/**
 * Genera el "Manual de Despliegue en Railway" (MASTI Inventario + osTicket)
 * a partir de la plantilla institucional oficial
 * (assets/plantillas/plantilla_instalacion.docx) — es, en esencia, la guía
 * de instalación de ambos sistemas en un servidor en la nube (Railway) en
 * vez de un servidor local (XAMPP).
 *
 * Misma mecánica que los demás generadores: no se toca el encabezado, el pie
 * de página ni el título de la plantilla — solo se agrega contenido al final
 * del cuerpo del documento (antes de <w:sectPr>), y luego se convierte a PDF
 * con LibreOffice. Las capturas de pantalla son reales, tomadas durante el
 * despliegue efectivamente realizado en esta sesión.
 *
 * Uso (CLI):  php scripts/generar_manual_despliegue.php
 */

$root    = dirname(__DIR__);
$tplPath = $root . '/assets/plantillas/plantilla_instalacion.docx';
$imgDir  = $root . '/assets/despliegue_railway/img/';
$outDir  = $root . '/storage/docs/generados/';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);

$docName = 'manual_despliegue_railway_masti_osticket.docx';
$pdfName = 'manual_despliegue_railway_masti_osticket.pdf';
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
    $size = $o['size'] ?? 22;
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

function body(string $text): string {
    return p($text, ['size' => 22, 'align' => 'both', 'after' => 140]);
}

function bodyB(array $parts, array $extra = []): string {
    $segs = [];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, array_merge(['align' => 'both', 'after' => 140], $extra));
}

function bulletB(array $parts): string {
    $segs = [['•  ', ['size' => 22, 'bold' => true]]];
    foreach ($parts as $part) {
        [$t, $b] = $part;
        $segs[] = [$t, ['size' => 22, 'bold' => $b]];
    }
    return pMixed($segs, ['indent' => 360, 'after' => 80, 'align' => 'both']);
}

function codeLine(string $text): string {
    return p($text, ['font' => 'Courier New', 'size' => 18, 'shd' => 'F1F5F3', 'after' => 0, 'indent' => 200]);
}

function callout(string $label, string $text, string $bg = 'EAF7EF', string $bar = '16A34A'): string {
    return pMixed([
        ["{$label}: ", ['bold' => true, 'size' => 22]],
        [$text, ['size' => 22]],
    ], ['pBdr' => ['left' => $bar], 'shd' => $bg, 'indent' => 200, 'after' => 160, 'before' => 80, 'align' => 'both']);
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

function tcXml(string $text, int $widthTw, array $o = []): string {
    $shd  = isset($o['shd']) ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['shd'] . '"/>' : '';
    $bold = !empty($o['bold']);
    $size = $o['size'] ?? 20;
    $pPr  = '<w:pPr><w:spacing w:after="40" w:line="240" w:lineRule="auto"/></w:pPr>';
    $run  = runXml($text, ['bold' => $bold, 'size' => $size]);
    return '<w:tc><w:tcPr><w:tcW w:w="' . $widthTw . '" w:type="dxa"/>' . $shd . '<w:vAlign w:val="center"/></w:tcPr><w:p>' . $pPr . $run . '</w:p></w:tc>';
}

function trRow(string $cellsXml): string {
    return '<w:tr>' . $cellsXml . '</w:tr>';
}

function tableXml(array $widths, array $header, array $rows): string {
    $borderColor = 'BFC9C3';
    $side = function (string $tag) use ($borderColor) {
        return '<w:' . $tag . ' w:val="single" w:sz="4" w:space="0" w:color="' . $borderColor . '"/>';
    };
    $borders = '<w:tblBorders>' . $side('top') . $side('left') . $side('bottom') . $side('right') . $side('insideH') . $side('insideV') . '</w:tblBorders>';
    $totalW = array_sum($widths);
    $grid = '<w:tblGrid>';
    foreach ($widths as $w) $grid .= '<w:gridCol w:w="' . $w . '"/>';
    $grid .= '</w:tblGrid>';
    $tblPr = '<w:tblPr><w:tblW w:w="' . $totalW . '" w:type="dxa"/>' . $borders . '<w:tblLayout w:type="fixed"/></w:tblPr>';
    $xml = '<w:tbl>' . $tblPr . $grid;
    $headerCells = '';
    foreach ($header as $i => $h) $headerCells .= tcXml($h, $widths[$i], ['bold' => true, 'shd' => 'EAF7EF']);
    $xml .= trRow($headerCells);
    foreach ($rows as $row) {
        $rowCells = '';
        foreach ($row as $i => $cellText) $rowCells .= tcXml($cellText, $widths[$i]);
        $xml .= trRow($rowCells);
    }
    $xml .= '</w:tbl>';
    return $xml . emptyP(160);
}

const TBL_W = 8838; // pgSz 12240 - pgMar left 1701 - right 1701

// ═══════════════════════════════════════════════════════════
//  Imágenes (capturas reales del despliegue realizado en Railway)
// ═══════════════════════════════════════════════════════════
$imagenes = [
    'github_no_autorizado' => ['01_github_no_autorizado.jpg', 4800000, 5265534],
    'repos_autorizados'    => ['02_repos_autorizados.jpg',    4800000, 5265534],
    'deploy_iniciado'      => ['03_deploy_iniciado.jpg',      4800000, 5265534],
    'canvas_building'      => ['04_canvas_building.jpg',      4800000, 5265534],
    'menu_add'             => ['05_menu_add.jpg',             4800000, 5265534],
    'elegir_mysql'         => ['06_elegir_mysql.jpg',         4800000, 5265534],
    'build_fallido'        => ['07_build_fallido.jpg',        4800000, 4464000],
    'build_exitoso'        => ['08_build_exitoso.jpg',        4800000, 4464000],
    'variables_mysql'      => ['09_variables_mysql.jpg',      4800000, 4464000],
    'variables_masti'      => ['10_variables_masti.jpg',      4800000, 4464000],
    'dominio_generado'     => ['11_dominio_generado.jpg',     4800000, 4464000],
    'canvas_online'        => ['12_canvas_online.jpg',        4800000, 4464000],
    'variables_osticket'   => ['13_variables_osticket.jpg',   4800000, 5265534],
    'osticket_building'    => ['14_osticket_building.jpg',    4800000, 5265534],
];

$relIds = [];
$picIdCounter = 600;
$i = 0;
foreach ($imagenes as $key => $def) {
    $i++;
    $relIds[$key] = ['rid' => 'rId' . (600 + $i), 'picId' => ++$picIdCounter];
}

function img(string $key): string {
    global $imagenes, $relIds;
    [$file, $w, $h] = $imagenes[$key];
    $r = $relIds[$key];
    return imageXml($r['rid'], $w, $h, $r['picId'], $file);
}

// ═══════════════════════════════════════════════════════════
//  Contenido
// ═══════════════════════════════════════════════════════════
$contenido = '';

$contenido .= body('Este documento deja constancia del despliegue en vivo de MASTI Inventario y osTicket en Railway (railway.app), realizado como alternativa de hospedaje en la nube al servidor local XAMPP usado durante el desarrollo. Todas las capturas de este documento son reales, tomadas durante el propio despliegue; no se omiten los problemas encontrados ni las correcciones aplicadas.');

// ── 1. Objetivo y alcance ─────────────────────────────────
$contenido .= h1('1', 'Objetivo y alcance');
$contenido .= bodyB([['Desplegar en un proveedor de hosting en la nube (', false], ['Railway', true], [') los dos sistemas que conforman la solución: ', false], ['MASTI Inventario', true], [' y la mesa de ayuda ', false], ['osTicket', true], [', manteniendo la misma integración que ya opera en el servidor local de la universidad (inicio de sesión único vía el panel de agentes de osTicket, ver Manual Procedimental).', false]]);
$contenido .= bulletB([['Un proyecto de Railway ', true], ['con tres servicios: el código de MASTI, el código de osTicket, y una base de datos MySQL compartida entre ambos.', false]]);
$contenido .= bulletB([['Cada servicio con su propio dominio público ', true], ['(subdominio *.up.railway.app), ya que a diferencia del servidor local no comparten la misma raíz de dominio.', false]]);

// ── 2. Arquitectura del despliegue ────────────────────────
$contenido .= h1('2', 'Arquitectura del despliegue');
$contenido .= bodyB([['A diferencia del servidor local (un único XAMPP con ambas aplicaciones bajo el mismo ', false], ['localhost', true], ['), en Railway cada aplicación corre en su propio contenedor, con su propio dominio. Ambos contenedores se conectan a la ', false], ['misma instancia de MySQL', true], [', porque MASTI necesita leer la base de datos de osTicket (ost_staff, ost_department, ost_ticket) para validar al agente y resolver datos del solicitante (ver config/database.php, función getPDOOsTicket()).', false]]);
$contenido .= tableXml([2800, 3200, 2838], ['Servicio', 'Repositorio GitHub', 'Contenido'], [
    ['masti-inventario', 'jhoniermk/masti-inventario', 'Sistema de inventario (PHP 8.2 + Apache)'],
    ['osticket-utch',     'jhoniermk/osticket-utch',     'Mesa de ayuda osTicket (PHP 8.2 + Apache)'],
    ['MySQL',             '(plugin de Railway)',         'Bases de datos masti_inventario y osticket'],
]);

// ── 3. Preparación del repositorio: Dockerfile ────────────
$contenido .= h1('3', 'Preparación del repositorio: Dockerfile');
$contenido .= bodyB([['Railway puede construir un proyecto de dos formas: detectando el lenguaje automáticamente (Nixpacks/Railpack) o usando un ', false], ['Dockerfile', true], [' propio del repositorio. Para ambas aplicaciones se optó por un Dockerfile explícito, por la razón documentada en la sección 5 de este manual.', false]]);
$contenido .= h2('3.1 Dockerfile de masti-inventario');
$contenido .= codeLine('FROM php:8.2-apache');
$contenido .= codeLine('');
$contenido .= codeLine('RUN apt-get update && apt-get install -y \\');
$contenido .= codeLine('        libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \\');
$contenido .= codeLine('        libonig-dev libicu-dev libxml2-dev libcurl4-openssl-dev unzip git \\');
$contenido .= codeLine('    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \\');
$contenido .= codeLine('    && docker-php-ext-install pdo_mysql mbstring gd zip xml curl intl fileinfo \\');
$contenido .= codeLine('    && a2enmod rewrite \\');
$contenido .= codeLine('    && rm -rf /var/lib/apt/lists/*');
$contenido .= codeLine('');
$contenido .= codeLine('COPY --from=composer:2 /usr/bin/composer /usr/bin/composer');
$contenido .= codeLine('');
$contenido .= codeLine('WORKDIR /app');
$contenido .= codeLine('COPY . /app');
$contenido .= codeLine('');
$contenido .= codeLine('RUN composer install --no-dev --optimize-autoloader --no-interaction \\');
$contenido .= codeLine('    && cp apache.conf /etc/apache2/sites-enabled/000-default.conf \\');
$contenido .= codeLine('    && mkdir -p storage/docs/generados storage/lo_profile temp \\');
$contenido .= codeLine('    && chmod -R 777 storage temp');
$contenido .= codeLine('');
$contenido .= codeLine('EXPOSE 80');
$contenido .= codeLine('CMD ["apache2-foreground"]');
$contenido .= emptyP(160);
$contenido .= bodyB([['El archivo ', false], ['railway.json', true], [' le indica a Railway que use este Dockerfile en vez de la detección automática:', false]]);
$contenido .= codeLine('{ "build": { "builder": "DOCKERFILE", "dockerfilePath": "Dockerfile" } }');

// ── 4. Creación del proyecto en Railway ───────────────────
$contenido .= h1('4', 'Creación del proyecto en Railway');
$contenido .= bodyB([['El inicio de sesión en Railway lo realiza siempre la propia persona responsable del despliegue (con su cuenta de GitHub); a partir de ahí, la creación del proyecto y la conexión del repositorio se hacen desde el panel "New Project" → "GitHub Repository". La primera vez es necesario autorizar la GitHub App de Railway para que pueda ver los repositorios de la cuenta.', false]]);
$contenido .= img('github_no_autorizado');
$contenido .= caption('Sin autorizar la GitHub App, Railway no encuentra repositorios ("No repositories found").');
$contenido .= bodyB([['Al autorizar el acceso (botón "Configure GitHub App"), Railway abre una ventana de GitHub donde la propia persona responsable concede el acceso a sus repositorios; ningún permiso de GitHub se concede automáticamente. Hecho esto, la búsqueda ya muestra la lista real de repositorios de la cuenta:', false]]);
$contenido .= img('repos_autorizados');
$contenido .= caption('Tras autorizar la GitHub App, aparecen los repositorios de la cuenta, incluidos masti-inventario y osticket-utch.');
$contenido .= bodyB([['Se seleccionó ', false], ['jhoniermk/masti-inventario', true], [' de la lista. Railway clona el repositorio y arranca el primer despliegue de inmediato, sin pasos adicionales:', false]]);
$contenido .= img('deploy_iniciado');
$contenido .= caption('Al seleccionar jhoniermk/masti-inventario, Railway inicia el primer despliegue.');
$contenido .= bodyB([['El servicio recién creado aparece como una tarjeta en el lienzo ("canvas") del proyecto, con su estado de construcción en vivo:', false]]);
$contenido .= img('canvas_building');
$contenido .= caption('El servicio aparece en el lienzo del proyecto mientras se construye.');

// ── 5. Un problema real de build y su solución ────────────
$contenido .= h1('5', 'Un problema real de build y su solución');
$contenido .= bodyB([['El primer intento de despliegue de MASTI ', false], ['falló', true], ['. El proyecto traía, de un intento previo, un archivo nixpacks.toml que intentaba instalar Apache como paquete de Nix bajo el nombre "apache2" — nombre que no existe en nixpkgs — y además asumía una estructura de Debian (a2enmod, /etc/apache2/sites-enabled) que el entorno de Nixpacks no provee así.', false]]);
$contenido .= img('build_fallido');
$contenido .= caption('Primer intento: "Build failed" — Railway (Nixpacks) no pudo instalar el paquete "apache2".');
$contenido .= codeLine('error: undefined variable \'apache2\'');
$contenido .= codeLine('at /app/.nixpacks/nixpkgs-....nix:19:9:');
$contenido .= codeLine('    apache2 composer php82 php82Extensions.curl ...');
$contenido .= emptyP(160);
$contenido .= bodyB([['Solución aplicada: ', true], ['se eliminó nixpacks.toml y se reemplazó por el Dockerfile de la sección 3, basado en la imagen oficial php:8.2-apache (un entorno Debian real, donde a2enmod y la estructura /etc/apache2 sí existen). El siguiente despliegue, generado automáticamente al hacer push del Dockerfile, terminó en éxito:', false]]);
$contenido .= img('build_exitoso');
$contenido .= caption('Tras el cambio a Dockerfile: "Deployment successful" (estado ACTIVE), y el intento anterior fallido queda visible en el historial.');

// ── 6. Base de datos MySQL compartida ─────────────────────
$contenido .= h1('6', 'Base de datos MySQL compartida');
$contenido .= bodyB([['Desde el botón "Add" del proyecto se agregó un servicio de base de datos ', false], ['MySQL', true], [' (plugin administrado por Railway), que ambas aplicaciones usan: MASTI para su propia base (masti_inventario) y para leer en solo lectura la base de osTicket (osticket); osTicket para su propia base.', false]]);
$contenido .= bodyB([['El botón "Add" (esquina superior derecha del lienzo del proyecto) despliega un menú con los tipos de servicio que se pueden agregar:', false]]);
$contenido .= img('menu_add');
$contenido .= caption('Menú "Add" del proyecto: GitHub Repository, Database, Template, Docker Image, etc.');
$contenido .= bodyB([['Dentro de la opción "Database" se eligió el motor que ya usan MASTI y osTicket en el servidor local:', false]]);
$contenido .= img('elegir_mysql');
$contenido .= caption('Dentro de "Database" se eligió MySQL (también ofrece PostgreSQL, Redis y MongoDB).');
$contenido .= img('variables_mysql');
$contenido .= caption('Railway provisiona automáticamente las credenciales de conexión como variables del servicio MySQL (valores ocultos en esta captura).');
$contenido .= bodyB([['Railway expone estas variables con los nombres ', false], ['MYSQLHOST', true], [', ', false], ['MYSQLPORT', true], [', ', false], ['MYSQLUSER', true], [', ', false], ['MYSQLPASSWORD', true], [' y ', false], ['MYSQLDATABASE', true], ['. Los demás servicios del mismo proyecto pueden referenciarlas sin copiar su valor, con la sintaxis ', false], ['${{MySQL.MYSQLHOST}}', true], ['.', false]]);

// ── 7. Variables de entorno de cada servicio ──────────────
$contenido .= h1('7', 'Variables de entorno de cada servicio');
$contenido .= bodyB([['config/database.php de MASTI ya estaba preparado para leer la conexión desde variables de entorno (con valores por defecto para XAMPP local si no existen). En Railway se configuraron así, referenciando el servicio MySQL del paso anterior en vez de escribir la contraseña real:', false]]);
$contenido .= img('variables_masti');
$contenido .= caption('Variables de masti-inventario cargadas mediante el editor "Raw Editor" de Railway (referencias ${{MySQL...}}, no contraseñas en texto plano).');
$contenido .= tableXml([2200, 6638], ['Variable', 'Valor'], [
    ['DB_HOST', '${{MySQL.MYSQLHOST}}'],
    ['DB_NAME', 'masti_inventario'],
    ['DB_USER', '${{MySQL.MYSQLUSER}}'],
    ['DB_PASS', '${{MySQL.MYSQLPASSWORD}}'],
    ['BASE_URL', '/'],
    ['OSTICKET_URL', 'https://osticket-utch-production.up.railway.app/'],
    ['APP_ENV', 'production'],
]);
$contenido .= bodyB([['Corrección aplicada durante este despliegue: ', true], ['config/app.php redirigía al login de osTicket con una ruta relativa fija (/osticket/scp/login.php), válida solo cuando ambas aplicaciones comparten dominio (como en XAMPP local). Se cambió para usar la constante OSTICKET_URL, necesaria porque en Railway cada servicio tiene su propio dominio:', false]]);
$contenido .= codeLine('// config/app.php — antes');
$contenido .= codeLine('header(\'Location: /osticket/scp/login.php\');');
$contenido .= codeLine('// config/app.php — después');
$contenido .= codeLine('header(\'Location: \' . OSTICKET_URL . \'scp/login.php\');');
$contenido .= emptyP(160);
$contenido .= bodyB([['osTicket no versiona su archivo include/ost-config.php ', false], ['(contiene credenciales reales; está en .gitignore desde que se publicó el repositorio, ver README de osticket-utch). Para que el contenedor de producción pueda generarlo sin exponer esas credenciales en GitHub, se añadió una plantilla sin datos reales (ost-config.railway.php.template) y un script docker-entrypoint.sh que la completa con las variables de entorno de Railway en cada arranque del contenedor:', false]]);
$contenido .= codeLine('#!/bin/sh');
$contenido .= codeLine('if [ ! -f /app/include/ost-config.php ]; then');
$contenido .= codeLine('    sed -e "s|__SECRET_SALT__|${SECRET_SALT}|g" \\');
$contenido .= codeLine('        -e "s|__ADMIN_EMAIL__|${ADMIN_EMAIL}|g" \\');
$contenido .= codeLine('        -e "s|__DBHOST__|${DBHOST}|g" -e "s|__DBNAME__|${DBNAME}|g" \\');
$contenido .= codeLine('        -e "s|__DBUSER__|${DBUSER}|g" -e "s|__DBPASS__|${DBPASS}|g" \\');
$contenido .= codeLine('        /app/include/ost-config.railway.php.template > /app/include/ost-config.php');
$contenido .= codeLine('fi');
$contenido .= codeLine('exec apache2-foreground');
$contenido .= emptyP(160);
$contenido .= img('variables_osticket');
$contenido .= caption('Variables del servicio osticket-utch ya guardadas (SECRET_SALT, ADMIN_EMAIL, DBHOST, DBNAME, DBUSER, DBPASS — valores ocultos en esta captura).');

// ── 8. Dominio público y segundo servicio ─────────────────
$contenido .= h1('8', 'Dominio público y despliegue de osTicket');
$contenido .= bodyB([['Por defecto un servicio de Railway no es accesible desde internet ("Unexposed service"). Desde Settings → Networking → "Generate Domain" se generó un subdominio público gratuito de Railway para masti-inventario:', false]]);
$contenido .= img('dominio_generado');
$contenido .= caption('Dominio público generado: masti-inventario-production.up.railway.app (puerto 80, el expuesto por el Dockerfile).');
$contenido .= bodyB([['Con el dominio generado y las variables de entorno aplicadas, el lienzo del proyecto refleja el estado final de ambos servicios ya en línea:', false]]);
$contenido .= img('canvas_online');
$contenido .= caption('Estado del proyecto tras configurar variables y dominio: MySQL y masti-inventario en línea ("Online").');
$contenido .= bodyB([['El mismo procedimiento (Dockerfile propio, variables de entorno referenciando el MySQL compartido, dominio público) se repitió para el repositorio jhoniermk/osticket-utch, agregado como segundo servicio del mismo proyecto de Railway:', false]]);
$contenido .= img('osticket_building');
$contenido .= caption('Construcción del segundo servicio (osticket-utch) con su propio Dockerfile, en el mismo proyecto de Railway.');

// ── 9. Conclusión ──────────────────────────────────────────
$contenido .= h1('9', 'Conclusión');
$contenido .= bodyB([['Este despliegue deja los dos sistemas corriendo en contenedores independientes en Railway, cada uno con su propio Dockerfile y dominio público, compartiendo una única base de datos MySQL administrada por el propio proveedor. Los problemas reales encontrados (el error de Nixpacks con el paquete "apache2" y la ruta de redirección fija a osTicket) quedaron documentados con su causa y su corrección, en vez de omitirse.', false]]);

// ═══════════════════════════════════════════════════════════
//  Ensamblar el documento final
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

$marcador = '</w:p><w:sectPr';
if (substr_count($docXml, $marcador) !== 1) {
    fwrite(STDERR, "La plantilla institucional cambió de estructura y no se pudo completar.\n");
    exit(1);
}
$docXml = str_replace($marcador, '</w:p>' . $contenido . '<w:sectPr', $docXml);

$nuevasRels = '';
foreach ($relIds as $key => $r) {
    $file = $imagenes[$key][0];
    $nuevasRels .= '<Relationship Id="' . $r['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $file . '"/>';
}
$relsXml = str_replace('</Relationships>', $nuevasRels . '</Relationships>', $relsXml);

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
