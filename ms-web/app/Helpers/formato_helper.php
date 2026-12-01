<?php

// Funciones pequeñas para mostrar montos, fechas y horas en las vistas.

if (! function_exists('soles')) {
    function soles($monto): string
    {
        return 'S/ ' . number_format((float) $monto, 2);
    }
}

if (! function_exists('fecha_es')) {
    function fecha_es(string $fecha): string
    {
        return date('d/m/Y', strtotime($fecha));
    }
}

if (! function_exists('hora_corta')) {
    function hora_corta(string $hora): string
    {
        return substr($hora, 0, 5);
    }
}
