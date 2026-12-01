<?php

namespace App\Libraries;

/**
 * Se lanza cuando un microservicio no responde (caído, apagado o error 5xx).
 */
class ServicioNoDisponible extends \RuntimeException
{
    public function __construct(public readonly string $servicio, string $detalle = '')
    {
        parent::__construct("El servicio de $servicio no está disponible en este momento.");

        if ($detalle !== '') {
            log_message('warning', "Servicio $servicio no disponible: $detalle");
        }
    }
}
