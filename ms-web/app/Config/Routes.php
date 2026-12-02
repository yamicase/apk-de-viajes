<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Pasajes::index');
$routes->get('viajes', 'Pasajes::viajes');
$routes->get('dashboard', 'Pasajes::dashboard');

$routes->get('login', 'Pasajes::loginForm');
$routes->post('login', 'Pasajes::login');
$routes->post('logout', 'Pasajes::logout');

$routes->get('registro', 'Pasajes::registroForm');
$routes->post('registro', 'Pasajes::registrar');

$routes->get('mi-panel', 'Pasajes::panel');
$routes->get('pasajero/(:segment)', 'Pasajes::panel/$1');

$routes->get('comprar/(:num)', 'Pasajes::asientos/$1');
$routes->get('comprar/(:segment)/(:num)', 'Pasajes::asientosLegacy/$1/$2');
$routes->post('comprar/confirmar', 'Pasajes::confirmar');

$routes->get('boleto/(:num)', 'Pasajes::boleto/$1');
$routes->get('pasaje/cambiar-asiento/(:num)', 'Pasajes::cambiarAsientoForm/$1');
$routes->post('pasaje/cambiar-asiento/(:num)', 'Pasajes::cambiarAsiento/$1');
$routes->post('pasaje/anular/(:num)', 'Pasajes::anular/$1');
