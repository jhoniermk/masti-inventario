# MASTI Inventario

Sistema de inventario y control de equipos de la **Oficina de Gestión Informática — Sistemas y Soporte Técnico de la Universidad Tecnológica del Chocó**, integrado con la mesa de ayuda **osTicket**.

Gestiona equipos, entradas y salidas por diagnóstico, diagnósticos técnicos, préstamos, insumos (discos y memorias RAM), historial de movimientos y plantillas documentales (actas generadas automáticamente en DOCX/PDF).

## Documentación

La carpeta `storage/docs/generados/` (no versionada; se regenera con los scripts de `scripts/`) contiene:

- **Manual de Instalación** — instalación completa de XAMPP, osTicket y MASTI, paso a paso.
- **Manual de Usuario** — cómo usar cada módulo del sistema.
- **Manual Procedimental** — el procedimiento formal (objetivo, alcance, responsables, puntos de control).
- **Soportes Técnicos** — evidencia técnica del desarrollo (arquitectura, base de datos, motor de documentos).

Para regenerarlos: `php scripts/generar_manual_instalacion.php` (y los equivalentes `generar_manual_usuario.php`, `generar_manual_procedimental.php`, `generar_soportes_tecnicos.php`). Requieren LibreOffice instalado para la conversión a PDF.

## Requisitos

- PHP 8.2 o superior, con las extensiones `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`, `curl`, `intl`, `fileinfo`.
- MySQL / MariaDB.
- Apache (con `mod_rewrite`) — o el servidor incluido en XAMPP.
- [Composer](https://getcomposer.org/).
- Una instalación de **osTicket** funcionando en el mismo servidor (ver sección de integración).
- [LibreOffice](https://www.libreoffice.org/) — opcional, solo para generar los documentos/manuales en PDF.

## Instalación

1. Copiar este proyecto a `C:\xampp\htdocs\masti-inventario` (o la carpeta equivalente de tu servidor).

2. Instalar las dependencias de PHP:

   ```
   composer install
   ```

3. Crear la base de datos e importar el esquema (phpMyAdmin o línea de comandos):

   ```
   mysql -u root -p masti_inventario < masti_inventario.sql
   ```

   (si la base de datos `masti_inventario` todavía no existe, créala primero: `CREATE DATABASE masti_inventario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`)

4. Configurar la conexión, por variables de entorno o editando directamente `config/database.php` / `config/app.php`:

   | Variable      | Por defecto         | Descripción                                   |
   |---------------|----------------------|------------------------------------------------|
   | `DB_HOST`     | `localhost`          | Host de MySQL                                   |
   | `DB_NAME`     | `masti_inventario`   | Base de datos de MASTI                          |
   | `DB_USER`     | `root`                | Usuario de MySQL                                |
   | `DB_PASS`     | *(vacío)*             | Contraseña de MySQL                             |
   | `BASE_URL`    | `/masti-inventario/` | Ruta base de la aplicación                      |
   | `OSTICKET_URL`| `/osticket/`          | Ruta base de la instalación de osTicket         |

   > MASTI usa el mismo usuario/contraseña de MySQL para su propia base de datos y, en modo de solo lectura, para la de osTicket (`getPDOOsTicket()` en `config/database.php`).

5. Abrir `http://localhost/masti-inventario/` — si todo está bien configurado, redirige al login de osTicket (ver siguiente sección).

## Integración con osTicket

MASTI **no tiene una pantalla de inicio de sesión propia**: se abre siempre desde el panel de agentes de osTicket, que ya validó la identidad del agente. Esto requiere dos cambios en la instalación de osTicket, ambos en `include/staff/header.inc.php`.

### 1. Enlace "MASTI Inventario" en la barra superior

Agregar, junto al saludo del agente (línea con `Welcome, %s`):

```php
| <a href="/masti-inventario/index.php?staff_id=<?php echo (int) $thisstaff->getId(); ?>&usuario=<?php echo urlencode(trim($thisstaff->getFirstName().' '.$thisstaff->getLastName())); ?>" class="no-pjax" target="_blank" id="masti-inventario-link"><?php echo __('MASTI Inventario'); ?></a>
```

Al hacer clic, MASTI recibe el `staff_id` del agente y lo valida contra `ost_staff` / `ost_department` (conexión de solo lectura, ver `config/app.php`) antes de abrir el panel — sin pedir una contraseña nueva.

### 2. Botón "Enviar a Inventario" dentro de un ticket

Permite enviar un ticket directamente al módulo de Entradas de MASTI (pestaña "Solicitudes desde tickets") sin salir de osTicket. Se agrega como un bloque `<script>` después del enlace anterior, en el mismo archivo; el bloque completo está documentado en el Manual de Instalación (sección 8) y en `include/staff/header.inc.php` de la instalación de osTicket de referencia — se apoya en el endpoint `modulos/entradas/recibir_ticket.php` de MASTI, que acepta las acciones `estado`, `enviar` y `cancelar` por `GET` (JSON) usando la misma sesión del agente.

### Verificación

- El enlace "MASTI Inventario" aparece en la barra superior del panel de agentes.
- Al hacer clic, MASTI abre ya autenticado con el mismo agente.
- Dentro de un ticket aparece el botón "Enviar a Inventario" / "Cancelar Inventario" según el estado de la solicitud.

Si el enlace no aparece o MASTI muestra "Sesión no válida", revisar que `staff_id` corresponda a un agente activo en `ost_staff` y que `config/database.php` tenga las credenciales correctas hacia la base de datos `osticket`.

## Estructura del proyecto

```
modulos/        Módulos funcionales (equipos, entradas, diagnosticos, salidas,
                prestamos, insumos, historial, plantillas, editor, perfil)
api/            Endpoints internos (generación de DOCX, plantillas, etc.)
includes/       Componentes compartidos de interfaz
config/         Configuración de la aplicación y conexión a bases de datos
reportes/       Generación de reportes (Excel/PDF)
scripts/        Utilidades de línea de comandos (incluye los generadores de manuales)
assets/         CSS, JS, imágenes y plantillas DOCX institucionales
storage/        Archivos generados en tiempo de ejecución (no versionado en su mayoría)
database/       Esquema y migraciones SQL
```

## Despliegue

### Railway (hosting en vivo)

El proyecto incluye un `Dockerfile` (imagen base `php:8.2-apache`, con `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`, `curl`, `intl`, `fileinfo` y `mod_rewrite` habilitado) y un `railway.json` que le indica a [Railway](https://railway.app) que use ese Dockerfile como builder.

> Un intento anterior usó `nixpacks.toml` para instalar Apache vía Nix, pero el paquete `apache2` no existe con ese nombre en nixpkgs y el enfoque asumía una estructura Debian (`a2enmod`, `/etc/apache2/sites-enabled`) que Nixpacks no provee. Se reemplazó por el Dockerfile, que es el método soportado de forma nativa y estándar.

Pasos para desplegar (proyecto nuevo en Railway):

1. **Crear el proyecto** → "GitHub Repository" → autorizar la GitHub App de Railway si es la primera vez → seleccionar `jhoniermk/masti-inventario`. Railway detecta el `Dockerfile` y construye la imagen automáticamente.
2. **Agregar una base de datos MySQL** al mismo proyecto (botón "Add" → "Database" → "MySQL"). Railway la provisiona y expone sus credenciales como variables (`MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`).
3. **Variables de entorno** del servicio `masti-inventario` (pestaña *Variables*), referenciando las del servicio MySQL con la sintaxis `${{NombreDelServicioMySQL.VARIABLE}}`:

   | Variable | Valor |
   |---|---|
   | `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
   | `DB_NAME` | `masti_inventario` |
   | `DB_USER` | `${{MySQL.MYSQLUSER}}` |
   | `DB_PASS` | `${{MySQL.MYSQLPASSWORD}}` |
   | `BASE_URL` | `/` (en producción se sirve desde la raíz del dominio, no desde `/masti-inventario/`) |
   | `OSTICKET_URL` | URL pública del servicio de osTicket en Railway (p. ej. `https://osticket-utch-production.up.railway.app/`) |
   | `APP_ENV` | `production` |

   > MASTI usa la **misma** conexión (`DB_HOST`/`DB_USER`/`DB_PASS`) para su propia base de datos (`DB_NAME`) y para la base `osticket` (nombre fijo, ver `getPDOOsTicket()` en `config/database.php`). Por eso ambas bases deben existir en la **misma** instancia MySQL, y el usuario de MySQL debe tener permisos sobre las dos.
4. **Importar los datos**: con el cliente de MySQL (o `railway connect mysql` / un túnel) importar `masti_inventario.sql` en la base `masti_inventario`, y el `.sql` de osTicket en la base `osticket`, ambas en la misma instancia provisionada en el paso 2.
5. **Generar un dominio público**: *Settings → Networking → Generate Domain* en el servicio `masti-inventario` (y de igual forma en el servicio de osTicket, ver más abajo).
6. **Desplegar osTicket como segundo servicio** del mismo proyecto Railway, repitiendo el paso 1 con el repositorio `jhoniermk/osticket-utch`, apuntando su propio `include/ost-config.php` (variables `DBHOST`/`DBUSER`/`DBPASS`) a la **misma** base de datos MySQL del paso 2 (base `osticket`).

Corrección aplicada para este despliegue multi-dominio: `config/app.php` redirigía al login de osTicket con una ruta relativa fija (`/osticket/scp/login.php`), válida solo cuando ambas apps comparten dominio (XAMPP local). Ahora usa la constante `OSTICKET_URL`, para funcionar también cuando cada servicio tiene su propio dominio en Railway.

### Otros hostings (cPanel / LAMP tradicional)

Basta con subir el código, instalar las dependencias con `composer install --no-dev` e importar `masti_inventario.sql`; el `Dockerfile` no es necesario en ese caso.
