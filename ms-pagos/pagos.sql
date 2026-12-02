-- Microservicio PAGOS: base de datos propia "bus_pagos"
-- Pagos simulados con tarjeta (solo se guardan los últimos 4 dígitos).
-- Importar con:  C:\xampp\mysql\bin\mysql.exe -u root < pagos.sql

DROP DATABASE IF EXISTS bus_pagos;
CREATE DATABASE bus_pagos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bus_pagos;

CREATE TABLE pagos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    codigo        VARCHAR(20)  NOT NULL UNIQUE,
    referencia    VARCHAR(40)  NOT NULL,
    monto         DECIMAL(8,2) NOT NULL,
    metodo_pago   VARCHAR(20)  NOT NULL DEFAULT 'TARJETA',
    tarjeta_ult4  CHAR(4)      NOT NULL,
    titular       VARCHAR(100) NOT NULL,
    estado        ENUM('APROBADO','RECHAZADO','REEMBOLSADO') NOT NULL,
    motivo        VARCHAR(100) NULL,
    fecha         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO pagos (id, codigo, referencia, monto, tarjeta_ult4, titular, estado) VALUES
    (1,  'PG-DEMO0001', '70000002-V1-A5',  125.00, '4242', 'Carlos Rojas',                'REEMBOLSADO'),
    (2,  'PG-DEMO0002', '70000002-V9-A3',   65.00, '4242', 'Carlos Rojas',                'APROBADO'),
    (3,  'PG-DEMO0003', '70000004-V1-A1',  125.00, '4242', 'Marta Quispe',                'APROBADO'),
    (4,  'PG-DEMO0004', '70000005-V1-A2',  125.00, '4242', 'Jorge Salas',                 'APROBADO'),
    (5,  'PG-DEMO0005', '70000003-V5-A7',   75.00, '4242', 'Lucía Mendoza',               'REEMBOLSADO'),
    (6,  'PG-E8052A0D', '70000001-V4-A10', 110.00, '1111', 'Ana Torres',                  'APROBADO'),
    (7,  'PG-16A15161', '76025145-V9-A19',  65.00, '1111', 'Junior Alberto Yanac MInaya', 'APROBADO'),

    (10, 'PG-20260010', '70000006-V1-A4',  125.00, '4512', 'Valeria Paredes',             'APROBADO'),
    (11, 'PG-20260011', '70000006-V4-A18', 165.00, '4512', 'Valeria Paredes',             'APROBADO'),
    (12, 'PG-20260012', '70000007-V1-A15', 125.00, '5301', 'Diego Huamán',                'APROBADO'),
    (13, 'PG-20260013', '70000007-V33-A6',  62.00, '5301', 'Diego Huamán',                'APROBADO'),
    (14, 'PG-20260014', '70000008-V2-A7',  115.00, '4111', 'Camila Flores',               'APROBADO'),
    (15, 'PG-20260015', '70000008-V20-A22', 38.00, '4111', 'Camila Flores',               'APROBADO'),
    (16, 'PG-20260016', '70000009-V2-A21', 115.00, '5244', 'Sebastián Chávez',            'APROBADO'),
    (17, 'PG-20260017', '70000009-V17-A5', 115.00, '5244', 'Sebastián Chávez',            'APROBADO'),
    (18, 'PG-20260018', '70000010-V3-A14', 105.00, '4916', 'Fiorella Castro',             'APROBADO'),
    (19, 'PG-20260019', '70000010-V38-A11', 65.00, '4916', 'Fiorella Castro',             'APROBADO'),
    (20, 'PG-20260020', '70000011-V4-A3',  165.00, '4024', 'Mateo Vargas',                'APROBADO'),
    (21, 'PG-20260021', '70000011-V11-A17', 48.00, '4024', 'Mateo Vargas',                'APROBADO'),
    (22, 'PG-20260022', '70000012-V4-A25', 165.00, '5412', 'Daniela Ramos',               'APROBADO'),
    (23, 'PG-20260023', '70000012-V39-A16', 76.00, '5412', 'Daniela Ramos',               'APROBADO'),
    (24, 'PG-20260024', '70000013-V5-A8',   75.00, '4539', 'Rodrigo Salazar',             'APROBADO'),
    (25, 'PG-20260025', '70000013-V23-A28', 75.00, '4539', 'Rodrigo Salazar',             'REEMBOLSADO'),
    (26, 'PG-20260026', '70000014-V5-A24',  75.00, '4716', 'Andrea Morales',              'APROBADO'),
    (27, 'PG-20260027', '70000014-V43-A9',  60.00, '4716', 'Andrea Morales',              'APROBADO'),
    (28, 'PG-20260028', '70000015-V6-A4',  155.00, '5188', 'Luis Fernando Díaz',          'APROBADO'),
    (29, 'PG-20260029', '70000015-V40-A20', 88.00, '5188', 'Luis Fernando Díaz',          'APROBADO'),
    (30, 'PG-20260030', '70000016-V6-A31', 155.00, '4485', 'Paola Gutiérrez',             'APROBADO'),
    (31, 'PG-20260031', '70000017-V7-A10', 150.00, '5500', 'Gabriel Herrera',             'APROBADO'),
    (32, 'PG-20260032', '70000017-V29-A14',125.00, '5500', 'Gabriel Herrera',             'APROBADO'),
    (33, 'PG-20260033', '70000018-V8-A19',  70.00, '4217', 'Sofía Medina',                'APROBADO'),
    (34, 'PG-20260034', '70000018-V45-A27', 82.00, '4217', 'Sofía Medina',                'APROBADO'),
    (35, 'PG-20260035', '70000019-V10-A6',  85.00, '5399', 'Andrés Navarro',              'APROBADO'),
    (36, 'PG-20260036', '70000019-V30-A33', 95.00, '5399', 'Andrés Navarro',              'APROBADO'),
    (37, 'PG-20260037', '70000020-V12-A12', 52.00, '4929', 'Karla Villanueva',            'APROBADO'),
    (38, 'PG-20260038', '70000020-V31-A23', 82.00, '4929', 'Karla Villanueva',            'APROBADO'),
    (39, 'PG-20260039', '70000021-V14-A15', 80.00, '5123', 'Renzo Silva',                 'APROBADO'),
    (40, 'PG-20260040', '70000021-V35-A8',  68.00, '5123', 'Renzo Silva',                 'APROBADO'),
    (41, 'PG-20260041', '70000022-V15-A29', 85.00, '4001', 'Claudia Ortiz',               'APROBADO'),
    (42, 'PG-20260042', '70000022-V27-A16', 55.00, '4001', 'Claudia Ortiz',               'REEMBOLSADO'),
    (43, 'PG-20260043', '70000023-V17-A20',115.00, '5477', 'Bruno Delgado',               'APROBADO'),
    (44, 'PG-20260044', '70000024-V18-A3', 120.00, '4815', 'Natalia Ríos',                'APROBADO'),
    (45, 'PG-20260045', '70000025-V21-A18', 32.00, '5291', 'Marco Antonio León',          'APROBADO'),
    (46, 'PG-20260046', '70000025-V41-A11',108.00, '5291', 'Marco Antonio León',          'APROBADO'),
    (47, 'PG-20260047', '70000026-V25-A26', 90.00, '4366', 'Ximena Cárdenas',             'APROBADO'),
    (48, 'PG-20260048', '70000026-V33-A13', 62.00, '4366', 'Ximena Cárdenas',             'APROBADO'),
    (49, 'PG-20260049', '70000027-V28-A7',  65.00, '5590', 'Hugo Espinoza',               'APROBADO'),
    (50, 'PG-20260050', '70000028-V34-A22', 52.00, '4199', 'Mariana Vega',                'APROBADO'),
    (51, 'PG-20260051', '70000029-V36-A14', 46.00, '5310', 'Óscar Peña',                  'APROBADO'),
    (52, 'PG-20260052', '70000029-V46-A35',102.00, '5310', 'Óscar Peña',                  'REEMBOLSADO'),
    (53, 'PG-20260053', '70000030-V37-A19', 55.00, '4670', 'Rosa María Campos',           'APROBADO'),
    (54, 'PG-20260054', '70000030-V44-A30', 64.00, '4670', 'Rosa María Campos',           'APROBADO');
