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

El proyecto incluye `railway.json` y `nixpacks.toml` para desplegarse en [Railway](https://railway.app) (PHP 8.2 + Apache vía Nixpacks). Para otros hostings con cPanel/LAMP tradicional, basta con subir el código, instalar las dependencias con `composer install --no-dev` e importar `masti_inventario.sql`.
