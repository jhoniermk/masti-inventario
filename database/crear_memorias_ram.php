<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getPDO();

$pdo->exec("
CREATE TABLE IF NOT EXISTS memorias_ram (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tipo_ddr       ENUM('DDR3','DDR4','DDR5') NOT NULL,
    marca          VARCHAR(100) NOT NULL,
    modelo         VARCHAR(150) NOT NULL,
    capacidad_gb   SMALLINT UNSIGNED NOT NULL,
    serial         VARCHAR(100) NOT NULL,
    creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ram_serial (serial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS memorias_ram_usos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    memoria_id     INT UNSIGNED NOT NULL,
    tipo_ddr       ENUM('DDR3','DDR4','DDR5') NOT NULL,
    marca          VARCHAR(100) NOT NULL,
    modelo         VARCHAR(150) NOT NULL,
    capacidad_gb   SMALLINT UNSIGNED NOT NULL,
    serial         VARCHAR(100) NOT NULL,
    diagnostico_id INT UNSIGNED NULL,
    ticket         VARCHAR(50)  NOT NULL DEFAULT '',
    placa          VARCHAR(15)  NOT NULL DEFAULT '',
    plantilla      VARCHAR(255) NOT NULL DEFAULT '',
    documento      VARCHAR(255) NOT NULL DEFAULT '',
    usuario        VARCHAR(100) NOT NULL DEFAULT '',
    usado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ram_uso (memoria_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

echo "Tablas creadas OK\n";
