-- Microservicio VIAJES: base de datos propia "bus_viajes"
-- Cobertura nacional bidireccional (Costa, Sierra y Selva del Perú) por empresa real.
-- Importar con:  C:\xampp\mysql\bin\mysql.exe -u root < viajes.sql

DROP DATABASE IF EXISTS bus_viajes;
CREATE DATABASE bus_viajes CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bus_viajes;

CREATE TABLE empresas (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(60) NOT NULL,
    color         VARCHAR(7)  NOT NULL,
    terminal_lima VARCHAR(80) NOT NULL
);

CREATE TABLE rutas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    origen          VARCHAR(50)  NOT NULL,
    destino         VARCHAR(50)  NOT NULL,
    precio          DECIMAL(8,2) NOT NULL,
    duracion_horas  TINYINT      NOT NULL,
    KEY idx_origen_destino (origen, destino)
);

CREATE TABLE viajes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    ruta_id          INT          NOT NULL,
    empresa_id       INT          NOT NULL,
    servicio         VARCHAR(40)  NOT NULL,
    terminal_origen  VARCHAR(80)  NOT NULL,
    terminal_destino VARCHAR(80)  NOT NULL,
    fecha            DATE         NOT NULL,
    hora             TIME         NOT NULL,
    bus              VARCHAR(12)  NOT NULL,
    precio           DECIMAL(8,2) NOT NULL,
    capacidad        TINYINT      NOT NULL DEFAULT 56,
    asientos_piso1   TINYINT      NOT NULL DEFAULT 12,
    KEY idx_fecha_hora (fecha, hora),
    FOREIGN KEY (ruta_id) REFERENCES rutas (id),
    FOREIGN KEY (empresa_id) REFERENCES empresas (id)
);

-- Un asiento solo se puede reservar una vez por viaje (clave primaria compuesta).
CREATE TABLE asientos_reservados (
    viaje_id    INT         NOT NULL,
    asiento     TINYINT     NOT NULL,
    referencia  VARCHAR(40) NOT NULL,
    creado      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (viaje_id, asiento),
    FOREIGN KEY (viaje_id) REFERENCES viajes (id)
);

INSERT INTO empresas (id, nombre, color, terminal_lima) VALUES
    (1,  'Cruz del Sur',            '#003876', 'Terminal Javier Prado'),
    (2,  'Oltursa',                 '#c8102e', 'Terminal Av. Aramburú'),
    (3,  'Movil Bus',               '#e65c00', 'Terminal Paseo de la República'),
    (4,  'Civa',                    '#157a42', 'Terminal Paseo de la República'),
    (5,  'TEPSA',                   '#0c6b9b', 'Terminal Javier Prado'),
    (6,  'Flores Hermanos',         '#6d28d9', 'Terminal Paseo de la República'),
    (7,  'Linea',                   '#b91c1c', 'Terminal Plaza Norte'),
    (8,  'Excluciva',               '#1e293b', 'Terminal Plaza Norte'),
    (9,  'Transportes Julio César', '#d97706', 'Terminal Plaza Norte (Stand 88)'),
    (10, 'Allinbus',                '#0284c7', 'Terminal Plaza Norte (Stand LB-24)'),
    (11, 'Turismo Cavassa',         '#be123c', 'La Victoria (Jr. Raimondi 129)');

INSERT INTO rutas (id, origen, destino, precio, duracion_horas) VALUES
    -- Lima -> Provincias (1..25)
    (1,  'Lima',        'Arequipa',    110.00, 16),
    (2,  'Lima',        'Cusco',       145.00, 21),
    (3,  'Lima',        'Trujillo',     65.00,  9),
    (4,  'Lima',        'Huancayo',     45.00,  7),
    (5,  'Lima',        'Chiclayo',     75.00, 12),
    (6,  'Lima',        'Piura',        95.00, 15),
    (7,  'Lima',        'Ica',          35.00,  4),
    (8,  'Lima',        'Ayacucho',     70.00, 10),
    (9,  'Lima',        'Cajamarca',    85.00, 14),
    (10, 'Lima',        'Huaraz',       55.00,  8),
    (11, 'Lima',        'Tacna',       130.00, 20),
    (12, 'Lima',        'Pucallpa',     90.00, 17),
    (13, 'Arequipa',    'Cusco',        75.00, 10),
    (14, 'Trujillo',    'Cajamarca',    45.00,  6),
    (15, 'Lima',        'Chimbote',     48.00,  7),
    (16, 'Lima',        'Caraz',        60.00,  9),
    (17, 'Lima',        'Sullana',      98.00, 16),
    (18, 'Huaraz',      'Trujillo',     55.00,  8),
    (19, 'Lima',        'Tumbes',      125.00, 20),
    (20, 'Lima',        'Puno',        135.00, 22),
    (21, 'Lima',        'Juliaca',     130.00, 21),
    (22, 'Lima',        'Tarapoto',    135.00, 24),
    (23, 'Lima',        'Moquegua',    115.00, 18),
    (24, 'Lima',        'Nazca',        55.00,  7),
    (25, 'Lima',        'Chachapoyas', 130.00, 22),
    -- Provincias -> Lima (26..47)
    (26, 'Arequipa',    'Lima',        110.00, 16),
    (27, 'Cusco',       'Lima',        145.00, 21),
    (28, 'Trujillo',    'Lima',         65.00,  9),
    (29, 'Huancayo',    'Lima',         45.00,  7),
    (30, 'Chiclayo',    'Lima',         75.00, 12),
    (31, 'Piura',       'Lima',         95.00, 15),
    (32, 'Ica',         'Lima',         35.00,  4),
    (33, 'Ayacucho',    'Lima',         70.00, 10),
    (34, 'Cajamarca',   'Lima',         85.00, 14),
    (35, 'Huaraz',      'Lima',         55.00,  8),
    (36, 'Tacna',       'Lima',        130.00, 20),
    (37, 'Pucallpa',    'Lima',         90.00, 17),
    (38, 'Chimbote',    'Lima',         48.00,  7),
    (39, 'Caraz',       'Lima',         60.00,  9),
    (40, 'Sullana',     'Lima',         98.00, 16),
    (41, 'Tumbes',      'Lima',        125.00, 20),
    (42, 'Puno',        'Lima',        135.00, 22),
    (43, 'Juliaca',     'Lima',        130.00, 21),
    (44, 'Tarapoto',    'Lima',        135.00, 24),
    (45, 'Moquegua',    'Lima',        115.00, 18),
    (46, 'Nazca',       'Lima',         55.00,  7),
    (47, 'Chachapoyas', 'Lima',        130.00, 22),
    -- Corredores interprovinciales (48..70)
    (48, 'Cusco',       'Arequipa',     75.00, 10),
    (49, 'Arequipa',    'Puno',         45.00,  6),
    (50, 'Puno',        'Arequipa',     45.00,  6),
    (51, 'Cusco',       'Puno',         50.00,  7),
    (52, 'Puno',        'Cusco',        50.00,  7),
    (53, 'Arequipa',    'Tacna',        48.00,  6),
    (54, 'Tacna',       'Arequipa',     48.00,  6),
    (55, 'Arequipa',    'Moquegua',     35.00,  4),
    (56, 'Moquegua',    'Arequipa',     35.00,  4),
    (57, 'Cajamarca',   'Trujillo',     45.00,  6),
    (58, 'Trujillo',    'Chiclayo',     30.00,  4),
    (59, 'Chiclayo',    'Trujillo',     30.00,  4),
    (60, 'Trujillo',    'Chimbote',     25.00,  3),
    (61, 'Chimbote',    'Trujillo',     25.00,  3),
    (62, 'Trujillo',    'Huaraz',       55.00,  8),
    (63, 'Chiclayo',    'Piura',        32.00,  4),
    (64, 'Piura',       'Chiclayo',     32.00,  4),
    (65, 'Chiclayo',    'Tarapoto',     90.00, 14),
    (66, 'Tarapoto',    'Chiclayo',     90.00, 14),
    (67, 'Huaraz',      'Chimbote',     40.00,  5),
    (68, 'Chimbote',    'Huaraz',       40.00,  5),
    (69, 'Trujillo',    'Piura',        55.00,  7),
    (70, 'Piura',       'Trujillo',     55.00,  7);

-- Salidas base demo (IDs 1, 5 y 9 alineados con bus_web.pasajes)
INSERT INTO viajes (id, ruta_id, empresa_id, servicio, terminal_origen, terminal_destino, fecha, hora, bus, precio, capacidad, asientos_piso1) VALUES
    (1,  1, 1,  'Cruzero Suite 160°',  'Terminal Javier Prado',          'Terrapuerto Arequipa',           CURDATE() + INTERVAL 1 DAY, '16:00', 'CDS-101', 125.00, 56, 12),
    (2,  1, 2,  'Bus Cama 160°',       'Terminal Av. Aramburú',          'Terrapuerto Arequipa',           CURDATE() + INTERVAL 1 DAY, '20:30', 'OLT-104', 115.00, 56, 12),
    (3,  1, 6,  'Bus Cama VIP',        'Terminal Paseo de la República', 'Terrapuerto Arequipa',           CURDATE() + INTERVAL 2 DAY, '19:30', 'FLH-109', 105.00, 56, 12),
    (4,  2, 1,  'Cruzero Suite 180°',  'Terminal Javier Prado',          'Terminal Terrestre Cusco',       CURDATE() + INTERVAL 1 DAY, '13:30', 'CDS-201', 165.00, 56, 12),
    (5,  3, 7,  'VIP 160°',            'Terminal Plaza Norte',           'Terrapuerto Trujillo',           CURDATE() + INTERVAL 1 DAY, '22:00', 'LIN-301',  75.00, 56, 12),
    (6,  2, 4,  'Excluciva 180°',      'Terminal Paseo de la República', 'Terminal Terrestre Cusco',       CURDATE() + INTERVAL 1 DAY, '18:30', 'CIV-205', 155.00, 56, 12),
    (7,  2, 3,  'Presidencial 180°',   'Terminal Paseo de la República', 'Terminal Terrestre Cusco',       CURDATE() + INTERVAL 2 DAY, '16:00', 'MOV-210', 150.00, 56, 12),
    (8,  3, 5,  'Presidencial 160°',   'Terminal Javier Prado',          'Terrapuerto Trujillo',           CURDATE() + INTERVAL 1 DAY, '09:30', 'TEP-302',  70.00, 60, 12),
    (9,  3, 7,  'Bus Cama 140°',       'Terminal Plaza Norte',           'Terrapuerto Trujillo',           DATE(NOW() + INTERVAL 1 HOUR), DATE_FORMAT(NOW() + INTERVAL 1 HOUR, '%H:%i:00'), 'LIN-399', 65.00, 56, 12),
    (10, 3, 8,  'Supercama 180°',      'Terminal Plaza Norte',           'Terrapuerto Trujillo',           CURDATE() + INTERVAL 2 DAY, '22:30', 'EXC-305',  85.00, 56, 12),
    (11, 4, 3,  'Ejecutivo VIP 140°',  'Terminal Paseo de la República', 'Terminal Los Andes Huancayo',    CURDATE() + INTERVAL 1 DAY, '07:00', 'MOV-401',  48.00, 60, 12),
    (12, 4, 1,  'Cruzero Plus 140°',   'Terminal Javier Prado',          'Terminal Los Andes Huancayo',    CURDATE() + INTERVAL 1 DAY, '14:00', 'CDS-402',  52.00, 60, 12),
    (13, 4, 4,  'Económico 130°',      'Terminal Paseo de la República', 'Terminal Los Andes Huancayo',    CURDATE() + INTERVAL 2 DAY, '21:15', 'CIV-408',  42.00, 44,  0),
    (14, 5, 7,  'VIP Relax 160°',      'Terminal Plaza Norte',           'Terminal Epsel Chiclayo',        CURDATE() + INTERVAL 1 DAY, '21:00', 'LIN-501',  80.00, 56, 12),
    (15, 5, 2,  'Bus Cama 160°',       'Terminal Av. Aramburú',          'Terminal Ormeño Chiclayo',       CURDATE() + INTERVAL 2 DAY, '21:30', 'OLT-504',  85.00, 56, 12),
    (16, 5, 4,  'Superciva 160°',      'Terminal Paseo de la República', 'Terminal Chiclayo',              CURDATE() + INTERVAL 2 DAY, '08:15', 'CIV-509',  72.00, 56, 12),
    (17, 6, 2,  'Bus Cama 180°',       'Terminal Av. Aramburú',          'Terminal Terrestre Piura',       CURDATE() + INTERVAL 1 DAY, '18:30', 'OLT-601', 115.00, 56, 12),
    (18, 6, 8,  'Presidencial 180°',   'Terminal Plaza Norte',           'Terminal Terrestre Piura',       CURDATE() + INTERVAL 1 DAY, '20:00', 'EXC-602', 120.00, 56, 12),
    (19, 6, 5,  'Semicama 140°',       'Terminal Javier Prado',          'Terminal Piura',                 CURDATE() + INTERVAL 2 DAY, '17:00', 'TEP-605',  92.00, 60, 12),
    (20, 7, 1,  'Cruzero Plus 140°',   'Terminal Javier Prado',          'Terminal Cruz del Sur Ica',      CURDATE() + INTERVAL 1 DAY, '06:30', 'CDS-701',  38.00, 60, 12),
    (21, 7, 6,  'Económico 130°',      'Terminal Paseo de la República', 'Terminal Flores Ica',            CURDATE() + INTERVAL 1 DAY, '11:00', 'FLH-702',  32.00, 44,  0),
    (22, 7, 5,  'Ejecutivo 140°',      'Terminal Javier Prado',          'Terminal Ica',                   CURDATE() + INTERVAL 2 DAY, '15:30', 'TEP-703',  35.00, 60, 12),
    (23, 8, 4,  'Superciva 160°',      'Terminal Paseo de la República', 'Terrapuerto Libertadores',       CURDATE() + INTERVAL 1 DAY, '21:00', 'CIV-801',  75.00, 56, 12),
    (24, 8, 3,  'Ejecutivo VIP 140°',  'Terminal Paseo de la República', 'Terrapuerto Libertadores',       CURDATE() + INTERVAL 2 DAY, '22:00', 'MOV-802',  68.00, 60, 12),
    (25, 9, 7,  'VIP 160°',            'Terminal Plaza Norte',           'Terminal Terrestre Cajamarca',   CURDATE() + INTERVAL 1 DAY, '19:30', 'LIN-901',  90.00, 56, 12),
    (26, 9, 8,  'Supercama 180°',      'Terminal Plaza Norte',           'Terminal Terrestre Cajamarca',   CURDATE() + INTERVAL 2 DAY, '20:30', 'EXC-902', 105.00, 56, 12),
    (27, 10, 3, 'Ejecutivo VIP 140°',  'Terminal Paseo de la República', 'Terminal Huaraz',                CURDATE() + INTERVAL 1 DAY, '08:30', 'MOV-1001', 55.00, 60, 12),
    (28, 10, 1, 'Cruzero Suite 160°',  'Terminal Javier Prado',          'Terminal Huaraz',                CURDATE() + INTERVAL 2 DAY, '22:15', 'CDS-1002', 65.00, 56, 12),
    (29, 11, 6, 'Bus Cama 160°',       'Terminal Paseo de la República', 'Terminal Manuel A. Odría',       CURDATE() + INTERVAL 1 DAY, '15:00', 'FLH-1101',125.00, 56, 12),
    (30, 12, 4, 'Superciva 160°',      'Terminal Paseo de la República', 'Terminal Pucallpa',              CURDATE() + INTERVAL 1 DAY, '17:30', 'CIV-1201', 95.00, 56, 12),
    (31, 13, 1, 'Cruzero Suite 160°',  'Terrapuerto Arequipa',           'Terminal Terrestre Cusco',       CURDATE() + INTERVAL 2 DAY, '20:30', 'CDS-1301', 82.00, 56, 12),
    (32, 14, 7, 'Semicama 140°',       'Terrapuerto Trujillo',           'Terminal Terrestre Cajamarca',   CURDATE() + INTERVAL 2 DAY, '07:30', 'LIN-1401', 45.00, 60, 12),
    (33, 10, 9, 'VIP Emperador 160°',  'Terminal Plaza Norte (Stand 88)','Malecón Río Quillcay Huaraz',    CURDATE() + INTERVAL 1 DAY, '21:30', 'TJC-101',  62.00, 56, 12),
    (34, 10, 9, 'Emperador 145°',      'La Victoria (Av. José Gálvez)',  'Malecón Río Quillcay Huaraz',    CURDATE() + INTERVAL 1 DAY, '09:00', 'TJC-102',  52.00, 60, 12),
    (35, 16, 9, 'VIP Emperador 160°',  'Terminal Plaza Norte (Stand 88)','Terminal Caraz (Av. D. Villar)', CURDATE() + INTERVAL 1 DAY, '21:00', 'TJC-105',  68.00, 56, 12),
    (36, 15, 9, 'Especial Panorámico', 'La Victoria (Av. José Gálvez)',  'Terminal El Chimbador',          CURDATE() + INTERVAL 2 DAY, '13:00', 'TJC-108',  46.00, 44,  0),
    (37, 18, 9, 'Emperador 145°',      'Malecón Río Quillcay Huaraz',    'Terrapuerto Trujillo (Stand 38)',CURDATE() + INTERVAL 2 DAY, '21:45', 'TJC-112',  55.00, 60, 12),
    (38, 10, 10,'Sofá Cama 165° (G7)', 'Terminal Plaza Norte (LB-24)',   'Terminal Huaraz',                CURDATE() + INTERVAL 1 DAY, '22:00', 'ALL-201',  65.00, 56, 12),
    (39, 3,  10,'Bus Cama 160°',       'Terminal Plaza Norte (LB-24)',   'Av. Ejército 233 Trujillo',      CURDATE() + INTERVAL 1 DAY, '21:45', 'ALL-204',  76.00, 56, 12),
    (40, 5,  10,'Sofá Cama 165° (G7)', 'Terminal Plaza Norte (LB-24)',   'Av. Haya de la Torre Chiclayo',  CURDATE() + INTERVAL 1 DAY, '20:45', 'ALL-207',  88.00, 56, 12),
    (41, 6,  10,'Bus Cama 160°',       'Terminal Plaza Norte (LB-24)',   'Av. Loreto 1319 Piura',          CURDATE() + INTERVAL 2 DAY, '19:15', 'ALL-210', 108.00, 56, 12),
    (42, 17, 10,'Semi Cama 145°',      'Terminal Plaza Norte (LB-24)',   'Terminal Sullana',               CURDATE() + INTERVAL 2 DAY, '18:30', 'ALL-214',  98.00, 60, 12),
    (43, 10, 11,'Bus Cama G8 160°',    'La Victoria (Jr. Raimondi 129)', 'Jr. Lúcar y Torre 466 Huaraz',   CURDATE() + INTERVAL 1 DAY, '22:30', 'CAV-301',  60.00, 56, 12),
    (44, 16, 11,'Ejecutivo G7 145°',   'Terminal Plaza Norte',           'Terminal Caraz',                 CURDATE() + INTERVAL 2 DAY, '21:15', 'CAV-304',  64.00, 60, 12),
    (45, 5,  11,'Bus Cama G8 160°',    'Terminal Plaza Norte',           'Av. Los Incas 165 Chiclayo',     CURDATE() + INTERVAL 1 DAY, '21:15', 'CAV-307',  82.00, 56, 12),
    (46, 6,  11,'Ejecutivo G7 145°',   'La Victoria (Jr. Raimondi 129)', 'Av. Loreto 1319 Piura',          CURDATE() + INTERVAL 1 DAY, '19:00', 'CAV-310', 102.00, 60, 12);

-- Generación de salidas para TODO diciembre 2026 (ida, vuelta y rutas regionales reales por empresa)
INSERT INTO viajes (ruta_id, empresa_id, servicio, terminal_origen, terminal_destino, fecha, hora, bus, precio, capacidad, asientos_piso1)
WITH RECURSIVE fechas AS (
    SELECT DATE('2026-12-01') AS d
    UNION ALL
    SELECT d + INTERVAL 1 DAY FROM fechas WHERE d < DATE('2026-12-31')
),
plantilla AS (
    -- 1. CRUZ DEL SUR (Sur, Centro, Norte, Callejón de Huaylas y Corredor Sur)
    SELECT 1  AS ruta_id, 1 AS empresa_id, 'Cruzero Suite 160°' AS servicio, 'Terminal Javier Prado' AS t_orig, 'Terrapuerto Arequipa' AS t_dest, TIME('16:00:00') AS hora, 'CS01' AS pref, 125.00 AS precio, 20 AS cap, 1 AS freq UNION ALL
    SELECT 26, 1, 'Cruzero Suite 160°', 'Terrapuerto Arequipa',          'Terminal Javier Prado',           TIME('16:30:00'), 'CS26', 125.00, 20, 1 UNION ALL
    SELECT 2,  1, 'Cruzero Suite 180°', 'Terminal Javier Prado',         'Terminal Terrestre Cusco',        TIME('13:30:00'), 'CS02', 165.00, 20, 1 UNION ALL
    SELECT 27, 1, 'Cruzero Suite 180°', 'Terminal Terrestre Cusco',      'Terminal Javier Prado',           TIME('14:00:00'), 'CS27', 165.00, 20, 1 UNION ALL
    SELECT 3,  1, 'Cruzero Plus 140°',  'Terminal Javier Prado',         'Terminal Cruz del Sur Trujillo',  TIME('22:00:00'), 'CS03',  78.00, 24, 2 UNION ALL
    SELECT 28, 1, 'Cruzero Plus 140°',  'Terminal Cruz del Sur Trujillo','Terminal Javier Prado',           TIME('22:15:00'), 'CS28',  78.00, 24, 2 UNION ALL
    SELECT 5,  1, 'Cruzero Suite 160°', 'Terminal Javier Prado',         'Terminal Cruz del Sur Chiclayo',  TIME('20:30:00'), 'CS05',  90.00, 20, 2 UNION ALL
    SELECT 30, 1, 'Cruzero Suite 160°', 'Terminal Cruz del Sur Chiclayo','Terminal Javier Prado',           TIME('20:45:00'), 'CS30',  90.00, 20, 2 UNION ALL
    SELECT 6,  1, 'Cruzero Suite 180°', 'Terminal Javier Prado',         'Terminal Terrestre Piura',        TIME('18:00:00'), 'CS06', 118.00, 20, 2 UNION ALL
    SELECT 31, 1, 'Cruzero Suite 180°', 'Terminal Terrestre Piura',      'Terminal Javier Prado',           TIME('18:30:00'), 'CS31', 118.00, 20, 2 UNION ALL
    SELECT 7,  1, 'Cruzero Plus 140°',  'Terminal Javier Prado',         'Terminal Cruz del Sur Ica',       TIME('06:30:00'), 'CS07',  38.00, 28, 1 UNION ALL
    SELECT 32, 1, 'Cruzero Plus 140°',  'Terminal Cruz del Sur Ica',     'Terminal Javier Prado',           TIME('16:30:00'), 'CS32',  38.00, 28, 1 UNION ALL
    SELECT 24, 1, 'Cruzero Plus 140°',  'Terminal Javier Prado',         'Terminal Cruz del Sur Nazca',     TIME('14:00:00'), 'CS24',  62.00, 24, 2 UNION ALL
    SELECT 46, 1, 'Cruzero Plus 140°',  'Terminal Cruz del Sur Nazca',   'Terminal Javier Prado',           TIME('22:30:00'), 'CS46',  62.00, 24, 2 UNION ALL
    SELECT 4,  1, 'Cruzero Plus 140°',  'Terminal Javier Prado',         'Terminal Los Andes Huancayo',     TIME('14:00:00'), 'CS04',  52.00, 24, 1 UNION ALL
    SELECT 29, 1, 'Cruzero Plus 140°',  'Terminal Los Andes Huancayo',   'Terminal Javier Prado',           TIME('22:00:00'), 'CS29',  52.00, 24, 1 UNION ALL
    SELECT 10, 1, 'Cruzero Suite 160°', 'Terminal Javier Prado',         'Terminal Huaraz',                 TIME('22:15:00'), 'CS10',  65.00, 20, 2 UNION ALL
    SELECT 35, 1, 'Cruzero Suite 160°', 'Terminal Huaraz',               'Terminal Javier Prado',           TIME('21:30:00'), 'CS35',  65.00, 20, 2 UNION ALL
    SELECT 11, 1, 'Cruzero Suite 160°', 'Terminal Javier Prado',         'Terminal Manuel A. Odría',        TIME('14:30:00'), 'CS11', 142.00, 20, 2 UNION ALL
    SELECT 36, 1, 'Cruzero Suite 160°', 'Terminal Manuel A. Odría',      'Terminal Javier Prado',           TIME('15:00:00'), 'CS36', 142.00, 20, 2 UNION ALL
    SELECT 20, 1, 'Cruzero Suite 160°', 'Terminal Javier Prado',         'Terminal Terrestre Puno',         TIME('15:00:00'), 'CS20', 148.00, 20, 2 UNION ALL
    SELECT 42, 1, 'Cruzero Suite 160°', 'Terminal Terrestre Puno',       'Terminal Javier Prado',           TIME('15:30:00'), 'CS42', 148.00, 20, 2 UNION ALL
    SELECT 13, 1, 'Cruzero Suite 160°', 'Terrapuerto Arequipa',          'Terminal Terrestre Cusco',        TIME('20:30:00'), 'CS13',  82.00, 20, 2 UNION ALL
    SELECT 48, 1, 'Cruzero Suite 160°', 'Terminal Terrestre Cusco',      'Terrapuerto Arequipa',            TIME('20:30:00'), 'CS48',  82.00, 20, 2 UNION ALL
    SELECT 49, 1, 'Cruzero Plus 140°',  'Terrapuerto Arequipa',          'Terminal Terrestre Puno',         TIME('08:30:00'), 'CS49',  50.00, 24, 2 UNION ALL
    SELECT 50, 1, 'Cruzero Plus 140°',  'Terminal Terrestre Puno',       'Terrapuerto Arequipa',            TIME('14:30:00'), 'CS50',  50.00, 24, 2 UNION ALL
    SELECT 51, 1, 'Cruzero Plus 140°',  'Terminal Terrestre Cusco',      'Terminal Terrestre Puno',         TIME('08:00:00'), 'CS51',  55.00, 24, 2 UNION ALL
    SELECT 52, 1, 'Cruzero Plus 140°',  'Terminal Terrestre Puno',       'Terminal Terrestre Cusco',        TIME('08:30:00'), 'CS52',  55.00, 24, 2 UNION ALL

    -- 2. OLTURSA (Costa Norte, Sur y Centro)
    SELECT 1,  2, 'Bus Cama 160°', 'Terminal Av. Aramburú',        'Terrapuerto Arequipa',       TIME('20:30:00'), 'OL01', 115.00, 24, 1 UNION ALL
    SELECT 26, 2, 'Bus Cama 160°', 'Terrapuerto Arequipa',         'Terminal Av. Aramburú',      TIME('20:00:00'), 'OL26', 115.00, 24, 1 UNION ALL
    SELECT 2,  2, 'Bus Cama 180°', 'Terminal Av. Aramburú',        'Terminal Terrestre Cusco',   TIME('15:00:00'), 'OL02', 158.00, 20, 2 UNION ALL
    SELECT 27, 2, 'Bus Cama 180°', 'Terminal Terrestre Cusco',     'Terminal Av. Aramburú',      TIME('16:00:00'), 'OL27', 158.00, 20, 2 UNION ALL
    SELECT 3,  2, 'Bus Cama 160°', 'Terminal Av. Aramburú',        'Terrapuerto Trujillo',       TIME('22:00:00'), 'OL03',  76.00, 24, 2 UNION ALL
    SELECT 28, 2, 'Bus Cama 160°', 'Terrapuerto Trujillo',         'Terminal Av. Aramburú',      TIME('22:15:00'), 'OL28',  76.00, 24, 2 UNION ALL
    SELECT 5,  2, 'Bus Cama 160°', 'Terminal Av. Aramburú',        'Terminal Ormeño Chiclayo',   TIME('21:30:00'), 'OL05',  85.00, 24, 2 UNION ALL
    SELECT 30, 2, 'Bus Cama 160°', 'Terminal Ormeño Chiclayo',     'Terminal Av. Aramburú',      TIME('21:00:00'), 'OL30',  85.00, 24, 2 UNION ALL
    SELECT 6,  2, 'Bus Cama 180°', 'Terminal Av. Aramburú',        'Terminal Terrestre Piura',   TIME('18:30:00'), 'OL06', 115.00, 20, 1 UNION ALL
    SELECT 31, 2, 'Bus Cama 180°', 'Terminal Terrestre Piura',     'Terminal Av. Aramburú',      TIME('19:00:00'), 'OL31', 115.00, 20, 1 UNION ALL
    SELECT 19, 2, 'Bus Cama 160°', 'Terminal Av. Aramburú',        'Terminal Terrestre Tumbes',  TIME('16:00:00'), 'OL19', 132.00, 24, 2 UNION ALL
    SELECT 41, 2, 'Bus Cama 160°', 'Terminal Terrestre Tumbes',    'Terminal Av. Aramburú',      TIME('16:30:00'), 'OL41', 132.00, 24, 2 UNION ALL
    SELECT 7,  2, 'Semicama 140°', 'Terminal Av. Aramburú',        'Terminal Oltursa Ica',       TIME('08:00:00'), 'OL07',  36.00, 28, 2 UNION ALL
    SELECT 32, 2, 'Semicama 140°', 'Terminal Oltursa Ica',         'Terminal Av. Aramburú',      TIME('17:30:00'), 'OL32',  36.00, 28, 2 UNION ALL
    SELECT 11, 2, 'Bus Cama 160°', 'Terminal Av. Aramburú',        'Terminal Manuel A. Odría',   TIME('15:30:00'), 'OL11', 135.00, 24, 2 UNION ALL
    SELECT 36, 2, 'Bus Cama 160°', 'Terminal Manuel A. Odría',     'Terminal Av. Aramburú',      TIME('15:30:00'), 'OL36', 135.00, 24, 2 UNION ALL
    SELECT 69, 2, 'Semicama 140°', 'Terrapuerto Trujillo',         'Terminal Terrestre Piura',   TIME('22:30:00'), 'OL69',  58.00, 28, 2 UNION ALL
    SELECT 70, 2, 'Semicama 140°', 'Terminal Terrestre Piura',     'Terrapuerto Trujillo',       TIME('22:30:00'), 'OL70',  58.00, 28, 2 UNION ALL

    -- 3. MOVIL BUS (Sierra Central, Callejón de Huaylas, Selva Nororiental y Sur)
    SELECT 4,  3, 'Ejecutivo VIP 140°', 'Terminal Paseo de la República', 'Terminal Los Andes Huancayo', TIME('07:00:00'), 'MV04', 48.00, 28, 1 UNION ALL
    SELECT 29, 3, 'Ejecutivo VIP 140°', 'Terminal Los Andes Huancayo',    'Terminal Paseo de la República', TIME('14:30:00'), 'MV29', 48.00, 28, 1 UNION ALL
    SELECT 8,  3, 'Ejecutivo VIP 140°', 'Terminal Paseo de la República', 'Terrapuerto Libertadores',    TIME('22:00:00'), 'MV08',  68.00, 24, 2 UNION ALL
    SELECT 33, 3, 'Ejecutivo VIP 140°', 'Terrapuerto Libertadores',       'Terminal Paseo de la República', TIME('22:00:00'), 'MV33', 68.00, 24, 2 UNION ALL
    SELECT 10, 3, 'Ejecutivo VIP 140°', 'Terminal Paseo de la República', 'Terminal Huaraz',             TIME('08:30:00'), 'MV10',  55.00, 28, 1 UNION ALL
    SELECT 35, 3, 'Ejecutivo VIP 140°', 'Terminal Huaraz',                'Terminal Paseo de la República', TIME('12:30:00'), 'MV35', 55.00, 28, 1 UNION ALL
    SELECT 16, 3, 'Ejecutivo VIP 140°', 'Terminal Paseo de la República', 'Terminal Caraz',              TIME('21:30:00'), 'MV16',  62.00, 24, 2 UNION ALL
    SELECT 39, 3, 'Ejecutivo VIP 140°', 'Terminal Caraz',                 'Terminal Paseo de la República', TIME('20:30:00'), 'MV39', 62.00, 24, 2 UNION ALL
    SELECT 2,  3, 'Presidencial 180°',  'Terminal Paseo de la República', 'Terminal Terrestre Cusco',    TIME('16:00:00'), 'MV02', 150.00, 24, 2 UNION ALL
    SELECT 27, 3, 'Presidencial 180°',  'Terminal Terrestre Cusco',       'Terminal Paseo de la República', TIME('16:30:00'), 'MV27', 150.00, 24, 2 UNION ALL
    SELECT 22, 3, 'Presidencial 180°',  'Terminal Paseo de la República', 'Terminal Movil Bus Tarapoto', TIME('14:00:00'), 'MV22', 135.00, 24, 2 UNION ALL
    SELECT 44, 3, 'Presidencial 180°',  'Terminal Movil Bus Tarapoto',    'Terminal Paseo de la República', TIME('14:30:00'), 'MV44', 135.00, 24, 2 UNION ALL
    SELECT 25, 3, 'Ejecutivo VIP 160°', 'Terminal Paseo de la República', 'Terminal Chachapoyas',        TIME('15:30:00'), 'MV25', 130.00, 24, 2 UNION ALL
    SELECT 47, 3, 'Ejecutivo VIP 160°', 'Terminal Chachapoyas',           'Terminal Paseo de la República', TIME('16:00:00'), 'MV47', 130.00, 24, 2 UNION ALL
    SELECT 65, 3, 'Ejecutivo VIP 140°', 'Terminal Chiclayo',              'Terminal Movil Bus Tarapoto', TIME('19:00:00'), 'MV65',  90.00, 24, 2 UNION ALL
    SELECT 66, 3, 'Ejecutivo VIP 140°', 'Terminal Movil Bus Tarapoto',    'Terminal Chiclayo',           TIME('19:30:00'), 'MV66',  90.00, 24, 2 UNION ALL

    -- 4. CIVA (Cobertura nacional Costa, Sierra y Selva)
    SELECT 2,  4, 'Excluciva 180°',  'Terminal Paseo de la República', 'Terminal Terrestre Cusco',     TIME('18:30:00'), 'CV02', 155.00, 20, 1 UNION ALL
    SELECT 27, 4, 'Excluciva 180°',  'Terminal Terrestre Cusco',       'Terminal Paseo de la República', TIME('18:00:00'), 'CV27', 155.00, 20, 1 UNION ALL
    SELECT 1,  4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terrapuerto Arequipa',         TIME('18:00:00'), 'CV01', 108.00, 24, 2 UNION ALL
    SELECT 26, 4, 'Superciva 160°',  'Terrapuerto Arequipa',           'Terminal Paseo de la República', TIME('18:30:00'), 'CV26', 108.00, 24, 2 UNION ALL
    SELECT 4,  4, 'Económico 130°',  'Terminal Paseo de la República', 'Terminal Los Andes Huancayo',  TIME('21:15:00'), 'CV04',  42.00, 28, 2 UNION ALL
    SELECT 29, 4, 'Económico 130°',  'Terminal Los Andes Huancayo',    'Terminal Paseo de la República', TIME('21:45:00'), 'CV29', 42.00, 28, 2 UNION ALL
    SELECT 8,  4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terrapuerto Libertadores',     TIME('21:00:00'), 'CV08',  75.00, 24, 1 UNION ALL
    SELECT 33, 4, 'Superciva 160°',  'Terrapuerto Libertadores',       'Terminal Paseo de la República', TIME('21:00:00'), 'CV33', 75.00, 24, 1 UNION ALL
    SELECT 12, 4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Pucallpa',            TIME('17:30:00'), 'CV12',  95.00, 24, 1 UNION ALL
    SELECT 37, 4, 'Superciva 160°',  'Terminal Pucallpa',              'Terminal Paseo de la República', TIME('18:00:00'), 'CV37', 95.00, 24, 1 UNION ALL
    SELECT 20, 4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Terrestre Puno',      TIME('14:30:00'), 'CV20', 132.00, 24, 2 UNION ALL
    SELECT 42, 4, 'Superciva 160°',  'Terminal Terrestre Puno',        'Terminal Paseo de la República', TIME('15:00:00'), 'CV42', 132.00, 24, 2 UNION ALL
    SELECT 21, 4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Terrestre Juliaca',   TIME('14:30:00'), 'CV21', 128.00, 24, 2 UNION ALL
    SELECT 43, 4, 'Superciva 160°',  'Terminal Terrestre Juliaca',     'Terminal Paseo de la República', TIME('16:00:00'), 'CV43', 128.00, 24, 2 UNION ALL
    SELECT 22, 4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Civa Tarapoto',       TIME('15:00:00'), 'CV22', 130.00, 24, 2 UNION ALL
    SELECT 44, 4, 'Superciva 160°',  'Terminal Civa Tarapoto',         'Terminal Paseo de la República', TIME('15:00:00'), 'CV44', 130.00, 24, 2 UNION ALL
    SELECT 5,  4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Chiclayo',            TIME('08:15:00'), 'CV05',  72.00, 28, 2 UNION ALL
    SELECT 30, 4, 'Superciva 160°',  'Terminal Chiclayo',              'Terminal Paseo de la República', TIME('20:30:00'), 'CV30', 72.00, 28, 2 UNION ALL
    SELECT 19, 4, 'Superciva 160°',  'Terminal Paseo de la República', 'Terminal Terrestre Tumbes',    TIME('15:30:00'), 'CV19', 122.00, 24, 2 UNION ALL
    SELECT 41, 4, 'Superciva 160°',  'Terminal Terrestre Tumbes',      'Terminal Paseo de la República', TIME('15:45:00'), 'CV41', 122.00, 24, 2 UNION ALL
    SELECT 13, 4, 'Superciva 160°',  'Terrapuerto Arequipa',           'Terminal Terrestre Cusco',     TIME('20:00:00'), 'CV13',  75.00, 24, 2 UNION ALL
    SELECT 48, 4, 'Superciva 160°',  'Terminal Terrestre Cusco',       'Terrapuerto Arequipa',         TIME('20:00:00'), 'CV48',  75.00, 24, 2 UNION ALL
    SELECT 51, 4, 'Superciva 160°',  'Terminal Terrestre Cusco',       'Terminal Terrestre Puno',      TIME('22:00:00'), 'CV51',  48.00, 24, 2 UNION ALL
    SELECT 52, 4, 'Superciva 160°',  'Terminal Terrestre Puno',        'Terminal Terrestre Cusco',     TIME('22:00:00'), 'CV52',  48.00, 24, 2 UNION ALL

    -- 5. TEPSA (Costa Norte y Costa Sur)
    SELECT 3,  5, 'Presidencial 160°', 'Terminal Javier Prado', 'Terrapuerto Trujillo',     TIME('09:30:00'), 'TP03',  70.00, 24, 1 UNION ALL
    SELECT 28, 5, 'Presidencial 160°', 'Terrapuerto Trujillo',  'Terminal Javier Prado',    TIME('13:30:00'), 'TP28',  70.00, 24, 1 UNION ALL
    SELECT 5,  5, 'Presidencial 160°', 'Terminal Javier Prado', 'Terminal Tepsa Chiclayo',  TIME('21:00:00'), 'TP05',  78.00, 24, 2 UNION ALL
    SELECT 30, 5, 'Presidencial 160°', 'Terminal Tepsa Chiclayo','Terminal Javier Prado',   TIME('21:15:00'), 'TP30',  78.00, 24, 2 UNION ALL
    SELECT 6,  5, 'Semicama 140°',     'Terminal Javier Prado', 'Terminal Piura',           TIME('17:00:00'), 'TP06',  92.00, 28, 2 UNION ALL
    SELECT 31, 5, 'Semicama 140°',     'Terminal Piura',        'Terminal Javier Prado',    TIME('17:30:00'), 'TP31',  92.00, 28, 2 UNION ALL
    SELECT 19, 5, 'Presidencial 160°', 'Terminal Javier Prado', 'Terminal Terrestre Tumbes',TIME('14:30:00'), 'TP19', 125.00, 24, 2 UNION ALL
    SELECT 41, 5, 'Presidencial 160°', 'Terminal Terrestre Tumbes','Terminal Javier Prado', TIME('14:30:00'), 'TP41', 125.00, 24, 2 UNION ALL
    SELECT 7,  5, 'Ejecutivo 140°',    'Terminal Javier Prado', 'Terminal Ica',             TIME('15:30:00'), 'TP07',  35.00, 28, 2 UNION ALL
    SELECT 32, 5, 'Ejecutivo 140°',    'Terminal Ica',          'Terminal Javier Prado',    TIME('08:30:00'), 'TP32',  35.00, 28, 2 UNION ALL
    SELECT 1,  5, 'Presidencial 160°', 'Terminal Javier Prado', 'Terrapuerto Arequipa',     TIME('19:00:00'), 'TP01', 112.00, 24, 2 UNION ALL
    SELECT 26, 5, 'Presidencial 160°', 'Terrapuerto Arequipa',  'Terminal Javier Prado',    TIME('19:30:00'), 'TP26', 112.00, 24, 2 UNION ALL
    SELECT 11, 5, 'Presidencial 160°', 'Terminal Javier Prado', 'Terminal Manuel A. Odría', TIME('16:00:00'), 'TP11', 130.00, 24, 2 UNION ALL
    SELECT 36, 5, 'Presidencial 160°', 'Terminal Manuel A. Odría','Terminal Javier Prado',  TIME('16:00:00'), 'TP36', 130.00, 24, 2 UNION ALL
    SELECT 58, 5, 'Ejecutivo 140°',    'Terrapuerto Trujillo',  'Terminal Tepsa Chiclayo',  TIME('08:00:00'), 'TP58',  30.00, 28, 2 UNION ALL
    SELECT 59, 5, 'Ejecutivo 140°',    'Terminal Tepsa Chiclayo','Terrapuerto Trujillo',    TIME('14:00:00'), 'TP59',  30.00, 28, 2 UNION ALL

    -- 6. FLORES HERMANOS (Especialista del Sur: Ica, Nazca, Arequipa, Moquegua, Tacna, Puno, Juliaca)
    SELECT 7,  6, 'Económico 130°', 'Terminal Paseo de la República', 'Terminal Flores Ica',      TIME('11:00:00'), 'FH07',  32.00, 28, 1 UNION ALL
    SELECT 32, 6, 'Económico 130°', 'Terminal Flores Ica',            'Terminal Paseo de la República', TIME('19:00:00'), 'FH32', 32.00, 28, 1 UNION ALL
    SELECT 24, 6, 'Económico 130°', 'Terminal Paseo de la República', 'Terminal Flores Nazca',    TIME('21:00:00'), 'FH24',  50.00, 28, 2 UNION ALL
    SELECT 46, 6, 'Económico 130°', 'Terminal Flores Nazca',          'Terminal Paseo de la República', TIME('21:30:00'), 'FH46', 50.00, 28, 2 UNION ALL
    SELECT 1,  6, 'Bus Cama VIP',   'Terminal Paseo de la República', 'Terrapuerto Arequipa',     TIME('19:30:00'), 'FH01', 105.00, 24, 1 UNION ALL
    SELECT 26, 6, 'Bus Cama VIP',   'Terrapuerto Arequipa',           'Terminal Paseo de la República', TIME('19:30:00'), 'FH26', 105.00, 24, 1 UNION ALL
    SELECT 23, 6, 'Bus Cama VIP',   'Terminal Paseo de la República', 'Terminal Flores Moquegua', TIME('16:30:00'), 'FH23', 115.00, 24, 2 UNION ALL
    SELECT 45, 6, 'Bus Cama VIP',   'Terminal Flores Moquegua',       'Terminal Paseo de la República', TIME('17:00:00'), 'FH45', 115.00, 24, 2 UNION ALL
    SELECT 11, 6, 'Bus Cama 160°',  'Terminal Paseo de la República', 'Terminal Manuel A. Odría', TIME('15:00:00'), 'FH11', 125.00, 24, 1 UNION ALL
    SELECT 36, 6, 'Bus Cama 160°',  'Terminal Manuel A. Odría',       'Terminal Paseo de la República', TIME('15:30:00'), 'FH36', 125.00, 24, 1 UNION ALL
    SELECT 20, 6, 'Bus Cama VIP',   'Terminal Paseo de la República', 'Terminal Terrestre Puno',  TIME('14:00:00'), 'FH20', 130.00, 24, 2 UNION ALL
    SELECT 42, 6, 'Bus Cama VIP',   'Terminal Terrestre Puno',        'Terminal Paseo de la República', TIME('14:30:00'), 'FH42', 130.00, 24, 2 UNION ALL
    SELECT 21, 6, 'Bus Cama VIP',   'Terminal Paseo de la República', 'Terminal Flores Juliaca',  TIME('14:00:00'), 'FH21', 126.00, 24, 2 UNION ALL
    SELECT 43, 6, 'Bus Cama VIP',   'Terminal Flores Juliaca',        'Terminal Paseo de la República', TIME('15:00:00'), 'FH43', 126.00, 24, 2 UNION ALL
    SELECT 53, 6, 'Económico 130°', 'Terrapuerto Arequipa',           'Terminal Manuel A. Odría', TIME('09:00:00'), 'FH53',  45.00, 28, 1 UNION ALL
    SELECT 54, 6, 'Económico 130°', 'Terminal Manuel A. Odría',       'Terrapuerto Arequipa',     TIME('15:00:00'), 'FH54',  45.00, 28, 1 UNION ALL
    SELECT 55, 6, 'Económico 130°', 'Terrapuerto Arequipa',           'Terminal Flores Moquegua', TIME('11:00:00'), 'FH55',  35.00, 28, 2 UNION ALL
    SELECT 56, 6, 'Económico 130°', 'Terminal Flores Moquegua',       'Terrapuerto Arequipa',     TIME('16:00:00'), 'FH56',  35.00, 28, 2 UNION ALL

    -- 7. LINEA (Especialista del Norte: Chimbote, Trujillo, Chiclayo, Cajamarca, Piura, Huaraz)
    SELECT 15, 7, 'Semicama 140°',  'Terminal Plaza Norte', 'Terminal El Chimbador',       TIME('07:30:00'), 'LN15', 48.00, 28, 2 UNION ALL
    SELECT 38, 7, 'Semicama 140°',  'Terminal El Chimbador','Terminal Plaza Norte',        TIME('14:30:00'), 'LN38', 48.00, 28, 2 UNION ALL
    SELECT 3,  7, 'VIP 160°',       'Terminal Plaza Norte', 'Terrapuerto Trujillo',        TIME('22:00:00'), 'LN03', 75.00, 24, 1 UNION ALL
    SELECT 28, 7, 'VIP 160°',       'Terrapuerto Trujillo', 'Terminal Plaza Norte',        TIME('22:30:00'), 'LN28', 75.00, 24, 1 UNION ALL
    SELECT 5,  7, 'VIP Relax 160°', 'Terminal Plaza Norte', 'Terminal Epsel Chiclayo',     TIME('21:00:00'), 'LN05', 80.00, 24, 2 UNION ALL
    SELECT 30, 7, 'VIP Relax 160°', 'Terminal Epsel Chiclayo','Terminal Plaza Norte',      TIME('21:15:00'), 'LN30', 80.00, 24, 2 UNION ALL
    SELECT 9,  7, 'VIP 160°',       'Terminal Plaza Norte', 'Terminal Terrestre Cajamarca',TIME('19:30:00'), 'LN09', 90.00, 24, 1 UNION ALL
    SELECT 34, 7, 'VIP 160°',       'Terminal Terrestre Cajamarca','Terminal Plaza Norte', TIME('19:30:00'), 'LN34', 90.00, 24, 1 UNION ALL
    SELECT 14, 7, 'Semicama 140°',  'Terrapuerto Trujillo', 'Terminal Terrestre Cajamarca',TIME('07:30:00'), 'LN14', 45.00, 28, 1 UNION ALL
    SELECT 57, 7, 'Semicama 140°',  'Terminal Terrestre Cajamarca','Terrapuerto Trujillo', TIME('14:00:00'), 'LN57', 45.00, 28, 1 UNION ALL
    SELECT 58, 7, 'Semicama 140°',  'Terrapuerto Trujillo', 'Terminal Epsel Chiclayo',     TIME('10:00:00'), 'LN58', 30.00, 28, 2 UNION ALL
    SELECT 59, 7, 'Semicama 140°',  'Terminal Epsel Chiclayo','Terrapuerto Trujillo',      TIME('16:00:00'), 'LN59', 30.00, 28, 2 UNION ALL
    SELECT 60, 7, 'Semicama 140°',  'Terrapuerto Trujillo', 'Terminal El Chimbador',       TIME('08:30:00'), 'LN60', 25.00, 28, 2 UNION ALL
    SELECT 61, 7, 'Semicama 140°',  'Terminal El Chimbador','Terrapuerto Trujillo',        TIME('15:30:00'), 'LN61', 25.00, 28, 2 UNION ALL
    SELECT 62, 7, 'VIP 160°',       'Terrapuerto Trujillo', 'Terminal Huaraz',             TIME('21:30:00'), 'LN62', 55.00, 24, 2 UNION ALL
    SELECT 63, 7, 'Semicama 140°',  'Terminal Epsel Chiclayo','Terminal Terrestre Piura',  TIME('09:00:00'), 'LN63', 32.00, 28, 2 UNION ALL
    SELECT 64, 7, 'Semicama 140°',  'Terminal Terrestre Piura','Terminal Epsel Chiclayo',  TIME('15:00:00'), 'LN64', 32.00, 28, 2 UNION ALL

    -- 8. EXCLUCIVA (Servicio VIP Norte y Sur)
    SELECT 3,  8, 'Supercama 180°',    'Terminal Plaza Norte', 'Terrapuerto Trujillo',         TIME('22:30:00'), 'EX03',  85.00, 20, 2 UNION ALL
    SELECT 28, 8, 'Supercama 180°',    'Terrapuerto Trujillo', 'Terminal Plaza Norte',         TIME('22:45:00'), 'EX28',  85.00, 20, 2 UNION ALL
    SELECT 6,  8, 'Presidencial 180°', 'Terminal Plaza Norte', 'Terminal Terrestre Piura',     TIME('20:00:00'), 'EX06', 120.00, 20, 2 UNION ALL
    SELECT 31, 8, 'Presidencial 180°', 'Terminal Terrestre Piura','Terminal Plaza Norte',      TIME('20:00:00'), 'EX31', 120.00, 20, 2 UNION ALL
    SELECT 9,  8, 'Supercama 180°',    'Terminal Plaza Norte', 'Terminal Terrestre Cajamarca', TIME('20:30:00'), 'EX09', 105.00, 20, 2 UNION ALL
    SELECT 34, 8, 'Supercama 180°',    'Terminal Terrestre Cajamarca','Terminal Plaza Norte',  TIME('20:30:00'), 'EX34', 105.00, 20, 2 UNION ALL
    SELECT 1,  8, 'Supercama 180°',    'Terminal Plaza Norte', 'Terrapuerto Arequipa',         TIME('17:30:00'), 'EX01', 135.00, 20, 2 UNION ALL
    SELECT 26, 8, 'Supercama 180°',    'Terrapuerto Arequipa', 'Terminal Plaza Norte',         TIME('17:30:00'), 'EX26', 135.00, 20, 2 UNION ALL
    SELECT 2,  8, 'Presidencial 180°', 'Terminal Plaza Norte', 'Terminal Terrestre Cusco',     TIME('15:30:00'), 'EX02', 170.00, 20, 2 UNION ALL
    SELECT 27, 8, 'Presidencial 180°', 'Terminal Terrestre Cusco','Terminal Plaza Norte',      TIME('15:30:00'), 'EX27', 170.00, 20, 2 UNION ALL

    -- 9. TRANSPORTES JULIO CÉSAR (Callejón de Huaylas: Huaraz, Caraz, Chimbote, Trujillo)
    SELECT 10, 9, 'Emperador 145°',     'La Victoria (Av. José Gálvez)',   'Malecón Río Quillcay Huaraz',     TIME('09:00:00'), 'JC10', 52.00, 24, 1 UNION ALL
    SELECT 35, 9, 'Emperador 145°',     'Malecón Río Quillcay Huaraz',     'La Victoria (Av. José Gálvez)',   TIME('10:00:00'), 'JC35', 52.00, 24, 1 UNION ALL
    SELECT 10, 9, 'VIP Emperador 160°', 'Terminal Plaza Norte (Stand 88)', 'Malecón Río Quillcay Huaraz',     TIME('21:30:00'), 'JC1B', 62.00, 20, 1 UNION ALL
    SELECT 35, 9, 'VIP Emperador 160°', 'Malecón Río Quillcay Huaraz',     'Terminal Plaza Norte (Stand 88)', TIME('22:00:00'), 'JC3B', 62.00, 20, 1 UNION ALL
    SELECT 16, 9, 'VIP Emperador 160°', 'Terminal Plaza Norte (Stand 88)', 'Terminal Caraz (Av. D. Villar)',  TIME('21:00:00'), 'JC16', 68.00, 20, 1 UNION ALL
    SELECT 39, 9, 'VIP Emperador 160°', 'Terminal Caraz (Av. D. Villar)',  'Terminal Plaza Norte (Stand 88)', TIME('21:00:00'), 'JC39', 68.00, 20, 1 UNION ALL
    SELECT 15, 9, 'Especial Panorámico','La Victoria (Av. José Gálvez)',   'Terminal El Chimbador',           TIME('13:00:00'), 'JC15', 46.00, 28, 2 UNION ALL
    SELECT 38, 9, 'Especial Panorámico','Terminal El Chimbador',           'La Victoria (Av. José Gálvez)',   TIME('14:00:00'), 'JC38', 46.00, 28, 2 UNION ALL
    SELECT 18, 9, 'Emperador 145°',     'Malecón Río Quillcay Huaraz',     'Terrapuerto Trujillo (Stand 38)', TIME('21:45:00'), 'JC18', 55.00, 24, 2 UNION ALL
    SELECT 62, 9, 'Emperador 145°',     'Terrapuerto Trujillo (Stand 38)', 'Malecón Río Quillcay Huaraz',     TIME('21:45:00'), 'JC62', 55.00, 24, 2 UNION ALL
    SELECT 67, 9, 'Especial Panorámico','Malecón Río Quillcay Huaraz',     'Terminal El Chimbador',           TIME('07:30:00'), 'JC67', 40.00, 28, 2 UNION ALL
    SELECT 68, 9, 'Especial Panorámico','Terminal El Chimbador',           'Malecón Río Quillcay Huaraz',     TIME('14:30:00'), 'JC68', 40.00, 28, 2 UNION ALL

    -- 10. ALLINBUS (Callejón de Huaylas y Costa Norte)
    SELECT 10, 10, 'Sofá Cama 165° (G7)', 'Terminal Plaza Norte (LB-24)', 'Terminal Huaraz',               TIME('22:00:00'), 'AL10',  65.00, 20, 1 UNION ALL
    SELECT 35, 10, 'Sofá Cama 165° (G7)', 'Terminal Huaraz',              'Terminal Plaza Norte (LB-24)',  TIME('22:00:00'), 'AL35',  65.00, 20, 1 UNION ALL
    SELECT 16, 10, 'Semi Cama 145°',      'Terminal Plaza Norte (LB-24)', 'Terminal Caraz',                TIME('21:30:00'), 'AL16',  64.00, 24, 2 UNION ALL
    SELECT 39, 10, 'Semi Cama 145°',      'Terminal Caraz',               'Terminal Plaza Norte (LB-24)',  TIME('21:15:00'), 'AL39',  64.00, 24, 2 UNION ALL
    SELECT 3,  10, 'Bus Cama 160°',       'Terminal Plaza Norte (LB-24)', 'Av. Ejército 233 Trujillo',     TIME('21:45:00'), 'AL03',  76.00, 24, 1 UNION ALL
    SELECT 28, 10, 'Bus Cama 160°',       'Av. Ejército 233 Trujillo',    'Terminal Plaza Norte (LB-24)',  TIME('22:00:00'), 'AL28',  76.00, 24, 1 UNION ALL
    SELECT 5,  10, 'Sofá Cama 165° (G7)', 'Terminal Plaza Norte (LB-24)', 'Av. Haya de la Torre Chiclayo', TIME('20:45:00'), 'AL05',  88.00, 20, 1 UNION ALL
    SELECT 30, 10, 'Sofá Cama 165° (G7)', 'Av. Haya de la Torre Chiclayo','Terminal Plaza Norte (LB-24)',  TIME('20:45:00'), 'AL30',  88.00, 20, 1 UNION ALL
    SELECT 6,  10, 'Bus Cama 160°',       'Terminal Plaza Norte (LB-24)', 'Av. Loreto 1319 Piura',         TIME('19:15:00'), 'AL06', 108.00, 24, 1 UNION ALL
    SELECT 31, 10, 'Bus Cama 160°',       'Av. Loreto 1319 Piura',        'Terminal Plaza Norte (LB-24)',  TIME('19:15:00'), 'AL31', 108.00, 24, 1 UNION ALL
    SELECT 17, 10, 'Semi Cama 145°',      'Terminal Plaza Norte (LB-24)', 'Terminal Sullana',              TIME('18:30:00'), 'AL17',  98.00, 28, 2 UNION ALL
    SELECT 40, 10, 'Semi Cama 145°',      'Terminal Sullana',             'Terminal Plaza Norte (LB-24)',  TIME('18:30:00'), 'AL40',  98.00, 28, 2 UNION ALL
    SELECT 58, 10, 'Semi Cama 145°',      'Av. Ejército 233 Trujillo',    'Av. Haya de la Torre Chiclayo', TIME('07:30:00'), 'AL58',  32.00, 28, 2 UNION ALL
    SELECT 59, 10, 'Semi Cama 145°',      'Av. Haya de la Torre Chiclayo','Av. Ejército 233 Trujillo',     TIME('15:30:00'), 'AL59',  32.00, 28, 2 UNION ALL

    -- 11. TURISMO CAVASSA (Callejón de Huaylas y Costa Norte)
    SELECT 10, 11, 'Bus Cama G8 160°',  'La Victoria (Jr. Raimondi 129)', 'Jr. Lúcar y Torre 466 Huaraz',   TIME('22:30:00'), 'CVA0',  60.00, 24, 1 UNION ALL
    SELECT 35, 11, 'Bus Cama G8 160°',  'Jr. Lúcar y Torre 466 Huaraz',   'La Victoria (Jr. Raimondi 129)', TIME('22:30:00'), 'CVA5',  60.00, 24, 1 UNION ALL
    SELECT 16, 11, 'Ejecutivo G7 145°', 'Terminal Plaza Norte',           'Terminal Caraz',                 TIME('21:15:00'), 'CVA6',  64.00, 24, 2 UNION ALL
    SELECT 39, 11, 'Ejecutivo G7 145°', 'Terminal Caraz',                 'Terminal Plaza Norte',           TIME('21:00:00'), 'CVA9',  64.00, 24, 2 UNION ALL
    SELECT 15, 11, 'Ejecutivo G7 145°', 'Terminal Plaza Norte',           'Terminal El Chimbador',          TIME('10:30:00'), 'CV15',  48.00, 28, 2 UNION ALL
    SELECT 38, 11, 'Ejecutivo G7 145°', 'Terminal El Chimbador',          'Terminal Plaza Norte',           TIME('16:30:00'), 'CV38',  48.00, 28, 2 UNION ALL
    SELECT 5,  11, 'Bus Cama G8 160°',  'Terminal Plaza Norte',           'Av. Los Incas 165 Chiclayo',     TIME('21:15:00'), 'CV05',  82.00, 24, 1 UNION ALL
    SELECT 30, 11, 'Bus Cama G8 160°',  'Av. Los Incas 165 Chiclayo',     'Terminal Plaza Norte',           TIME('21:15:00'), 'CV30',  82.00, 24, 1 UNION ALL
    SELECT 6,  11, 'Ejecutivo G7 145°', 'La Victoria (Jr. Raimondi 129)', 'Av. Loreto 1319 Piura',          TIME('19:00:00'), 'CV06', 102.00, 28, 1 UNION ALL
    SELECT 31, 11, 'Ejecutivo G7 145°', 'Av. Loreto 1319 Piura',          'La Victoria (Jr. Raimondi 129)', TIME('19:00:00'), 'CV31', 102.00, 28, 1 UNION ALL
    SELECT 17, 11, 'Ejecutivo G7 145°', 'Terminal Plaza Norte',           'Terminal Sullana',               TIME('18:00:00'), 'CV17',  96.00, 28, 2 UNION ALL
    SELECT 40, 11, 'Ejecutivo G7 145°', 'Terminal Sullana',               'Terminal Plaza Norte',           TIME('18:00:00'), 'CV40',  96.00, 28, 2
)
SELECT
    p.ruta_id,
    p.empresa_id,
    p.servicio,
    p.t_orig,
    p.t_dest,
    f.d,
    p.hora,
    CONCAT(p.pref, '-', LPAD(DAY(f.d), 2, '0')),
    p.precio,
    CASE
        WHEN p.servicio LIKE '%Especial%' OR p.servicio LIKE '%Económico%' THEN 44
        WHEN p.servicio LIKE '%Semicama%' OR p.servicio LIKE '%Semi Cama%' OR p.servicio LIKE '%Ejecutivo%' OR p.servicio LIKE '%Emperador 145%' OR p.servicio LIKE '%Cruzero Plus%' OR p.servicio LIKE '%Presidencial 160%' THEN 60
        ELSE 56
    END,
    CASE
        WHEN p.servicio LIKE '%Especial%' OR p.servicio LIKE '%Económico%' THEN 0
        ELSE 12
    END
FROM fechas f
JOIN plantilla p
  ON p.freq = 1 OR MOD(DAY(f.d) + p.ruta_id, 2) = 0
WHERE NOT EXISTS (
    SELECT 1
    FROM viajes v0
    WHERE v0.ruta_id = p.ruta_id
      AND v0.empresa_id = p.empresa_id
      AND v0.fecha = f.d
      AND v0.hora = p.hora
);

-- Refuerzos por feriados y fiestas de diciembre (ida y vuelta)
INSERT INTO viajes (ruta_id, empresa_id, servicio, terminal_origen, terminal_destino, fecha, hora, bus, precio, capacidad, asientos_piso1)
SELECT r.ruta_id, r.empresa_id, r.servicio, r.t_orig, r.t_dest, f.d, r.hora,
       CONCAT(r.pref, '-', LPAD(DAY(f.d), 2, '0')), r.precio, 56, 12
FROM (
    SELECT DATE('2026-12-08') AS d UNION ALL
    SELECT DATE('2026-12-23') UNION ALL
    SELECT DATE('2026-12-24') UNION ALL
    SELECT DATE('2026-12-25') UNION ALL
    SELECT DATE('2026-12-29') UNION ALL
    SELECT DATE('2026-12-30') UNION ALL
    SELECT DATE('2026-12-31')
) f
CROSS JOIN (
    SELECT 1  AS ruta_id, 1 AS empresa_id, 'Cruzero Suite 180°' AS servicio, 'Terminal Javier Prado' AS t_orig, 'Terrapuerto Arequipa' AS t_dest, TIME('21:30:00') AS hora, 'CSR1' AS pref, 145.00 AS precio, 20 AS cap UNION ALL
    SELECT 26, 1, 'Cruzero Suite 180°', 'Terrapuerto Arequipa',           'Terminal Javier Prado',        TIME('21:30:00'), 'CSR6', 145.00, 20 UNION ALL
    SELECT 2,  2, 'Bus Cama 180°',      'Terminal Av. Aramburú',          'Terminal Terrestre Cusco',     TIME('17:00:00'), 'OLR2', 175.00, 20 UNION ALL
    SELECT 27, 2, 'Bus Cama 180°',      'Terminal Terrestre Cusco',       'Terminal Av. Aramburú',        TIME('17:30:00'), 'OLR7', 175.00, 20 UNION ALL
    SELECT 3,  7, 'VIP Relax 160°',     'Terminal Plaza Norte',           'Terrapuerto Trujillo',         TIME('23:15:00'), 'LNR3',  82.00, 24 UNION ALL
    SELECT 28, 7, 'VIP Relax 160°',     'Terrapuerto Trujillo',           'Terminal Plaza Norte',         TIME('23:15:00'), 'LNR8',  82.00, 24 UNION ALL
    SELECT 4,  3, 'Presidencial 160°',  'Terminal Paseo de la República', 'Terminal Los Andes Huancayo',  TIME('11:30:00'), 'MVR4',  58.00, 24 UNION ALL
    SELECT 6,  10,'Sofá Cama 165° (G7)','Terminal Plaza Norte (LB-24)',   'Av. Loreto 1319 Piura',        TIME('20:15:00'), 'ALR6', 118.00, 20 UNION ALL
    SELECT 10, 9, 'VIP Emperador 160°', 'Terminal Plaza Norte (Stand 88)','Malecón Río Quillcay Huaraz',  TIME('22:45:00'), 'JCR1',  70.00, 20 UNION ALL
    SELECT 35, 9, 'VIP Emperador 160°', 'Malecón Río Quillcay Huaraz',    'Terminal Plaza Norte (Stand 88)', TIME('22:45:00'), 'JCR5', 70.00, 20
) r
WHERE NOT EXISTS (
    SELECT 1 FROM viajes v0
    WHERE v0.ruta_id = r.ruta_id AND v0.empresa_id = r.empresa_id AND v0.fecha = f.d AND v0.hora = r.hora
);

INSERT INTO asientos_reservados (viaje_id, asiento, referencia) VALUES
    (1, 5, '70000002-V1-A5'),
    (1, 1, '70000004-V1-A1'),
    (1, 2, '70000005-V1-A2'),
    (9, 3, '70000002-V9-A3');

INSERT IGNORE INTO asientos_reservados (viaje_id, asiento, referencia)
SELECT id, 2, CONCAT('DIC-V', id, '-A2') FROM viajes WHERE id > 46 AND MOD(id, 5) = 0;
INSERT IGNORE INTO asientos_reservados (viaje_id, asiento, referencia)
SELECT id, 5, CONCAT('DIC-V', id, '-A5') FROM viajes WHERE id > 46 AND MOD(id, 4) = 0;
INSERT IGNORE INTO asientos_reservados (viaje_id, asiento, referencia)
SELECT id, 14, CONCAT('DIC-V', id, '-A14') FROM viajes WHERE id > 46 AND MOD(id, 3) = 0;
INSERT IGNORE INTO asientos_reservados (viaje_id, asiento, referencia)
SELECT id, 22, CONCAT('DIC-V', id, '-A22') FROM viajes WHERE id > 46 AND MOD(id, 4) = 0;
INSERT IGNORE INTO asientos_reservados (viaje_id, asiento, referencia)
SELECT id, 31, CONCAT('DIC-V', id, '-A31') FROM viajes WHERE id > 46 AND MOD(id, 6) = 0;
