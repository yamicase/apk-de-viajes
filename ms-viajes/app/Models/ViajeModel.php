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

    private const COORDENADAS = [
        'Lima'        => [-12.0464, -77.0428],
        'Arequipa'    => [-16.4090, -71.5375],
        'Cusco'       => [-13.5319, -71.9675],
        'Trujillo'    => [-8.1116,  -79.0287],
        'Huancayo'    => [-12.0651, -75.2049],
        'Chiclayo'    => [-6.7714,  -79.8409],
        'Piura'       => [-5.1945,  -80.6328],
        'Ica'         => [-14.0678, -75.7286],
        'Ayacucho'    => [-13.1631, -74.2236],
        'Cajamarca'   => [-7.1617,  -78.5128],
        'Huaraz'      => [-9.5278,  -77.5278],
        'Tacna'       => [-18.0146, -70.2536],
        'Pucallpa'    => [-8.3791,  -74.5539],
        'Chimbote'    => [-9.0745,  -78.5936],
        'Caraz'       => [-9.0467,  -77.8108],
        'Sullana'     => [-4.9039,  -80.6853],
        'Tumbes'      => [-3.5669,  -80.4515],
        'Puno'        => [-15.8402, -70.0219],
        'Juliaca'     => [-15.4997, -70.1333],
        'Tarapoto'    => [-6.4825,  -76.3733],
        'Moquegua'    => [-17.1934, -70.9357],
        'Nazca'       => [-14.8310, -74.9380],
        'Chachapoyas' => [-6.2317,  -77.8690],
    ];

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

    /**
     * Calcula combinaciones óptimas con 1 escala cuando no hay ruta directa,
     * priorizando ciudades intermedias alineadas con la ruta geográfica original.
     */
    public function conexiones(
        string $origen,
        string $destino,
        ?string $fecha = null,
        string $orden = 'optimo',
        ?int $empresaId = null
    ): array {
        $rutas         = $this->rutas();
        $ciudadOrigen  = $this->resolverCiudad($origen, $rutas);
        $ciudadDestino = $this->resolverCiudad($destino, $rutas);

        if ($ciudadOrigen === null || $ciudadDestino === null || $ciudadOrigen === $ciudadDestino) {
            return [
                'origen'            => $origen,
                'destino'           => $destino,
                'escalas_evaluadas' => [],
                'conexiones'        => [],
            ];
        }

        $mapaRutas = [];
        $ciudades  = [];
        foreach ($rutas as $r) {
            $mapaRutas[$r['origen']][$r['destino']] = $r;
            $ciudades[$r['origen']]                 = true;
            $ciudades[$r['destino']]                = true;
        }

        $distDirecta = max($this->distanciaKm($ciudadOrigen, $ciudadDestino), 1.0);
        $escalas     = [];

        foreach (array_keys($ciudades) as $esc) {
            if ($esc === $ciudadOrigen || $esc === $ciudadDestino) {
                continue;
            }
            if (empty($mapaRutas[$ciudadOrigen][$esc]) || empty($mapaRutas[$esc][$ciudadDestino])) {
                continue;
            }

            $distTotal = $this->distanciaKm($ciudadOrigen, $esc) + $this->distanciaKm($esc, $ciudadDestino);
            $ratio     = $distTotal / $distDirecta;

            $escalas[] = [
                'ciudad'     => $esc,
                'ratio'      => $ratio,
                'desvio_pct' => max(0, (int) round(($ratio - 1.0) * 100)),
                'ruta1'      => $mapaRutas[$ciudadOrigen][$esc],
                'ruta2'      => $mapaRutas[$esc][$ciudadDestino],
            ];
        }

        if ($escalas === []) {
            return [
                'origen'            => $ciudadOrigen,
                'destino'           => $ciudadDestino,
                'fecha_flexible'    => false,
                'escalas_evaluadas' => [],
                'conexiones'        => [],
            ];
        }

        usort($escalas, static fn (array $a, array $b) => $a['ratio'] <=> $b['ratio']);
        $minRatio    = $escalas[0]['ratio'];
        $limiteRatio = $minRatio <= 1.85 ? min(1.85, $minRatio * 1.35) : ($minRatio * 1.20);
        $escalas     = array_values(array_filter(
            $escalas,
            static fn (array $e) => $e['ratio'] <= $limiteRatio
        ));

        $fechaFlexible = false;
        $pool          = $this->buscarParesEscalas($escalas, $fecha, $fecha, $empresaId, $fecha !== null ? 60 : 25);

        if ($pool === [] && $fecha !== null) {
            $fechaIniFlex = date('Y-m-d', strtotime($fecha . ' -1 day'));
            $fechaFinFlex = date('Y-m-d', strtotime($fecha . ' +2 days'));
            $pool         = $this->buscarParesEscalas($escalas, $fechaIniFlex, $fechaFinFlex, $empresaId, 45);
            if ($pool !== []) {
                $fechaFlexible = true;
            }
        }

        $pool = $this->seleccionarYEtiquetarConexiones($pool, $orden);

        return [
            'origen'            => $ciudadOrigen,
            'destino'           => $ciudadDestino,
            'fecha_flexible'    => $fechaFlexible,
            'escalas_evaluadas' => array_map(static fn (array $e) => $e['ciudad'], $escalas),
            'conexiones'        => $pool,
        ];
    }

    private function buscarParesEscalas(
        array $escalas,
        ?string $fechaInicio,
        ?string $fechaFin,
        ?int $empresaId,
        int $limite1
    ): array {
        $candidatasComodas   = [];
        $candidatasAmpliadas = [];

        foreach ($escalas as $e) {
            $viajes1 = $this->viajesDisponiblesRuta((int) $e['ruta1']['id'], $fechaInicio, $fechaFin, $empresaId, $limite1);
            if ($viajes1 === []) {
                continue;
            }

            $minTs = PHP_INT_MAX;
            $maxTs = 0;
            foreach ($viajes1 as &$v1) {
                $llegadaTs         = strtotime($v1['fecha'] . ' ' . $v1['hora']) + ($v1['duracion_horas'] * 3600);
                $v1['_llegada_ts'] = $llegadaTs;
                $minTs             = min($minTs, $llegadaTs);
                $maxTs             = max($maxTs, $llegadaTs);
            }
            unset($v1);

            $fechaIni2 = date('Y-m-d', $minTs);
            $fechaFin2 = date('Y-m-d', $maxTs + 2 * 86400);
            $viajes2   = $this->viajesDisponiblesRuta((int) $e['ruta2']['id'], $fechaIni2, $fechaFin2, null, 120);
            if ($viajes2 === []) {
                continue;
            }

            foreach ($viajes1 as $v1) {
                $llegada1Ts = $v1['_llegada_ts'];
                unset($v1['_llegada_ts']);

                foreach ($viajes2 as $v2) {
                    $salida2Ts = strtotime($v2['fecha'] . ' ' . $v2['hora']);
                    $esperaMin = (int) round(($salida2Ts - $llegada1Ts) / 60);

                    if ($esperaMin < 45 || $esperaMin > 2160) {
                        continue;
                    }

                    $precioTotal   = round((float) $v1['precio'] + (float) $v2['precio'], 2);
                    $duracionTotal = round((int) $v1['duracion_horas'] + ($esperaMin / 60.0) + (int) $v2['duracion_horas'], 1);

                    $item = [
                        'escala'               => $e['ciudad'],
                        'en_ruta'              => $e['ratio'] <= 1.45,
                        'desvio_pct'           => $e['desvio_pct'],
                        'ratio_geografico'     => round($e['ratio'], 3),
                        'precio_total'         => $precioTotal,
                        'espera_minutos'       => $esperaMin,
                        'duracion_total_horas' => $duracionTotal,
                        'tramo1'               => $v1,
                        'tramo2'               => $v2,
                        'etiquetas'            => [],
                    ];

                    if ($esperaMin <= 720) {
                        $candidatasComodas[] = $item;
                    } else {
                        $candidatasAmpliadas[] = $item;
                    }
                }
            }
        }

        return $candidatasComodas !== [] ? $candidatasComodas : $candidatasAmpliadas;
    }

    private function viajesDisponiblesRuta(
        int $rutaId,
        ?string $fechaInicio,
        ?string $fechaFin,
        ?int $empresaId = null,
        int $limite = 60
    ): array {
        $b = $this->db->table('viajes v')
            ->select(self::CAMPOS, false)
            ->join('rutas r', 'r.id = v.ruta_id')
            ->join('empresas e', 'e.id = v.empresa_id')
            ->where('v.ruta_id', $rutaId)
            ->where('TIMESTAMP(v.fecha, v.hora) > NOW()', null, false)
            ->orderBy('v.fecha')
            ->orderBy('v.hora')
            ->limit($limite);

        if ($fechaInicio !== null) {
            $b->where('v.fecha >=', $fechaInicio);
        }
        if ($fechaFin !== null) {
            $b->where('v.fecha <=', $fechaFin);
        }
        if ($empresaId !== null && $empresaId > 0) {
            $b->where('v.empresa_id', $empresaId);
        }

        $res = array_map([$this, 'completar'], $b->get()->getResultArray());

        return array_values(array_filter($res, static fn (array $v) => $v['disponibles'] > 0));
    }

    private function seleccionarYEtiquetarConexiones(array $pool, string $orden): array
    {
        if ($pool === []) {
            return [];
        }

        $precios    = array_column($pool, 'precio_total');
        $duraciones = array_column($pool, 'duracion_total_horas');
        $ratios     = array_column($pool, 'ratio_geografico');

        $minP = min($precios);
        $maxP = max($precios);
        $minD = min($duraciones);
        $maxD = max($duraciones);
        $minR = min($ratios);
        $maxR = max($ratios);

        foreach ($pool as &$item) {
            $normP = $maxP > $minP ? ($item['precio_total'] - $minP) / ($maxP - $minP) : 0.0;
            $normD = $maxD > $minD ? ($item['duracion_total_horas'] - $minD) / ($maxD - $minD) : 0.0;
            $normR = $maxR > $minR ? ($item['ratio_geografico'] - $minR) / ($maxR - $minR) : 0.0;

            $item['score_optimo'] = round($normP * 0.50 + $normD * 0.40 + $normR * 0.10, 4);
        }
        unset($item);

        usort($pool, static function (array $a, array $b): int {
            $cmp = $a['score_optimo'] <=> $b['score_optimo'];
            return $cmp !== 0 ? $cmp : ($a['precio_total'] <=> $b['precio_total']);
        });

        // Máximo 2 combinaciones por el mismo bus del tramo 1 para dar variedad real
        $seleccion = [];
        $porTramo1 = [];
        foreach ($pool as $item) {
            $t1Id = $item['tramo1']['id'];
            if (($porTramo1[$t1Id] ?? 0) >= 2) {
                continue;
            }
            $porTramo1[$t1Id] = ($porTramo1[$t1Id] ?? 0) + 1;
            $seleccion[]      = $item;
            if (count($seleccion) >= 12) {
                break;
            }
        }

        // Identificar mejores por criterio dentro de la selección
        $idxRec    = 0;
        $idxBarato = 0;
        $idxRapido = 0;
        foreach ($seleccion as $i => $item) {
            if ($item['score_optimo'] < $seleccion[$idxRec]['score_optimo']) {
                $idxRec = $i;
            }
            if ($item['precio_total'] < $seleccion[$idxBarato]['precio_total']) {
                $idxBarato = $i;
            }
            if ($item['duracion_total_horas'] < $seleccion[$idxRapido]['duracion_total_horas']) {
                $idxRapido = $i;
            }
        }
        $seleccion[$idxRec]['etiquetas'][]    = 'Recomendada';
        $seleccion[$idxBarato]['etiquetas'][] = 'Más barata';
        $seleccion[$idxRapido]['etiquetas'][] = 'Más rápida';

        usort($seleccion, static function (array $a, array $b) use ($orden): int {
            if ($orden === 'barato') {
                return ($a['precio_total'] <=> $b['precio_total']) ?: ($a['duracion_total_horas'] <=> $b['duracion_total_horas']);
            }
            if ($orden === 'rapido') {
                return ($a['duracion_total_horas'] <=> $b['duracion_total_horas']) ?: ($a['precio_total'] <=> $b['precio_total']);
            }

            return ($a['score_optimo'] <=> $b['score_optimo']) ?: ($a['precio_total'] <=> $b['precio_total']);
        });

        return $seleccion;
    }

    private function resolverCiudad(string $texto, array $rutas): ?string
    {
        $needle = $this->normalizarTexto($texto);
        if ($needle === '') {
            return null;
        }

        $ciudades = [];
        foreach ($rutas as $r) {
            $ciudades[$r['origen']]  = true;
            $ciudades[$r['destino']] = true;
        }

        foreach (array_keys($ciudades) as $c) {
            if ($this->normalizarTexto($c) === $needle) {
                return $c;
            }
        }
        foreach (array_keys($ciudades) as $c) {
            if (str_contains($this->normalizarTexto($c), $needle)) {
                return $c;
            }
        }

        return null;
    }

    private function normalizarTexto(string $texto): string
    {
        $limpio = mb_strtolower(trim($texto), 'UTF-8');

        return strtr($limpio, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
    }

    private function distanciaKm(string $a, string $b): float
    {
        if (! isset(self::COORDENADAS[$a], self::COORDENADAS[$b])) {
            return 500.0;
        }
        [$lat1, $lon1] = self::COORDENADAS[$a];
        [$lat2, $lon2] = self::COORDENADAS[$b];

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $sinA = sin($dLat / 2);
        $sinB = sin($dLon / 2);
        $h    = $sinA * $sinA + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * $sinB * $sinB;

        return 2.0 * 6371.0 * asin(min(1.0, sqrt($h)));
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

    public function estadisticas(): array
    {
        $emp   = (int) ($this->db->query('SELECT COUNT(*) AS c FROM empresas')->getRowArray()['c'] ?? 0);
        $rutas = (int) ($this->db->query('SELECT COUNT(*) AS c FROM rutas')->getRowArray()['c'] ?? 0);
        $vRow  = $this->db->query('SELECT COUNT(*) AS salidas, COALESCE(SUM(capacidad), 0) AS capacidad_total FROM viajes')->getRowArray() ?? [];
        $res   = (int) ($this->db->query('SELECT COUNT(*) AS c FROM asientos_reservados')->getRowArray()['c'] ?? 0);
        $cap   = (int) ($vRow['capacidad_total'] ?? 0);

        return [
            'empresas'          => $emp,
            'rutas'             => $rutas,
            'salidas'           => (int) ($vRow['salidas'] ?? 0),
            'capacidad_total'   => $cap,
            'asientos_ocupados' => $res,
            'ocupacion_pct'     => $cap > 0 ? round(($res / $cap) * 100, 1) : 0.0,
        ];
    }
}
