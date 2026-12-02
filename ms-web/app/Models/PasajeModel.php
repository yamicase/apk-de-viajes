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
        fecha, hora, bus, monto, pago_id, pago_codigo AS codigo_pago, metodo_pago, estado, fecha_compra, fecha_anulacion,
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
    public function crear(array $pasajero, array $viaje, int $asiento, array $pago, ?float $montoFinal = null): int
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
            'monto'            => $montoFinal ?? $viaje['precio'],
            'pago_id'          => (int) $pago['id'],
            'pago_codigo'      => $pago['codigo'],
            'metodo_pago'      => strtoupper((string) ($pago['metodo_pago'] ?? 'TARJETA')),
        ]);

        return (int) $this->db->insertID();
    }

    public function actualizarAsiento(int $id, int $asiento, string $piso): void
    {
        $this->db->table('pasajes')->where('id', $id)->update([
            'asiento' => $asiento,
            'piso'    => $piso,
        ]);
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

    public function estadisticas(): array
    {
        $res = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(estado = 'ACTIVO') AS activos,
                SUM(estado = 'ANULADO') AS anulados,
                COALESCE(SUM(CASE WHEN estado = 'ACTIVO' THEN monto ELSE 0 END), 0) AS ingresos_activos
            FROM pasajes
        ")->getRowArray() ?? [];

        $pisos = $this->db->query("
            SELECT COALESCE(NULLIF(piso, ''), 'Sin especificar') AS piso, COUNT(*) AS cantidad
            FROM pasajes
            WHERE estado = 'ACTIVO'
            GROUP BY piso
            ORDER BY cantidad DESC
        ")->getResultArray();

        $empresas = $this->db->query("
            SELECT COALESCE(NULLIF(empresa, ''), 'PerúBus') AS empresa,
                   COUNT(*) AS boletos,
                   COALESCE(SUM(monto), 0) AS ingresos
            FROM pasajes
            WHERE estado = 'ACTIVO'
            GROUP BY empresa
            ORDER BY boletos DESC
        ")->getResultArray();

        $rutas = $this->db->query("
            SELECT origen, destino, COUNT(*) AS boletos, COALESCE(SUM(monto), 0) AS ingresos
            FROM pasajes
            WHERE estado = 'ACTIVO'
            GROUP BY origen, destino
            ORDER BY boletos DESC
            LIMIT 10
        ")->getResultArray();

        $diasRaw = $this->db->query("
            SELECT fecha, COUNT(*) AS boletos
            FROM pasajes
            WHERE estado = 'ACTIVO' AND fecha BETWEEN '2026-12-01' AND '2026-12-31'
            GROUP BY fecha
            ORDER BY fecha
        ")->getResultArray();
        $mapaDias = [];
        foreach ($diasRaw as $d) {
            $mapaDias[(string) $d['fecha']] = (int) $d['boletos'];
        }
        $porDiaDic = [];
        for ($dia = 1; $dia <= 31; $dia++) {
            $f           = sprintf('2026-12-%02d', $dia);
            $porDiaDic[] = ['dia' => $dia, 'fecha' => $f, 'boletos' => $mapaDias[$f] ?? 0];
        }

        return [
            'resumen' => [
                'total'            => (int) ($res['total'] ?? 0),
                'activos'          => (int) ($res['activos'] ?? 0),
                'anulados'         => (int) ($res['anulados'] ?? 0),
                'ingresos_activos' => round((float) ($res['ingresos_activos'] ?? 0), 2),
            ],
            'por_piso' => array_map(static fn (array $p) => [
                'piso'     => $p['piso'],
                'cantidad' => (int) $p['cantidad'],
            ], $pisos),
            'por_empresa' => array_map(static fn (array $e) => [
                'empresa'  => $e['empresa'],
                'boletos'  => (int) $e['boletos'],
                'ingresos' => round((float) $e['ingresos'], 2),
            ], $empresas),
            'top_rutas' => array_map(static fn (array $r) => [
                'origen'   => $r['origen'],
                'destino'  => $r['destino'],
                'boletos'  => (int) $r['boletos'],
                'ingresos' => round((float) $r['ingresos'], 2),
            ], $rutas),
            'por_dia_dic' => $porDiaDic,
        ];
    }
}
