-- ============================================================
-- MASTI – Módulo de Plantillas Documentales
-- Ejecutar sobre la BD masti_inventario
-- ============================================================

CREATE TABLE IF NOT EXISTS document_templates (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(255)  NOT NULL,
    description  TEXT,
    category     VARCHAR(100)  DEFAULT 'General',
    version      VARCHAR(20)   DEFAULT '1.0',
    original_path   VARCHAR(600) NOT NULL  COMMENT 'Ruta relativa del DOCX original',
    configured_path VARCHAR(600)            COMMENT 'Ruta relativa del DOCX con controles guardados',
    status       ENUM('borrador','activa','inactiva') DEFAULT 'borrador',
    created_by   VARCHAR(150)  DEFAULT 'admin',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_fields (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id      INT UNSIGNED NOT NULL,
    field_key        VARCHAR(100) NOT NULL   COMMENT 'Identificador único = SDT tag en DOCX',
    label            VARCHAR(255) NOT NULL   COMMENT 'Nombre visible del campo',
    field_type       ENUM('text','textarea','number','date','select') DEFAULT 'text',
    color            VARCHAR(20)  DEFAULT '#0969EB',
    required         TINYINT(1)   DEFAULT 0,
    validation_rules VARCHAR(500)            COMMENT 'Regex u otras reglas',
    default_value    TEXT,
    placeholder      VARCHAR(255),
    options_list     TEXT                   COMMENT 'JSON: ["opcion1","opcion2"] para tipo select',
    data_source      VARCHAR(100),
    sort_order       INT UNSIGNED DEFAULT 0,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_template_field (template_id, field_key),
    CONSTRAINT fk_df_template FOREIGN KEY (template_id)
        REFERENCES document_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_field_locations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    field_id      INT UNSIGNED NOT NULL,
    cc_internal_id VARCHAR(80)   COMMENT 'InternalId de ONLYOFFICE (volátil)',
    cc_tag        VARCHAR(100) NOT NULL COMMENT 'SDT tag – identificador estable',
    location_type ENUM('paragraph','table_cell','header','footer') DEFAULT 'paragraph',
    original_text TEXT         COMMENT 'Texto original convertido en campo',
    CONSTRAINT fk_dfl_field FOREIGN KEY (field_id)
        REFERENCES document_fields(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS generated_documents (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id   INT UNSIGNED NOT NULL,
    document_path VARCHAR(600),
    pdf_path      VARCHAR(600),
    field_values  JSON,
    created_by    VARCHAR(150) DEFAULT 'admin',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gd_template FOREIGN KEY (template_id)
        REFERENCES document_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
