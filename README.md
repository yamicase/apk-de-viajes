# PerúBus Terminal · Venta de Pasajes Interprovinciales (Microservicios)

Sistema web distribuido en **4 microservicios PHP 8.2 / CodeIgniter 4** con bases de datos independientes en MariaDB/MySQL para la venta, gestión y emisión de boletos electrónicos de transporte interprovincial en el Perú.

## Arquitectura de Microservicios

| Servicio | Puerto | Base de datos | Responsabilidad |
| --- | --- | --- | --- |
| `ms-pasajeros` | `8081` | `bus_pasajeros` | Registro, autenticación (`bcrypt`) y consulta de pasajeros por DNI |
| `ms-viajes` | `8082` | `bus_viajes` | Empresas, rutas, salidas, disponibilidad de asientos y reservas |
| `ms-pagos` | `8083` | `bus_pagos` | Procesamiento y reembolso/anulación de pagos |
| `ms-web` | `8084` | `bus_web` | Portal web, sesión de usuario, flujo de compra y emisión de boletos |

## Funcionalidades Implementadas

- **Autenticación y control de sesión (`bcrypt`)**: inicio de sesión (`/login`), registro (`/registro`) y protección anti-IDOR en compras, panel personal (`/mi-panel`) y boletos (`/boleto/{id}`).
- **Búsqueda por Origen y Destino**: campos separados de ciudad de origen y destino con sugerencias, filtro por empresa y fecha, y paginación.
- **Cobertura nacional en diciembre 2026**: **11 empresas reales del Perú** (Cruz del Sur, Oltursa, Movil Bus, Civa, TEPSA, Flores Hermanos, Linea, Excluciva, Transportes Julio César, Allinbus y Turismo Cavassa), **70 rutas bidireccionales** en **23 ciudades** y **3,844 salidas** distribuidas del `2026-12-01` al `2026-12-31`.
- **Mapa de asientos de 1er y 2do piso**: buses panorámicos de dos pisos (1er piso VIP 2+1 y 2do piso 2+2, hasta 60 asientos) y buses de un piso (44 asientos).
- **Diseño visual personalizado**: imagen de fondo de bus al amanecer (`ms-web/public/img/fondo-bus.jpg`) y tarjetas translúcidas responsivas.

## Scripts de Población Masiva (`scripts/`)

Con MariaDB ejecutándose en `127.0.0.1:3306` y las 4 bases creadas (`pasajeros.sql`, `viajes.sql`, `pagos.sql`, `web.sql`):

- `scripts/seed_3000.php` — Inserta 3,000 usuarios (`71000001`–`71003000`) con pasajes ida y vuelta.
- `scripts/seed_10000.php` — Inserta 10,000 usuarios (`72000001`–`72010000`) con ocupación variable y asientos dispersos.
- `scripts/seed_20000.php` — Inserta 20,000 usuarios adicionales (`73000001`–`73020000`) con pasajes ida y vuelta y ocupación variable.

Contraseña de los usuarios generados: `123456`.

## Ejecución Rápida (PHP + MariaDB)

1. Importar los SQL de cada microservicio en MariaDB (`bus_pasajeros`, `bus_viajes`, `bus_pagos`, `bus_web`).
2. Iniciar cada servicio con `php spark serve` en su respectivo puerto (`8081`, `8082`, `8083`, `8084`) configurando `app_baseURL` y `servicios_urls_*` en `ms-web`.
3. Abrir `http://127.0.0.1:8084/` en el navegador.
