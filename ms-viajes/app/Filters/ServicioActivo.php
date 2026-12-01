<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Simula la caída del servicio para la demostración:
 * si existe el archivo writable/apagado.flag, responde 503 (Service Unavailable).
 * Se enciende y apaga con SIMULAR-CAIDA.bat.
 */
class ServicioActivo implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_file(WRITEPATH . 'apagado.flag')) {
            return service('response')
                ->setStatusCode(503)
                ->setJSON(['error' => 'Servicio no disponible (apagado para la demostración)']);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
