<?php

namespace App\Libraries;

use Config\Servicios;
use Config\Services;

/**
 * Cliente HTTP para llamar a los microservicios.
 * Devuelve ['status' => código HTTP, 'data' => cuerpo JSON como arreglo].
 * Si el servicio no responde, lanza ServicioNoDisponible.
 */
class ApiClient
{
    public function llamar(string $servicio, string $metodo, string $ruta, array $json = [], array $query = []): array
    {
        $config = config(Servicios::class);

        $cliente = Services::curlrequest([
            'baseURI'         => $config->urls[$servicio],
            'timeout'         => $config->timeout,
            'connect_timeout' => 2,
            'http_errors'     => false,   // los 4xx/5xx no lanzan excepción: los revisamos nosotros
        ], null, null, false);

        $opciones = [
            'headers' => [
                'Accept'    => 'application/json',
                'X-API-Key' => $config->apiKey,
            ],
        ];
        if ($json !== []) {
            $opciones['json'] = $json;
        }
        if ($query !== []) {
            $opciones['query'] = $query;
        }

        try {
            $respuesta = $cliente->request(strtoupper($metodo), $ruta, $opciones);
        } catch (\Throwable $e) {
            throw new ServicioNoDisponible($servicio, $e->getMessage());   // conexión rechazada, timeout...
        }

        $estado = $respuesta->getStatusCode();
        $datos  = json_decode((string) $respuesta->getBody(), true);

        // Un 5xx o una respuesta que no es JSON significa que el servicio no está funcionando
        if ($estado >= 500 || ! is_array($datos)) {
            throw new ServicioNoDisponible($servicio, "HTTP $estado");
        }

        return ['status' => $estado, 'data' => $datos];
    }

    /**
     * Comprueba la salud de un microservicio en su endpoint raíz y mide latencia.
     */
    public function ping(string $servicio): array
    {
        $config = config(Servicios::class);
        $inicio = hrtime(true);

        try {
            $cliente = Services::curlrequest([
                'baseURI'         => $config->urls[$servicio],
                'timeout'         => 2,
                'connect_timeout' => 1,
                'http_errors'     => false,
            ], null, null, false);

            $resp   = $cliente->request('GET', '', ['headers' => ['Accept' => 'application/json']]);
            $latMs  = (int) round((hrtime(true) - $inicio) / 1_000_000);
            $status = $resp->getStatusCode();
            $data   = json_decode((string) $resp->getBody(), true);
            $ok     = ($status === 200 && is_array($data));

            return [
                'activo'     => $ok,
                'status'     => $status,
                'latencia_ms'=> $latMs,
                'error'      => $ok ? null : ($data['error'] ?? "HTTP {$status}"),
            ];
        } catch (\Throwable $e) {
            $latMs = (int) round((hrtime(true) - $inicio) / 1_000_000);

            return [
                'activo'      => false,
                'status'      => 0,
                'latencia_ms' => $latMs,
                'error'       => 'Sin conexión',
            ];
        }
    }
}
