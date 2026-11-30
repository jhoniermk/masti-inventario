-- ══════════════════════════════════════════════════════════════
--  MASTI – Módulo Préstamos
--  Tabla + datos de ejemplo vinculados a computadores de la oficina
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS prestamos (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    computador_id         INT UNSIGNED NOT NULL,
    codigo                VARCHAR(20)  NOT NULL UNIQUE,
    tipo                  ENUM('Entregado','Recibido') NOT NULL DEFAULT 'Entregado',
    dependencia_origen    VARCHAR(120) DEFAULT NULL,
    dependencia_destino   VARCHAR(120) DEFAULT NULL,
    persona_entrega       VARCHAR(120) DEFAULT NULL,
    persona_recibe        VARCHAR(120) NOT NULL,
    fecha_prestamo        DATE         NOT NULL,
    fecha_devolucion_prev DATE         DEFAULT NULL,
    fecha_devolucion_real DATE         DEFAULT NULL,
    estado_inicial        ENUM('Bueno','Regular','Malo') NOT NULL DEFAULT 'Bueno',
    accesorios            TEXT         DEFAULT NULL,
    observaciones         TEXT         DEFAULT NULL,
    estado                ENUM('Activo','Devuelto','Vencido') NOT NULL DEFAULT 'Activo',
    creado_en             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_prestamo_computador FOREIGN KEY (computador_id)
        REFERENCES computadores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Devueltos (8) ──────────────────────────────────────────────
INSERT IGNORE INTO prestamos (computador_id,codigo,tipo,dependencia_origen,dependencia_destino,persona_entrega,persona_recibe,fecha_prestamo,fecha_devolucion_prev,fecha_devolucion_real,estado_inicial,accesorios,observaciones,estado)
VALUES
(3,'PR-2026-001','Entregado','Gestión Informática','Bienestar Universitario','Jhonier Mosquera','Laura Mosquera','2026-09-02','2026-09-16','2026-09-15','Bueno','Cargador, Mouse','Equipo entregado para apoyo en actividades de bienestar.','Devuelto'),
(5,'PR-2026-002','Recibido','Rectoría','Gestión Informática','Ana Córdoba','Carlos Ramírez','2026-09-05','2026-09-20','2026-09-18','Bueno','Cargador','Equipo recibido en préstamo temporal para revisión.','Devuelto'),
(7,'PR-2026-003','Entregado','Gestión Informática','Facultad de Ciencias','Jhonier Mosquera','Juan Pérez','2026-09-08','2026-09-22','2026-09-21','Bueno','Cargador, Maletín','Préstamo para actividades académicas de la facultad.','Devuelto'),
(2,'PR-2026-004','Recibido','Planeación','Gestión Informática','María Torres','María Gómez','2026-09-12','2026-09-26','2026-09-25','Regular','Cable de poder','Equipo recibido con pantalla con rayaduras menores.','Devuelto'),
(4,'PR-2026-005','Entregado','Gestión Informática','Registro Académico','Jhonier Mosquera','Andrés Castillo','2026-09-15','2026-09-30','2026-09-28','Bueno','Cargador, Teclado','Soporte para proceso de matrículas.','Devuelto'),
(8,'PR-2026-006','Recibido','Tesorería','Gestión Informática','Sandra Lozano','Sofía Morales','2026-09-20','2026-10-04','2026-10-03','Bueno','Cargador','Préstamo solicitado para cierre fiscal.','Devuelto'),
(6,'PR-2026-007','Entregado','Gestión Informática','Dirección de Extensión','Jhonier Mosquera','Daniel Herrera','2026-09-25','2026-10-09','2026-10-08','Bueno','Cargador, Mouse','Apoyo a evento de extensión universitaria.','Devuelto'),
(9,'PR-2026-008','Recibido','Recursos Humanos','Gestión Informática','Patricia Ibargüen','Carolina Díaz','2026-09-30','2026-10-14','2026-10-12','Bueno','Cargador','Equipo recibido mientras se tramita mantenimiento.','Devuelto');

-- ── Vencidos (3) ───────────────────────────────────────────────
INSERT IGNORE INTO prestamos (computador_id,codigo,tipo,dependencia_origen,dependencia_destino,persona_entrega,persona_recibe,fecha_prestamo,fecha_devolucion_prev,estado_inicial,accesorios,observaciones,estado)
VALUES
(10,'PR-2026-009','Entregado','Gestión Informática','Departamento de Sistemas','Jhonier Mosquera','Rodrigo Asprilla','2026-09-10','2026-09-24','Bueno','Cargador','Sin devolución. Pendiente de gestión.','Vencido'),
(3,'PR-2026-010','Recibido','Secretaría General','Gestión Informática','Yenny Mena','Hernán Cuesta','2026-09-15','2026-09-29','Regular','Cable de poder','Sin devolución. Se notificó al área.','Vencido'),
(5,'PR-2026-011','Entregado','Gestión Informática','Decanatura de Ingeniería','Jhonier Mosquera','Diana Córdoba','2026-09-18','2026-10-02','Bueno','Cargador, Mouse','Sin devolución. Segunda notificación enviada.','Vencido');

-- ── Activos (4) ────────────────────────────────────────────────
INSERT IGNORE INTO prestamos (computador_id,codigo,tipo,dependencia_origen,dependencia_destino,persona_entrega,persona_recibe,fecha_prestamo,fecha_devolucion_prev,estado_inicial,accesorios,observaciones,estado)
VALUES
(1,'PR-2026-012','Entregado','Gestión Informática','Bienestar Universitario','Jhonier Mosquera','Jorge Lemos','2026-10-10','2026-10-25','Bueno','Cargador, Maletín','Equipo para apoyo institucional.','Activo'),
(6,'PR-2026-013','Recibido','Vicerrectoría Académica','Gestión Informática','Angélica Torres','Marcela Ibargüen','2026-10-13','2026-10-30','Bueno','Cargador','Préstamo mientras se repara el equipo de la oficina.','Activo'),
(8,'PR-2026-014','Entregado','Gestión Informática','Centro de Idiomas','Jhonier Mosquera','Ernesto Palacio','2026-10-15','2026-11-01','Bueno','Cargador, Mouse, Teclado','Apoyo a laboratorio de idiomas.','Activo'),
(2,'PR-2026-015','Entregado','Gestión Informática','Facultad de Ciencias Naturales','Jhonier Mosquera','Sandra Rodríguez','2026-10-18','2026-11-05','Bueno','Cargador','Préstamo para actividades de investigación.','Activo');
