-- ══════════════════════════════════════════════════════════════
--  MASTI – Módulo Insumos
--  Registro de unidades de almacenamiento (SSD, HDD, NVMe)
--  capacidad_gb se guarda en GB (1 TB = 1000 GB)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS insumos (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo           ENUM('SSD','HDD','NVMe') NOT NULL,
    marca          VARCHAR(100) NOT NULL,
    modelo         VARCHAR(150) NOT NULL,
    capacidad_gb   INT UNSIGNED NOT NULL,
    serial         VARCHAR(100) NOT NULL,
    estado         ENUM('Bueno','Regular','Malo') NOT NULL DEFAULT 'Bueno',
    creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_insumo_serial (serial),
    KEY idx_insumo_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Actualización para instalaciones creadas antes de existir la capacidad:
-- 1) agregar la columna, 2) completar la capacidad de los discos existentes,
-- 3) hacerla obligatoria.
--   ALTER TABLE insumos ADD COLUMN IF NOT EXISTS capacidad_gb INT UNSIGNED NULL AFTER modelo;
--   UPDATE insumos SET capacidad_gb = 0 WHERE capacidad_gb IS NULL;   -- ajustar valores reales
--   ALTER TABLE insumos MODIFY capacidad_gb INT UNSIGNED NOT NULL;

-- Actualización para instalaciones creadas antes de existir el estado:
--   ALTER TABLE insumos ADD COLUMN estado ENUM('Bueno','Regular','Malo') NOT NULL DEFAULT 'Bueno' AFTER serial;

-- ══════════════════════════════════════════════════════════════
--  Uso de discos en diagnósticos
--  Cada fila = un disco de Insumos usado en un documento generado desde
--  Diagnósticos Técnicos. Guarda una copia de los datos del disco y los
--  nombres, para que el registro se conserve aunque luego se edite o se
--  elimine el disco, el diagnóstico, la plantilla o el documento.
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS insumos_usos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    insumo_id        INT UNSIGNED NULL,
    rol              ENUM('Disco original','Disco instalado') NOT NULL,
    tipo             ENUM('SSD','HDD','NVMe') NOT NULL,
    marca            VARCHAR(100) NOT NULL,
    modelo           VARCHAR(150) NOT NULL,
    capacidad_gb     INT UNSIGNED NOT NULL,
    serial           VARCHAR(100) NOT NULL,
    diagnostico_id   INT UNSIGNED NULL,
    ticket           VARCHAR(30)  NOT NULL,
    placa            VARCHAR(15)  NOT NULL DEFAULT '',   -- placa del computador donde se usó el disco
    template_id      INT UNSIGNED NULL,
    plantilla        VARCHAR(200) NOT NULL,
    documento_id     INT UNSIGNED NULL,
    documento        VARCHAR(255) NOT NULL,
    usuario          VARCHAR(100) NOT NULL DEFAULT 'admin',
    usado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_uso_insumo (insumo_id),               -- un disco solo puede usarse UNA vez
    KEY idx_uso_diag   (diagnostico_id),
    KEY idx_uso_fecha  (usado_en),
    CONSTRAINT fk_uso_insumo FOREIGN KEY (insumo_id)       REFERENCES insumos(id)             ON DELETE SET NULL,
    CONSTRAINT fk_uso_diag   FOREIGN KEY (diagnostico_id)  REFERENCES diagnosticos(id)        ON DELETE SET NULL,
    CONSTRAINT fk_uso_tpl    FOREIGN KEY (template_id)     REFERENCES document_templates(id)  ON DELETE SET NULL,
    CONSTRAINT fk_uso_doc    FOREIGN KEY (documento_id)    REFERENCES generated_documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Actualización para instalaciones creadas antes de la placa y la regla de un solo uso:
--   ALTER TABLE insumos_usos ADD COLUMN placa VARCHAR(15) NOT NULL DEFAULT '' AFTER ticket;
--   UPDATE insumos_usos u JOIN diagnosticos d ON d.id = u.diagnostico_id JOIN entradas e ON e.id = d.entrada_id
--          SET u.placa = e.placa WHERE u.placa = '';
--   -- dejar un solo registro por disco (se conserva el más reciente):
--   DELETE u FROM insumos_usos u JOIN insumos_usos n ON n.insumo_id = u.insumo_id AND n.id > u.id;
--   ALTER TABLE insumos_usos DROP INDEX idx_uso_insumo, ADD UNIQUE KEY uq_uso_insumo (insumo_id);
