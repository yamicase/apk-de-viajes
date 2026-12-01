<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Empresas, rutas, viajes y asientos reservados (base propia: bus_viajes).
 */
class ViajeModel extends Model
{
    protected $table      = 'viajes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private const CAMPOS = "v.id, v.fecha, v.hora, v.bus, v.capacidad, v.asientos_piso1, v.servicio,
        v.terminal_origen, v.terminal_destino, v.precio, v.empresa_id,
        e.nombre AS empresa, e.color AS empresa_color,
        r.id AS ruta_id, r.origen, r.destino, r.duracion_horas,
        DATE_FORMAT(TIMESTAMP(v.fecha, v.hora) + INTERVAL r.duracion_horas HOUR, '%H:%i') AS hora_llegada,
        DATEDIFF(DATE(TIMESTAMP(v.fecha, v.hora) + INTERVAL r.duracion_horas HOUR), v.fecha) AS dias_llegada,
        (SELECT COUNT(*) FROM asientos_reservados a WHERE a.viaje_id = v.id) AS ocupados,
        TIMESTAMPDIFF(MINUTE, NOW(), TIMESTAMP(v.fecha, v.hora)) AS minutos_para_salir";

    public function empresas(): array
    {
        $filas = $this->db->table('empresas')->orderBy('nombre')->get()->getResultArray();

        return array_map(static fn ($e) => [
            'id'            => (int) $e['id'],
            'nombre'        => $e['nombre'],
            'color'         => $e['color'],
            'terminal_lima' => $e['terminal_lima'],
        ], $filas);
    }

    public function rutas(): array
    {
        $filas = $this->db->table('rutas')->orderBy('origen')->orderBy('destino')->get()->getResultArray();

        return array_map(static fn ($r) => [
            'id'             => (int) $r['id'],
            'origen'         => $r['origen'],
            'destino'        => $r['destino'],
            'precio'         => (float) $r['precio'],
            'duracion_horas' => (int) $r['duracion_horas'],
        ], $filas);
    }

    // Viajes que todavía no salieron, con filtros opcionales
    public function listar(?int $rutaId = null, ?string $fecha = null, ?int $empresaId = null, ?string $origen = null, ?string $destino = null): array
    {
        $b = $this->db->table('viajes v')
            ->select(self::CAMPOS, false)
            ->join('rutas r', 'r.id = v.ruta_id')
            ->join('empresas e', 'e.id = v.empresa_id')
            ->where('TIMESTAMP(v.fecha, v.hora) > NOW()', null, false)
            ->orderBy('v.fecha')
            ->orderBy('v.hora');

        if ($rutaId) {
            $b->where('v.ruta_id', $rutaId);
        }
        if ($fecha) {
            $b->where('v.fecha', $fecha);
        }
        if ($empresaId) {
            $b->where('v.empresa_id', $empresaId);
        }
        if ($origen !== null && $origen !== '') {
            $b->like('r.origen', $origen);
        }
        if ($destino !== null && $destino !== '') {
            $b->like('r.destino', $destino);
        }

        return array_map([$this, 'completar'], $b->get()->getResultArray());
    }

    public function buscar(int $id): ?array
    {
        $fila = $this->db->table('viajes v')
            ->select(self::CAMPOS, false)
            ->join('rutas r', 'r.id = v.ruta_id')
            ->join('empresas e', 'e.id = v.empresa_id')
            ->where('v.id', $id)
            ->get()
            ->getRowArray();

        return $fila ? $this->completar($fila) : null;
    }

    public function asientosOcupados(int $viajeId): array
    {
        $filas = $this->db->table('asientos_reservados')
            ->select('asiento')
            ->where('viaje_id', $viajeId)
            ->orderBy('asiento')
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($filas, 'asiento'));
    }

    // Reserva un asiento. La clave primaria (viaje, asiento) impide reservarlo dos veces.
    public function reservar(int $viajeId, int $asiento, string $referencia): bool
    {
        try {
            $this->db->table('asientos_reservados')->insert([
                'viaje_id'   => $viajeId,
                'asiento'    => $asiento,
                'referencia' => $referencia,
            ]);

            return true;
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return false; // asiento ya ocupado
            }

            throw $e;
        }
    }

    public function liberar(int $viajeId, int $asiento): bool
    {
        $this->db->table('asientos_reservados')->where(['viaje_id' => $viajeId, 'asiento' => $asiento])->delete();

        return $this->db->affectedRows() > 0;
    }

    // MySQL devuelve todo como texto: se convierte a números para el JSON
    private function completar(array $v): array
    {
        foreach (['id', 'capacidad', 'asientos_piso1', 'ruta_id', 'empresa_id', 'duracion_horas', 'dias_llegada', 'ocupados', 'minutos_para_salir'] as $campo) {
            $v[$campo] = (int) $v[$campo];
        }
        $v['precio']      = (float) $v['precio'];
        $v['disponibles'] = $v['capacidad'] - $v['ocupados'];

        return $v;
    }
}
