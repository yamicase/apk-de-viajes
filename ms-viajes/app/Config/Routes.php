<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Microservicio VIAJES (API JSON)
$routes->get('/', 'Viajes::estado');

$routes->group('api', static function ($routes) {
    $routes->get('empresas', 'Viajes::empresas');
    $routes->get('rutas', 'Viajes::rutas');
    $routes->get('estadisticas', 'Viajes::estadisticas');
    $routes->get('viajes', 'Viajes::listar');                                    // ?ruta_id=&fecha=
    $routes->get('conexiones', 'Viajes::conexiones');                            // ?origen=&destino=&fecha=&orden=
    $routes->get('viajes/(:num)', 'Viajes::ver/$1');                             // con asientos ocupados
    $routes->post('viajes/(:num)/reservar', 'Viajes::reservar/$1');              // reservar un asiento
    $routes->delete('viajes/(:num)/asientos/(:num)', 'Viajes::liberar/$1/$2');   // liberar un asiento
});
