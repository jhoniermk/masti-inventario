-- =====================================================
-- MASTI – Módulo Entradas por Diagnóstico
-- Migración Fase 3
-- =====================================================

USE masti_inventario;

CREATE TABLE IF NOT EXISTS entradas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo          VARCHAR(20)  NOT NULL,
    tipo            ENUM('Torre','Portátil','Todo en Uno') NOT NULL,
    marca           VARCHAR(100) NOT NULL,
    modelo          VARCHAR(150) NOT NULL,
    serial          VARCHAR(100) NOT NULL,
    placa           VARCHAR(15)  NOT NULL,
    dependencia     VARCHAR(200) NOT NULL,
    quien_entrega   VARCHAR(200) NOT NULL,
    cargo           VARCHAR(150) DEFAULT NULL,
    contacto        VARCHAR(50)  DEFAULT NULL,
    motivo          TEXT         NOT NULL,
    accesorios      TEXT         DEFAULT NULL,
    estado          ENUM('Pendiente','En revisión','Recibido','Entregado') NOT NULL DEFAULT 'Pendiente',
    fecha_ingreso   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Datos de muestra (24 registros) ──────────────

INSERT INTO entradas
    (codigo, tipo, marca, modelo, serial, placa, dependencia, quien_entrega, cargo, contacto, motivo, accesorios, estado, fecha_ingreso)
VALUES
-- Hoy (2026-10-15) – 6 entradas
('TK-2026-019','Torre',    'HP',    'EliteDesk 800 G5',     'SN-OGI-0019','118-15001','Oficina de Gestión Informática','Pedro Mena',    'Administrador de sistemas','3125551234','Equipo no enciende al pulsar el botón de encendido.','Cable de poder','Pendiente',  '2026-10-15 08:30:00'),
('TK-2026-020','Portátil', 'Dell',  'Latitude E5540',       'SN-VIC-0020','118-15002','Vicerrectoría Académica',       'Carmen Palma',  'Secretaria',               '3114442345','Pantalla parpadeante en ciertas aplicaciones.','Cargador','Pendiente','2026-10-15 09:00:00'),
('TK-2026-021','Torre',    'Lenovo','ThinkCentre M720',      'SN-REC-0021','118-15003','Rectoría',                      'Alberto Mora',  'Auxiliar administrativo',  '3156671234','Lentitud extrema y fallos durante el arranque.','Ninguno','Pendiente','2026-10-15 09:45:00'),
('TK-2026-022','Portátil', 'Acer',  'Aspire 5 A515',        'SN-TES-0022','118-15004','Tesorería',                     'Diana Torres',  'Contadora',                '3187778901','Teclado con teclas trabadas y sin respuesta.','Cargador y funda','En revisión','2026-10-15 10:15:00'),
('TK-2026-023','Todo en Uno','HP',  'ProOne 400 G5',        'SN-ALM-0023','118-15005','Almacén',                       'Luis Perea',    'Almacenista',              '3119990012','Monitor sin señal de video al encender.','Ninguno','Pendiente','2026-10-15 10:50:00'),
('TK-2026-024','Portátil', 'Asus', 'VivoBook 14 X412',     'SN-FCN-0024','118-15006','Facultad de Ciencias Naturales','Sandra Vega',   'Docente',                  '3141112223','Batería no carga y dura menos de 30 minutos.','Cargador original','Pendiente','2026-10-15 11:20:00'),

-- 2026-10-14 – 4 entradas (datos del diseño ilustrativo)
('TK-2026-015','Portátil', 'HP',    'ProBook 440 G8',        '5CD1234ABC', '118-13041','Bienestar Universitario',       'Laura Mosquera','Auxiliar administrativa',  '3125550182','No enciende y presenta ruido interno.','Cargador y maletín','Pendiente','2026-10-14 09:15:00'),
('TK-2026-016','Torre',    'Dell',  'OptiPlex 7090',         'ML0A18C23D', '118-13042','Registros y Control',           'Carlos Pérez',  'Técnico de soporte',       '3136663344','Pantalla en negro, no detecta monitor externo.','Cables VGA y HDMI','En revisión','2026-10-14 10:30:00'),
('TK-2026-017','Portátil', 'Lenovo','ThinkPad E14',          '897T6R5E4W', '118-13038','Facultad de Ingeniería',        'Ana Torres',    'Coordinadora académica',   '3148884455','Disco duro con errores. Sistema muy lento.','Mouse USB','Recibido','2026-10-14 11:45:00'),
('TK-2026-018','Todo en Uno','Dell','OptiPlex 7410',         'Q1W2E3R4T5', '118-13056','Administración',                'Miguel Rojas',  'Asistente administrativo', '3159995566','Sobrecalentamiento y apagado repentino.','Ninguno','En revisión','2026-10-14 14:20:00'),

-- 2026-10-13 – 4 entradas (datos del diseño ilustrativo)
('TK-2026-011','Torre',    'HP',    'ProDesk 600 G6',        'ZK3Q8V7B6N', '118-13057','Biblioteca',                    'Paula Medina',  'Bibliotecaria',            '3161116677','No reconoce unidades USB. Puerto dañado.','Cable de poder','Pendiente','2026-10-13 08:00:00'),
('TK-2026-012','Portátil', 'Acer', 'Aspire 5',              'LKJHGF1234', '118-13059','Dirección Académica',           'Luis García',   'Director académico',       '3172227788','Pantalla con líneas horizontales.','Cargador','Recibido','2026-10-13 09:30:00'),
('TK-2026-013','Portátil', 'Asus', 'VivoBook 15',           'PLM9N8B7V3', '118-13061','Talento Humano',                'María López',   'Gestora de talento',       '3183338899','Teclado sin funcionar y WiFi inestable.','Ninguno','En revisión','2026-10-13 10:15:00'),
('TK-2026-014','Todo en Uno','Lenovo','ThinkCentre M70q',   'NKCVB12345', '118-13063','Planeación',                    'Jorge Díaz',    'Planeador institucional',  '3194449900','Arranque lento y fallos aleatorios.','Mouse inalámbrico','Pendiente','2026-10-13 11:30:00'),

-- 2026-10-12 – 4 entradas
('TK-2026-007','Portátil', 'Samsung','Galaxy Book2',        'SN-TH-0007', '118-12031','Talento Humano',                'Rosa Cano',     'Analista RR.HH.',          '3100001122','Pantalla parpadea al ejecutar ciertos programas.','Cargador','Entregado','2026-10-12 08:30:00'),
('TK-2026-008','Torre',    'Dell',  'OptiPlex 5070',        'SN-PLN-0008','118-12033','Planeación',                    'Andrés Ríos',   'Coordinador de planeación','3111112233','No arranca y emite pitidos al encender.','Cables completos','Entregado','2026-10-12 09:45:00'),
('TK-2026-009','Portátil', 'HP',   'EliteBook 840',        'SN-VIA-0009','118-12035','Vicerrectoría Administrativa',  'Claudia Mesa',  'Secretaria de vicerrectoría','3122223344','Disco duro fallando. Errores BSOD.','Cargador y maletín','Entregado','2026-10-12 10:20:00'),
('TK-2026-010','Portátil', 'Lenovo','IdeaPad 3 15IGL05',   'SN-REC-0010','118-12037','Rectoría',                      'Mauricio Reyes','Asesor de rectoría',       '3133334455','Batería no carga. Dura menos de 1 hora.','Cargador original','Entregado','2026-10-12 11:00:00'),

-- 2026-10-11 – 6 entradas
('TK-2026-001','Torre',    'HP',   'ProDesk 400 G7',       'SN-DEP-0001','118-11001','Departamento de Sistemas',      'Camilo López',  'Técnico de sistemas',      '3100110011','Daño en tarjeta de red. Sin acceso a internet.','Cables USB','Entregado','2026-10-11 08:00:00'),
('TK-2026-002','Portátil', 'Dell', 'Inspiron 15 3501',     'SN-BIB-0002','118-11002','Biblioteca',                    'Valentina Cruz','Auxiliar de biblioteca',   '3111220022','Pantalla rota por caída accidental.','Cargador','Entregado','2026-10-11 09:00:00'),
('TK-2026-003','Todo en Uno','Apple','iMac 21.5 2019',     'SN-FCE-0003','118-11003','Facultad de Ciencias Económicas','Jorge Morales','Docente de economía',      '3122330033','Sistema operativo dañado. No inicia correctamente.','Ninguno','Entregado','2026-10-11 10:00:00'),
('TK-2026-004','Portátil', 'Asus', 'ZenBook Pro UX480',    'SN-TES-0004','118-11004','Tesorería',                     'Patricia Soto', 'Tesorera institucional',   '3133440044','Teclado y touchpad sin respuesta alguna.','Cargador y estuche','Entregado','2026-10-11 11:00:00'),
('TK-2026-005','Torre',    'Lenovo','ThinkCentre M90n',    'SN-REC-0005','118-11005','Rectoría',                      'Simón Castro',  'Auxiliar de rectoría',     '3144550055','Fuente de poder dañada. No enciende.','Ninguno','Entregado','2026-10-11 14:00:00'),
('TK-2026-006','Portátil', 'HP',   'Pavilion 15-eh1068',  'SN-FAI-0006','118-11006','Facultad de Ingeniería',        'Diana Mosquera','Profesora de ingeniería',  '3155660066','WiFi no funciona y pantalla muy oscura.','Cargador','Entregado','2026-10-11 15:30:00');
