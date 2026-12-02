<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Direcciones de los microservicios que consume esta aplicación web.
 * Todos corren en el mismo Apache (puerto 80), cada uno en su propia carpeta.
 * (En un despliegue real serían servidores o contenedores distintos.)
 */
class Servicios extends BaseConfig
{
    /** @var array<string, string> */
    public array $urls = [
        'pasajeros' => 'http://127.0.0.1/ms-pasajeros/public/',
        'viajes'    => 'http://127.0.0.1/ms-viajes/public/',
        'pagos'     => 'http://127.0.0.1/ms-pagos/public/',
    ];

    // Segundos de espera antes de dar por caído a un servicio
    public int $timeout = 5;

    // Clave compartida interna entre ms-web y los microservicios API
    public string $apiKey = 'perubus-interno-2026-clave';

    public function __construct()
    {
        parent::__construct();

        $envKey = getenv('PERUBUS_API_KEY');
        if (is_string($envKey) && $envKey !== '') {
            $this->apiKey = $envKey;
        }
    }
}
