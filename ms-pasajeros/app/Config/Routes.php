<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Microservicio PASAJEROS (API JSON)
$routes->get('/', 'Pasajeros::estado');

$routes->group('api', static function ($routes) {
    $routes->post('auth/login', 'Pasajeros::login');            // autenticar DNI + contraseña
    $routes->get('estadisticas', 'Pasajeros::estadisticas');    // métricas globales
    $routes->get('pasajeros/(:segment)', 'Pasajeros::ver/$1');   // consultar por DNI
    $routes->post('pasajeros', 'Pasajeros::crear');              // registrar
});
