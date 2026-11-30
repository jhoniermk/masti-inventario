-- ============================================================
-- MASTI – Historial de Movimientos
-- Ampliar tabla movimientos y cargar datos de ejemplo
-- ============================================================

ALTER TABLE movimientos
    ADD COLUMN IF NOT EXISTS codigo          VARCHAR(20)  NULL AFTER id,
    ADD COLUMN IF NOT EXISTS modulo          VARCHAR(60)  NULL AFTER tabla_origen,
    ADD COLUMN IF NOT EXISTS tipo_movimiento VARCHAR(80)  NULL AFTER tipo_accion,
    ADD COLUMN IF NOT EXISTS estado          ENUM('Completado','Pendiente','Cancelado') NOT NULL DEFAULT 'Completado' AFTER tipo_movimiento;

-- ── Datos de ejemplo ──────────────────────────────────────

INSERT INTO movimientos (tabla_origen, registro_id, tipo_accion, descripcion, usuario, ip, fecha) VALUES
-- Prestamos CREAR
('prestamos', 1,  'CREAR',  'Prestamo PR-2026-001 registrado a Laura Mosquera. Computador Torre Dell asignado a dependencia.',                  'admin', '192.168.1.10', '2026-01-15 09:30:00'),
('prestamos', 2,  'CREAR',  'Prestamo PR-2026-002 registrado a Carlos Ramirez. Portátil HP asignado a Secretaria Academica.',                  'admin', '192.168.1.10', '2026-01-22 10:15:00'),
('prestamos', 3,  'CREAR',  'Prestamo PR-2026-003 registrado a Juan Perez. Equipo entregado con accesorios completos.',                        'admin', '192.168.1.11', '2026-02-05 08:45:00'),
('prestamos', 4,  'CREAR',  'Prestamo PR-2026-004 registrado a Maria Gomez. Todo en Uno asignado a Direccion Academica.',                      'admin', '192.168.1.10', '2026-02-18 14:20:00'),
('prestamos', 5,  'CREAR',  'Prestamo PR-2026-005 registrado a Andres Castillo. Portátil Acer asignado temporalmente.',                        'admin', '192.168.1.12', '2026-03-10 11:00:00'),
('prestamos', 6,  'CREAR',  'Prestamo PR-2026-006 registrado a Sofia Morales. Equipo con cable de poder y mouse.',                             'admin', '192.168.1.10', '2026-03-25 09:00:00'),
('prestamos', 7,  'CREAR',  'Prestamo PR-2026-007 registrado a Daniel Herrera. Portátil Lenovo asignado para evento.',                         'admin', '192.168.1.11', '2026-04-03 08:00:00'),
('prestamos', 8,  'CREAR',  'Prestamo PR-2026-008 registrado a Carolina Diaz. Torre HP entregada a Bienestar.',                                'admin', '192.168.1.10', '2026-04-18 13:30:00'),
('prestamos', 12, 'CREAR',  'Prestamo PR-2026-012 registrado a Jorge Lemos. Portátil HP activo en uso.',                                       'admin', '192.168.1.10', '2026-09-01 08:30:00'),
('prestamos', 13, 'CREAR',  'Prestamo PR-2026-013 registrado a Marcela Ibargueen. Torre Lenovo activa.',                                       'admin', '192.168.1.13', '2026-09-15 10:45:00'),
-- Prestamos EDITAR (devoluciones)
('prestamos', 1,  'EDITAR', 'Devolucion completada: equipo PR-2026-001 recibido de Laura Mosquera en buen estado.',                            'admin', '192.168.1.10', '2026-02-28 15:00:00'),
('prestamos', 2,  'EDITAR', 'Devolucion completada: equipo PR-2026-002 recibido de Carlos Ramirez. Accesorios completos.',                     'admin', '192.168.1.10', '2026-03-05 16:30:00'),
('prestamos', 3,  'EDITAR', 'Devolucion completada: equipo PR-2026-003 devuelto por Juan Perez sin novedades.',                                'admin', '192.168.1.11', '2026-04-12 11:15:00'),
('prestamos', 4,  'EDITAR', 'Devolucion completada: equipo PR-2026-004 devuelto por Maria Gomez. Estado bueno.',                               'admin', '192.168.1.10', '2026-04-20 14:00:00'),
('prestamos', 5,  'EDITAR', 'Devolucion completada: equipo PR-2026-005 devuelto por Andres Castillo.',                                         'admin', '192.168.1.12', '2026-05-08 10:30:00'),
('prestamos', 6,  'EDITAR', 'Devolucion completada: equipo PR-2026-006 devuelto por Sofia Morales. Mouse no devuelto.',                        'admin', '192.168.1.10', '2026-05-30 09:45:00'),
('prestamos', 7,  'EDITAR', 'Devolucion completada: equipo PR-2026-007 entregado de vuelta por Daniel Herrera.',                               'admin', '192.168.1.11', '2026-05-15 12:00:00'),
('prestamos', 8,  'EDITAR', 'Devolucion completada: equipo PR-2026-008 devuelto por Carolina Diaz. Teclado con daño leve.',                    'admin', '192.168.1.10', '2026-06-02 10:00:00'),
-- Diagnosticos
('diagnosticos', 1, 'CREAR',  'Diagnostico tecnico iniciado. Equipo presenta fallo en sistema de enfriamiento.',                               'admin', '192.168.1.10', '2026-06-05 08:00:00'),
('diagnosticos', 2, 'CREAR',  'Diagnostico tecnico iniciado. Revision de hardware solicitada por usuario.',                                    'admin', '192.168.1.11', '2026-06-12 09:30:00'),
('diagnosticos', 3, 'CREAR',  'Diagnostico tecnico registrado. Pantalla con pixeles muertos, requiere cambio.',                                'admin', '192.168.1.10', '2026-07-03 10:00:00'),
('diagnosticos', 6, 'EDITAR', 'Diagnostico actualizado a estado En diagnostico. Tecnico asignado para revision.',                             'admin', '192.168.1.12', '2026-08-15 11:00:00'),
('diagnosticos', 7, 'EDITAR', 'Diagnostico finalizado. Disco duro reemplazado, equipo funcional.',                                             'admin', '192.168.1.10', '2026-08-28 14:30:00'),
-- Salidas
('salidas', 1, 'CREAR', 'Salida registrada. Equipo reparado entregado a Secretaria Academica, recibido por Claudia Torres.',                   'admin', '192.168.1.10', '2026-07-15 14:00:00'),
('salidas', 2, 'CREAR', 'Salida registrada. Equipo diagnosticado entregado a Vicerrectoria, recibido por Roberto Mesa.',                       'admin', '192.168.1.10', '2026-07-22 15:30:00'),
('salidas', 3, 'CREAR', 'Salida registrada. Equipo con cambio de RAM entregado a Bienestar Universitario.',                                    'admin', '192.168.1.11', '2026-08-01 09:00:00'),
('salidas', 4, 'EDITAR','Salida actualizada. Se agrego informacion de accesorios entregados.',                                                  'admin', '192.168.1.10', '2026-08-05 11:00:00');

-- ── Poblar columnas nuevas para todos los registros ────────

UPDATE movimientos SET
    modulo = CASE tabla_origen
        WHEN 'computadores' THEN 'Equipos'
        WHEN 'entradas'     THEN 'Entradas'
        WHEN 'prestamos'    THEN 'Prestamos'
        WHEN 'diagnosticos' THEN 'Diagnosticos'
        WHEN 'salidas'      THEN 'Salidas'
        ELSE tabla_origen
    END,
    tipo_movimiento = CASE
        WHEN tipo_accion = 'CREAR'  AND tabla_origen = 'prestamos'    THEN 'Prestamo'
        WHEN tipo_accion = 'EDITAR' AND tabla_origen = 'prestamos'    THEN 'Devolucion'
        WHEN tipo_accion = 'CREAR'  AND tabla_origen = 'diagnosticos' THEN 'Diagnostico iniciado'
        WHEN tipo_accion = 'EDITAR' AND tabla_origen = 'diagnosticos' THEN 'Diagnostico actualizado'
        WHEN tipo_accion = 'CREAR'  AND tabla_origen = 'salidas'      THEN 'Salida registrada'
        WHEN tipo_accion = 'EDITAR' AND tabla_origen = 'salidas'      THEN 'Salida actualizada'
        WHEN tipo_accion = 'CREAR'  AND tabla_origen = 'computadores' THEN 'Registro de equipo'
        WHEN tipo_accion = 'EDITAR' AND tabla_origen = 'computadores' THEN 'Equipo actualizado'
        WHEN tipo_accion = 'CREAR'  AND tabla_origen = 'entradas'     THEN 'Entrada registrada'
        WHEN tipo_accion = 'EDITAR' AND tabla_origen = 'entradas'     THEN 'Entrada actualizada'
        WHEN tipo_accion = 'ELIMINAR' THEN 'Eliminacion'
        WHEN tipo_accion = 'VER'      THEN 'Consulta'
        ELSE tipo_accion
    END,
    estado = 'Completado'
WHERE modulo IS NULL OR tipo_movimiento IS NULL;

-- ── Generar codigos MV-YYYY-NNN ────────────────────────────

UPDATE movimientos
SET codigo = CONCAT('MV-', YEAR(fecha), '-', LPAD(id, 3, '0'))
WHERE codigo IS NULL;
