<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pagos simulados (base propia: bus_pagos).
 * Regla de prueba: el "banco" rechaza las tarjetas cuyo último dígito es 0.
 */
class PagoModel extends Model
{
    protected $table         = 'pagos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['codigo', 'referencia', 'monto', 'tarjeta_ult4', 'titular', 'estado', 'motivo'];

    // Simula la respuesta del banco
    public function autorizar(string $tarjeta): array
    {
        if (substr($tarjeta, -1) === '0') {
            return ['aprobado' => false, 'motivo' => 'Fondos insuficientes'];
        }

        return ['aprobado' => true, 'motivo' => null];
    }

    // Guarda el pago (solo los últimos 4 dígitos de la tarjeta) y lo devuelve
    public function registrar(array $d, string $estado, ?string $motivo = null): array
    {
        $id = $this->insert([
            'codigo'       => 'PG-' . strtoupper(bin2hex(random_bytes(4))),
            'referencia'   => $d['referencia'],
            'monto'        => $d['monto'],
            'tarjeta_ult4' => substr((string) $d['tarjeta'], -4),
            'titular'      => trim($d['titular']),
            'estado'       => $estado,
            'motivo'       => $motivo,
        ], true);

        return $this->find($id);
    }
}
