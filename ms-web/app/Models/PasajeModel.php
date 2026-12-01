<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pasajes vendidos, guardados en la base propia de la web (bus_web).
 * Cada pasaje guarda una copia (snapshot) de los datos del viaje y del pasajero,
 * porque esos datos pertenecen a otros servicios.
 */
class PasajeModel extends Model
{
    protected $table      = 'pasajes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private const CAMPOS = "id, dni, pasajero_nombre AS nombre, viaje_id, asiento, piso,
        empresa, servicio, origen, destino, terminal_origen, terminal_destino,
        fecha, hora, bus, monto, pago_id, pago_codigo AS codigo_pago, estado, fecha_compra, fecha_anulacion,
        TIMESTAMPDIFF(MINUTE, NOW(), TIMESTAMP(fecha, hora)) AS minutos_para_salir";

    public function porPasajero(string $dni): array
    {
        $filas = $this->db->table('pasajes')
            ->select(self::CAMPOS, false)
            ->where('dni', $dni)
            ->orderBy('fecha', 'DESC')
            ->orderBy('hora', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'entero'], $filas);
    }

    public function detalle(int $id): ?array
    {
        $fila = $this->db->table('pasajes')->select(self::CAMPOS, false)->where('id', $id)->get()->getRowArray();

        return $fila ? $this->entero($fila) : null;
    }

    public function activoEnViaje(string $dni, int $viajeId): bool
    {
        return $this->db->table('pasajes')
            ->where(['dni' => $dni, 'viaje_id' => $viajeId, 'ocupa' => 1])
            ->countAllResults() > 0;
    }

    // Guarda el pasaje ya pagado y devuelve su id
    public function crear(array $pasajero, array $viaje, int $asiento, array $pago): int
    {
        $piso1 = (int) ($viaje['asientos_piso1'] ?? 0);
        $piso  = ($piso1 > 0 && $asiento > $piso1) ? '2do Piso' : '1er Piso';

        $this->db->table('pasajes')->insert([
            'dni'              => $pasajero['dni'],
            'pasajero_nombre'  => $pasajero['nombre'],
            'viaje_id'         => (int) $viaje['id'],
            'asiento'          => $asiento,
            'piso'             => $piso,
            'empresa'          => $viaje['empresa'] ?? '',
            'servicio'         => $viaje['servicio'] ?? '',
            'origen'           => $viaje['origen'],
            'destino'          => $viaje['destino'],
            'terminal_origen'  => $viaje['terminal_origen'] ?? '',
            'terminal_destino' => $viaje['terminal_destino'] ?? '',
            'fecha'            => $viaje['fecha'],
            'hora'             => $viaje['hora'],
            'bus'              => $viaje['bus'],
            'monto'            => $viaje['precio'],
            'pago_id'          => (int) $pago['id'],
            'pago_codigo'      => $pago['codigo'],
        ]);

        return (int) $this->db->insertID();
    }

    public function marcarAnulado(int $id): void
    {
        $this->db->table('pasajes')->where('id', $id)
            ->set('estado', 'ANULADO')
            ->set('ocupa', null)
            ->set('fecha_anulacion', 'NOW()', false)
            ->update();
    }

    private function entero(array $f): array
    {
        $f['minutos_para_salir'] = (int) $f['minutos_para_salir'];

        return $f;
    }
}
