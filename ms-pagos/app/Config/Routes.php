<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Microservicio PAGOS (API JSON)
$routes->get('/', 'Pagos::estado');

$routes->group('api', static function ($routes) {
    $routes->get('estadisticas', 'Pagos::estadisticas');               // métricas globales
    $routes->post('pagos', 'Pagos::crear');                          // cobrar
    $routes->get('pagos/(:num)', 'Pagos::ver/$1');                   // consultar
    $routes->post('pagos/(:num)/reembolsar', 'Pagos::reembolsar/$1'); // devolver el dinero
});
