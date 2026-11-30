-- ══════════════════════════════════════════════════════════════
--  MASTI – Módulo Salidas por Diagnóstico
--  Tabla + datos de ejemplo (vinculados a diagnósticos finalizados)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS salidas (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entrada_id            INT UNSIGNED NOT NULL,
    dependencia_destino   VARCHAR(120) NOT NULL,
    persona_recibe        VARCHAR(120) NOT NULL,
    cargo_recibe          VARCHAR(100) DEFAULT NULL,
    fecha_salida          DATE         NOT NULL,
    diagnostico_rel       VARCHAR(250) DEFAULT NULL,
    accesorios_entregados TEXT         DEFAULT NULL,
    observaciones         TEXT         DEFAULT NULL,
    estado                ENUM('Pendiente','Listo para entregar','Entregado')
                              NOT NULL DEFAULT 'Pendiente',
    creado_en             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE  KEY uq_entrada     (entrada_id),
    CONSTRAINT fk_salida_entrada FOREIGN KEY (entrada_id)
        REFERENCES entradas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Entregados (8) ─────────────────────────────────────────────
INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Carlos Palacios',    'Coordinador de sistemas',
    '2026-10-12', 'Correctivo finalizado: limpieza de teclado',
    'Cargador, Mouse', 'Equipo entregado en perfectas condiciones. Teclas operativas.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-024';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Sandra Rodríguez',   'Secretaria académica',
    '2026-10-12', 'Correctivo finalizado: ampliación de RAM',
    'Cargador', 'Rendimiento mejorado. Se verifica arranque correcto.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-023';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Luis Mosquera',      'Auxiliar administrativo',
    '2026-10-13', 'Correctivo finalizado: reemplazo conector DC',
    'Cargador, Cable de poder', 'Carga de batería verificada. Sin fallas.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-022';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Angélica Torres',    'Docente',
    '2026-10-13', 'Correctivo finalizado: eliminación de malware',
    'Cargador', 'Sistema limpio y actualizado. Antivirus instalado.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-021';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Rodrigo Asprilla',   'Jefe de dependencia',
    '2026-10-14', 'Correctivo finalizado: reparación de puertos USB',
    'Mouse, Teclado', 'Puertos USB operativos. Controladores actualizados.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-020';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Yenny Mena',         'Auxiliar de biblioteca',
    '2026-10-14', 'Correctivo finalizado: sustitución batería CMOS',
    'Cable de poder', 'Fecha y hora estables. BIOS restaurado correctamente.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-019';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Hernán Cuesta',      'Técnico de soporte',
    '2026-10-15', 'Correctivo finalizado: reemplazo de SSD',
    'Cargador, Mouse, Teclado', 'Datos recuperados. Sistema reinstalado.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-018';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Diana Córdoba',      'Directora de facultad',
    '2026-10-17', 'Correctivo finalizado: tarjeta de red inalámbrica',
    'Cargador', 'WiFi operativo. Validación funcional realizada hoy.', 'Entregado'
FROM entradas e WHERE e.codigo = 'TK-2026-016';

-- ── Listos para entregar (2) ─────────────────────────────────
INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Jorge Lemos',        'Coordinador académico',
    '2026-10-17', 'Correctivo finalizado: reemplazo cable flex pantalla',
    'Cargador, Maletín', 'Pantalla sin fallas. Listo para recogida.', 'Listo para entregar'
FROM entradas e WHERE e.codigo = 'TK-2026-015';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Patricia Hinestroza','Secretaria de decanatura',
    '2026-10-17', 'Correctivo finalizado: limpieza y pasta térmica',
    'Cargador, Mouse', 'Temperatura normalizada. Pendiente de recogida.', 'Listo para entregar'
FROM entradas e WHERE e.codigo = 'TK-2026-014';

-- ── Pendientes de salida (2) ─────────────────────────────────
INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Marcela Ibargüen',   'Jefa de talento humano',
    '2026-10-17', 'Correctivo finalizado: reinstalación del sistema operativo',
    'Cargador, Teclado', '', 'Pendiente'
FROM entradas e WHERE e.codigo = 'TK-2026-010';

INSERT IGNORE INTO salidas
    (entrada_id, dependencia_destino, persona_recibe, cargo_recibe,
     fecha_salida, diagnostico_rel, accesorios_entregados, observaciones, estado)
SELECT e.id, e.dependencia,
    'Ernesto Palacio',    'Auxiliar de rectoría',
    '2026-10-17', 'Correctivo finalizado: actualización de BIOS',
    'Cargador, Cable de poder', '', 'Pendiente'
FROM entradas e WHERE e.codigo = 'TK-2026-009';
