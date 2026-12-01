-- Microservicio VIAJES: base de datos propia "bus_viajes"
-- Contiene rutas, viajes y los asientos reservados de cada viaje.
-- Importar con:  C:\xampp\mysql\bin\mysql.exe -u root < viajes.sql

DROP DATABASE IF EXISTS bus_viajes;
CREATE DATABASE bus_viajes CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bus_viajes;

CREATE TABLE rutas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    origen          VARCHAR(50)  NOT NULL,
    destino         VARCHAR(50)  NOT NULL,
    precio          DECIMAL(8,2) NOT NULL,
    duracion_horas  TINYINT      NOT NULL
);

CREATE TABLE viajes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ruta_id    INT         NOT NULL,
    fecha      DATE        NOT NULL,
    hora       TIME        NOT NULL,
    bus        VARCHAR(10) NOT NULL,
    capacidad  TINYINT     NOT NULL DEFAULT 20,
    FOREIGN KEY (ruta_id) REFERENCES rutas (id)
);

-- Un asiento solo se puede reservar una vez por viaje (clave primaria compuesta).
-- "referencia" identifica la compra que lo reservó (DNI-Viaje-Asiento).
CREATE TABLE asientos_reservados (
    viaje_id    INT         NOT NULL,
    asiento     TINYINT     NOT NULL,
    referencia  VARCHAR(40) NOT NULL,
    creado      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (viaje_id, asiento),
    FOREIGN KEY (viaje_id) REFERENCES viajes (id)
);

INSERT INTO rutas (id, origen, destino, precio, duracion_horas) VALUES
    (1, 'Lima', 'Arequipa', 90.00, 16),
    (2, 'Lima', 'Cusco',   110.00, 20),
    (3, 'Lima', 'Trujillo', 50.00,  8),
