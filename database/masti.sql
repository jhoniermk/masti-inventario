-- =====================================================
-- Base de datos MASTI v1.0
-- Universidad Tecnológica del Chocó Diego Luis Córdoba
-- Oficina de Gestión Informática
-- =====================================================
-- INSTRUCCIONES:
--   1. Abre phpMyAdmin en http://localhost/phpmyadmin
--   2. Haz clic en "Importar"
--   3. Selecciona este archivo y ejecuta
-- =====================================================

CREATE DATABASE IF NOT EXISTS masti_inventario
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE masti_inventario;

-- =====================================================
-- TABLA: computadores
-- Equipos pertenecientes a la Oficina de Gestión Informática
-- =====================================================
CREATE TABLE IF NOT EXISTS computadores (
    id              INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    tipo            ENUM('Torre','Portátil','Todo en Uno') NOT NULL,
    marca           VARCHAR(100)     NOT NULL,
    modelo          VARCHAR(150)     NOT NULL,
    serial          VARCHAR(100)     NOT NULL,
    placa           VARCHAR(15)      NOT NULL,
    procesador      VARCHAR(200)     DEFAULT NULL,
    ram             VARCHAR(50)      DEFAULT NULL,
    almacenamiento  VARCHAR(100)     DEFAULT NULL,
    estado          ENUM('Bueno','Regular','Malo','En mantenimiento','Fuera de servicio') NOT NULL DEFAULT 'Bueno',
    observaciones   TEXT             DEFAULT NULL,
    fecha_registro  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_serial (serial),
    UNIQUE KEY uq_placa  (placa),
    INDEX idx_tipo   (tipo),
    INDEX idx_estado (estado),
    INDEX idx_marca  (marca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: movimientos
-- Historial de acciones realizadas en el sistema
-- =====================================================
CREATE TABLE IF NOT EXISTS movimientos (
    id              INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    tabla_origen    VARCHAR(50)      NOT NULL,
    registro_id     INT UNSIGNED     NOT NULL,
    tipo_accion     ENUM('CREAR','EDITAR','ELIMINAR','VER') NOT NULL,
    descripcion     TEXT             DEFAULT NULL,
    usuario         VARCHAR(100)     DEFAULT 'sistema',
    ip              VARCHAR(45)      DEFAULT NULL,
    fecha           DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_tabla (tabla_origen, registro_id),
    INDEX idx_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DATOS DE EJEMPLO (solo para pruebas iniciales)
-- =====================================================
INSERT INTO computadores (tipo, marca, modelo, serial, placa, procesador, ram, almacenamiento, estado, observaciones)
VALUES
    ('Portátil',    'HP',     'ProBook 440 G8',   '5CD1234ABC', '118-00123', 'Intel Core i5-1135G7', '16 GB', '512 GB SSD', 'Bueno',              'Equipo asignado al área de soporte para actividades administrativas.'),
    ('Torre',       'Lenovo', 'ThinkCentre M720',  'MJA0128C30', '118-03456', 'Intel Core i7-8700',   '8 GB',  '1 TB HDD',   'Bueno',              NULL),
    ('Todo en Uno', 'Dell',   'OptiPlex 7780',     'D3F4G5H617', '118-07890', 'Intel Core i7-10700',  '16 GB', '512 GB SSD', 'En mantenimiento',  'Pantalla con falla intermitente.'),
    ('Portátil',    'Acer',   'Aspire 5',          'NXCVB12345', '118-01234', 'AMD Ryzen 5 5500U',    '8 GB',  '256 GB SSD', 'Regular',            'Batería con vida reducida.'),
    ('Torre',       'HP',     'EliteDesk 800 G6',  '8Y7T6R5E4W', '118-05678', 'Intel Core i5-10500',  '16 GB', '512 GB SSD', 'Bueno',              NULL),
    ('Portátil',    'Lenovo', 'IdeaPad 3',         'Q1W2E3R4T5', '118-03012', 'AMD Ryzen 3 3250U',    '8 GB',  '1 TB HDD',   'Bueno',              NULL),
    ('Todo en Uno', 'HP',     'ProOne 600 G6',     'Z9X8C7V6B5', '118-09456', 'Intel Core i5-10500',  '8 GB',  '256 GB SSD', 'Fuera de servicio',  'Daño en tarjeta madre.'),
    ('Torre',       'Dell',   'OptiPlex 7060',     'LKJHGF1234', '118-06789', 'Intel Core i7-8700',   '16 GB', '1 TB HDD',   'En mantenimiento',  'Actualización de sistema operativo en proceso.');
