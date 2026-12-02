<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pagos simulados (base propia: bus_pagos).
 * Soporta TARJETA, YAPE y PLIN.
 * Regla de prueba: tarjeta terminada en 0 o código Yape/Plin 000000 se rechaza.
 */
class PagoModel extends Model
{
    protected $table         = 'pagos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['codigo', 'referencia', 'monto', 'metodo_pago', 'tarjeta_ult4', 'titular', 'estado', 'motivo'];

    // Simula la respuesta del banco o billetera digital
    public function autorizar(string $metodo, string $numero, string $codigoAprobacion = ''): array
    {
        if ($metodo === 'TARJETA' && substr($numero, -1) === '0') {
            return ['aprobado' => false, 'motivo' => 'Fondos insuficientes'];
        }
        if (($metodo === 'YAPE' || $metodo === 'PLIN') && $codigoAprobacion === '000000') {
            return ['aprobado' => false, 'motivo' => 'Código de aprobación inválido o expirado'];
        }

        return ['aprobado' => true, 'motivo' => null];
    }

    // Guarda el pago (solo los últimos 4 dígitos de tarjeta o celular) y lo devuelve
    public function registrar(array $d, string $estado, ?string $motivo = null): array
    {
        $metodo = strtoupper(trim((string) ($d['metodo_pago'] ?? 'TARJETA')));
        $numero = $metodo === 'TARJETA'
            ? (string) ($d['tarjeta'] ?? '')
            : (string) ($d['celular'] ?? '');
        $digitos = preg_replace('/\D/', '', $numero);

        $id = $this->insert([
            'codigo'       => 'PG-' . strtoupper(bin2hex(random_bytes(4))),
            'referencia'   => $d['referencia'],
            'monto'        => $d['monto'],
            'metodo_pago'  => $metodo,
            'tarjeta_ult4' => str_pad(substr($digitos, -4), 4, '0', STR_PAD_LEFT),
            'titular'      => trim($d['titular']),
            'estado'       => $estado,
            'motivo'       => $motivo,
        ], true);

        return $this->find($id);
    }

    public function estadisticas(): array
    {
        $res = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(estado = 'APROBADO') AS aprobados,
                SUM(estado = 'RECHAZADO') AS rechazados,
                SUM(estado = 'REEMBOLSADO') AS reembolsados,
                COALESCE(SUM(CASE WHEN estado = 'APROBADO' THEN monto ELSE 0 END), 0) AS monto_aprobado
            FROM pagos
        ")->getRowArray() ?? [];

        $metodos = $this->db->query("
            SELECT metodo_pago, COUNT(*) AS cantidad,
                   COALESCE(SUM(CASE WHEN estado = 'APROBADO' THEN monto ELSE 0 END), 0) AS monto
            FROM pagos
            GROUP BY metodo_pago
            ORDER BY cantidad DESC
        ")->getResultArray();

        return [
            'total'          => (int) ($res['total'] ?? 0),
            'aprobados'      => (int) ($res['aprobados'] ?? 0),
            'rechazados'     => (int) ($res['rechazados'] ?? 0),
            'reembolsados'   => (int) ($res['reembolsados'] ?? 0),
            'monto_aprobado' => round((float) ($res['monto_aprobado'] ?? 0), 2),
            'por_metodo'     => array_map(static fn (array $m) => [
                'metodo'   => $m['metodo_pago'],
                'cantidad' => (int) $m['cantidad'],
                'monto'    => round((float) $m['monto'], 2),
            ], $metodos),
        ];
    }
}
