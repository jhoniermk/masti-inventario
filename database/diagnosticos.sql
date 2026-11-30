-- ══════════════════════════════════════════════════════════════
--  MASTI – Módulo Diagnósticos Técnicos
--  Tabla + datos de ejemplo (vinculados a entradas existentes)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS diagnosticos (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entrada_id           INT UNSIGNED NOT NULL,
    diagnostico_tecnico  TEXT         DEFAULT NULL,
    procedimiento        TEXT         DEFAULT NULL,
    estado               ENUM('Pendiente','En diagnóstico','Finalizado','Con reparación')
                             NOT NULL DEFAULT 'Pendiente',
    fecha_diagnostico    DATE         DEFAULT NULL,
    creado_en            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE  KEY uq_entrada     (entrada_id),
    CONSTRAINT fk_diag_entrada FOREIGN KEY (entrada_id)
        REFERENCES entradas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Pendientes (5) ────────────────────────────────────────────
INSERT IGNORE INTO diagnosticos (entrada_id, estado) VALUES
((SELECT id FROM entradas WHERE codigo='TK-2026-001'), 'Pendiente'),
((SELECT id FROM entradas WHERE codigo='TK-2026-002'), 'Pendiente'),
((SELECT id FROM entradas WHERE codigo='TK-2026-003'), 'Pendiente'),
((SELECT id FROM entradas WHERE codigo='TK-2026-004'), 'Pendiente'),
((SELECT id FROM entradas WHERE codigo='TK-2026-005'), 'Pendiente');

-- ── En diagnóstico (5) ────────────────────────────────────────
INSERT IGNORE INTO diagnosticos (entrada_id, diagnostico_tecnico, estado, fecha_diagnostico) VALUES
((SELECT id FROM entradas WHERE codigo='TK-2026-006'),
 'Equipo no enciende; se detecta falla en adaptador de corriente interno. Pendiente de revisión de placa madre.',
 'En diagnóstico', '2026-10-15'),
((SELECT id FROM entradas WHERE codigo='TK-2026-007'),
 'Pantalla presenta líneas horizontales intermitentes; posible daño en cable flex o en controlador de pantalla.',
 'En diagnóstico', '2026-10-14'),
((SELECT id FROM entradas WHERE codigo='TK-2026-008'),
 'Disco duro con sectores defectuosos; sistema operativo presenta lentitud crítica al arrancar.',
 'En diagnóstico', '2026-10-14'),
((SELECT id FROM entradas WHERE codigo='TK-2026-011'),
 'Teclado con múltiples teclas sin respuesta; se evidencia daño físico por derrame de líquido.',
 'En diagnóstico', '2026-10-13'),
((SELECT id FROM entradas WHERE codigo='TK-2026-012'),
 'Ventilador bloqueado; temperatura del procesador elevada al 100% bajo carga mínima.',
 'En diagnóstico', '2026-10-13');

-- ── Con reparación (3) ────────────────────────────────────────
INSERT IGNORE INTO diagnosticos (entrada_id, diagnostico_tecnico, procedimiento, estado, fecha_diagnostico) VALUES
((SELECT id FROM entradas WHERE codigo='TK-2026-009'),
 'Falla en memoria RAM; el equipo presenta pantallas azules de forma recurrente.',
 'Diagnóstico confirmado: módulo RAM slot 2 defectuoso. En espera de repuesto aprobado.',
 'Con reparación', '2026-10-14'),
((SELECT id FROM entradas WHERE codigo='TK-2026-013'),
 'Puerto USB-C dañado físicamente; no reconoce dispositivos externos.',
 'Se cotizó reemplazo de placa de puertos laterales. Proceso de adquisición en curso.',
 'Con reparación', '2026-10-13'),
((SELECT id FROM entradas WHERE codigo='TK-2026-017'),
 'Batería completamente fuera de servicio; no retiene carga ni siquiera enchufada.',
 'Se solicita batería original al proveedor. Equipo en espera.',
 'Con reparación', '2026-10-12');

-- ── Finalizados (11) ──────────────────────────────────────────
INSERT IGNORE INTO diagnosticos (entrada_id, diagnostico_tecnico, procedimiento, estado, fecha_diagnostico) VALUES
((SELECT id FROM entradas WHERE codigo='TK-2026-010'),
 'Sistema operativo corrupto; el equipo no cargaba el escritorio.',
 'Reinstalación limpia de Windows 11 Pro, instalación de controladores y actualización del sistema. Equipo funcionando correctamente.',
 'Finalizado', '2026-10-14'),
((SELECT id FROM entradas WHERE codigo='TK-2026-014'),
 'Sobrecalentamiento por acumulación de polvo en disipador y ventilador.',
 'Limpieza profunda interna, reemplazo de pasta térmica del procesador, calibración de velocidad del ventilador. Temperatura normalizada.',
 'Finalizado', '2026-10-13'),
((SELECT id FROM entradas WHERE codigo='TK-2026-015'),
 'Cable flex de pantalla roto; imagen no se visualizaba al abrir el equipo.',
 'Sustitución de cable flex original. Pantalla operando al 100% sin líneas ni parpadeos.',
 'Finalizado', '2026-10-12'),
((SELECT id FROM entradas WHERE codigo='TK-2026-016'),
 'Controlador de red inalámbrica dañado; el equipo no detectaba redes WiFi.',
 'Instalación de tarjeta de red inalámbrica USB externa y actualización de controladores.',
 'Finalizado', '2026-10-12'),
((SELECT id FROM entradas WHERE codigo='TK-2026-018'),
 'SSD con fallos de lectura/escritura; datos inaccesibles.',
 'Clonación de datos recuperables a unidad nueva, instalación de SSD de reemplazo y reinstalación del sistema operativo.',
 'Finalizado', '2026-10-12'),
((SELECT id FROM entradas WHERE codigo='TK-2026-019'),
 'Batería del CMOS agotada; el equipo perdía fecha y hora al apagarse.',
 'Sustitución de batería CMOS CR2032. Configuración de BIOS restaurada.',
 'Finalizado', '2026-10-11'),
((SELECT id FROM entradas WHERE codigo='TK-2026-020'),
 'Puertos USB sin respuesta por controladora dañada.',
 'Actualización de BIOS a versión más reciente y reinstalación de controladores USB. Puertos operativos.',
 'Finalizado', '2026-10-11'),
((SELECT id FROM entradas WHERE codigo='TK-2026-021'),
 'Sistema operativo infectado con malware; rendimiento crítico.',
 'Eliminación de malware, limpieza del registro, reinstalación de herramientas de seguridad.',
 'Finalizado', '2026-10-11'),
((SELECT id FROM entradas WHERE codigo='TK-2026-022'),
 'Conector de carga dañado; el equipo no cargaba la batería.',
 'Reemplazo del conector DC. Carga de batería verificada.',
 'Finalizado', '2026-10-11'),
((SELECT id FROM entradas WHERE codigo='TK-2026-023'),
 'Memoria RAM insuficiente para las aplicaciones institucionales.',
 'Instalación de módulo de 8 GB adicional. Rendimiento mejorado notablemente.',
 'Finalizado', '2026-10-11'),
((SELECT id FROM entradas WHERE codigo='TK-2026-024'),
 'Teclado con teclas pegadas por derrame de café.',
 'Limpieza profunda con alcohol isopropílico. Todas las teclas operativas.',
 'Finalizado', '2026-10-11');
