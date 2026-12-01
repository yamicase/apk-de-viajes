-- Microservicio PASAJEROS: base de datos propia "bus_pasajeros"
-- Importar con:  C:\xampp\mysql\bin\mysql.exe -u root < pasajeros.sql

DROP DATABASE IF EXISTS bus_pasajeros;
CREATE DATABASE bus_pasajeros CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bus_pasajeros;

CREATE TABLE pasajeros (
    dni            CHAR(8)      NOT NULL PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    telefono       CHAR(9)      NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    creado         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Contraseña para cuentas demo: 123456 (cuenta 76025145 conserva su clave propia)
INSERT INTO pasajeros (dni, nombre, telefono, password_hash) VALUES
    ('70000001', 'Ana Torres',                  '987000001', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000002', 'Carlos Rojas',                '987000002', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000003', 'Lucía Mendoza',               '987000003', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000004', 'Marta Quispe',                '987000004', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000005', 'Jorge Salas',                 '987000005', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('76025145', 'Junior Alberto Yanac MInaya', '901847992', '$2y$10$5ys2pvBxWKj8A4L9NqMPTOSJmE/YLZVDa3VJDebRUel0g6hdKhxSa'),
    ('70000006', 'Valeria Paredes',             '987000006', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000007', 'Diego Huamán',                '987000007', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000008', 'Camila Flores',               '987000008', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000009', 'Sebastián Chávez',            '987000009', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000010', 'Fiorella Castro',             '987000010', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000011', 'Mateo Vargas',                '987000011', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000012', 'Daniela Ramos',               '987000012', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000013', 'Rodrigo Salazar',             '987000013', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000014', 'Andrea Morales',              '987000014', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000015', 'Luis Fernando Díaz',          '987000015', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000016', 'Paola Gutiérrez',             '987000016', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000017', 'Gabriel Herrera',             '987000017', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000018', 'Sofía Medina',                '987000018', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000019', 'Andrés Navarro',              '987000019', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000020', 'Karla Villanueva',            '987000020', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000021', 'Renzo Silva',                 '987000021', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000022', 'Claudia Ortiz',               '987000022', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000023', 'Bruno Delgado',               '987000023', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000024', 'Natalia Ríos',                '987000024', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000025', 'Marco Antonio León',          '987000025', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000026', 'Ximena Cárdenas',             '987000026', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000027', 'Hugo Espinoza',               '987000027', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000028', 'Mariana Vega',                '987000028', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000029', 'Óscar Peña',                  '987000029', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'),
    ('70000030', 'Rosa María Campos',           '987000030', '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq');
