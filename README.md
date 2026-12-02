# PerúBus Terminal · Venta de Pasajes Interprovinciales (Microservicios)

Sistema web distribuido en **4 microservicios PHP 8.2 / CodeIgniter 4** con bases de datos independientes en MariaDB/MySQL para la búsqueda, compra, pago y emisión de boletos electrónicos de transporte interprovincial en el Perú.

## Lenguajes y Tecnologías Utilizadas

| Lenguaje / Tecnología | Uso en el proyecto |
| --- | --- |
| **PHP 8.2 (CodeIgniter 4)** | Lógica de negocio, APIs REST de los 4 microservicios (`ms-pasajeros`, `ms-viajes`, `ms-pagos`, `ms-web`), autenticación `bcrypt`, filtros `X-API-Key` y CSRF, algoritmo geográfico de rutas con escalas (`/api/conexiones`), generador local de códigos QR (`QrSvg.php`) y scripts de carga masiva. |
| **SQL (MariaDB 10.11 / MySQL)** | Cuatro bases de datos desacopladas (`bus_pasajeros`, `bus_viajes`, `bus_pagos`, `bus_web`), control de concurrencia de asientos, agregaciones del dashboard y migraciones de columnas. |
| **HTML5** | Vistas dinámicas de portada, buscador de rutas, mapa interactivo de buses de 1er y 2do piso, checkout, boleto electrónico imprimible, panel de pasajero y dashboard en vivo. |
| **CSS3** | Diseño responsivo a pantalla completa (Grid y Flexbox), fondo fotográfico continuo sin costuras, estilos optimizados para impresión (`@media print`) y gráficos nativos de barras sin librerías externas. |
| **JavaScript** | Actualización en tiempo real de la tarifa VIP por piso, selector dinámico de campos Tarjeta / Yape / Plin, botón `⇄` para invertir Origen y Destino y validación de selección de asiento. |
| **SVG** | Iconografía vectorial y generación autónoma en servidor de códigos QR estándar ISO/IEC 18004 únicos para cada boleto. |
| **Batch (`.bat`) y LaTeX (`.tex`)** | Scripts de instalación/simulación de fallos en Windows (`INSTALAR.bat`, `SIMULAR-CAIDA.bat`) y documentación técnica del informe. |

## Arquitectura de Microservicios

| Servicio | Puerto | Base de datos | Responsabilidad |
| --- | --- | --- | --- |
| `ms-pasajeros` | `8081` | `bus_pasajeros` | Registro, autenticación (`bcrypt`), consulta por DNI y estadísticas |
| `ms-viajes` | `8082` | `bus_viajes` | Empresas, rutas, salidas, conexiones con escala, reservas de asientos y métricas |
| `ms-pagos` | `8083` | `bus_pagos` | Procesamiento de cobros (`TARJETA`, `YAPE`, `PLIN`), reembolsos y estadísticas |
| `ms-web` | `8084` | `bus_web` | Portal web a pantalla completa, sesión CSRF, orquestación con compensación, QR y `/dashboard` |

## Funcionalidades Implementadas

- **Seguridad completa**: autenticación con `bcrypt`, protección global **CSRF** por sesión en todos los formularios `POST`, protección anti-IDOR y validación interna con header **`X-API-Key`** entre `ms-web` y las APIs.
- **Buscador avanzado Origen / Destino**: campos separados con sugerencias, botón `⇄` para invertir ruta en un clic y ordenamiento de salidas directas (*Más temprano*, *Menor precio*, *Mayor precio*, *Más rápido*).
- **Rutas óptimas con escalas en la ruta original (`GET /api/conexiones`)**: cuando no hay salida directa, calcula combinaciones válidas de 2 tramos priorizando ciudades intermedias alineadas geográficamente y etiquetando **Recomendada**, **Más barata** y **Más rápida**.
- **Cobertura nacional en diciembre 2026**: **11 empresas reales del Perú**, **70 rutas bidireccionales** en **23 ciudades** y **3,844 salidas** distribuidas del `2026-12-01` al `2026-12-31`.
- **Mapa realista de 1er y 2do piso con tarifa diferenciada**: **1er Piso Salón VIP (2+1)** con recargo **+20%** y **2do Piso Panorámico (2+2)** con tarifa base.
- **Pagos peruanos y cambio de asiento**: soporte para **Tarjeta**, **Yape** y **Plin** con compensación automática ante fallo o rechazo, además de **cambio gratuito de asiento** dentro del mismo piso desde `/mi-panel`.
- **Boleto electrónico con QR real**: cada boleto incluye un código QR SVG único generado localmente y diseño listo para imprimir.
- **Monitor en vivo y Estadísticas (`/dashboard`)**: estado y latencia en `ms` de los 4 microservicios, KPIs globales y gráficos de ventas por empresa, top 10 rutas, pisos, métodos de pago y demanda diaria de diciembre.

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
