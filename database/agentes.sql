-- ══════════════════════════════════════════════════════════════
--  MASTI – Cargo del agente (quien elabora los documentos)
--  osTicket no guarda un cargo/puesto para el agente (solo nombre y
--  departamento), así que cada agente lo configura aquí una sola vez.
--  staff_id = ost_staff.staff_id (osTicket), no tiene llave foránea
--  porque vive en otra base de datos.
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS agentes_cargo (
    staff_id       INT UNSIGNED NOT NULL PRIMARY KEY,
    cargo          VARCHAR(150) NOT NULL,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
