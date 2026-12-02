<?php

namespace App\Controllers;

use App\Models\ViajeModel;
use CodeIgniter\API\ResponseTrait;

/**
 * MICROSERVICIO VIAJES
 *   GET    /api/rutas
 *   GET    /api/viajes?ruta_id=&fecha=
 *   GET    /api/viajes/{id}                     -> viaje + asientos ocupados
 *   POST   /api/viajes/{id}/reservar            -> 201 | 404 | 409 asiento ocupado o viaje salido | 422
 *   DELETE /api/viajes/{id}/asientos/{asiento}  -> 200 | 404
 */
class Viajes extends BaseController
{
    use ResponseTrait;

    private ViajeModel $modelo;

    public function __construct()
    {
        $this->modelo = new ViajeModel();
    }

    public function estado()
    {
        return $this->respond([
            'servicio'  => 'viajes',
            'estado'    => 'activo',
            'endpoints' => [
                'GET /api/empresas', 'GET /api/rutas', 'GET /api/viajes', 'GET /api/conexiones',
                'GET /api/estadisticas', 'GET /api/viajes/{id}', 'POST /api/viajes/{id}/reservar',
                'DELETE /api/viajes/{id}/asientos/{asiento}',
            ],
        ]);
    }

    public function estadisticas()
    {
        return $this->respond($this->modelo->estadisticas());
    }

    public function empresas()
    {
        return $this->respond($this->modelo->empresas());
    }

    public function rutas()
    {
        return $this->respond($this->modelo->rutas());
    }

    public function listar()
    {
        $ruta    = (int) $this->request->getGet('ruta_id') ?: null;
        $empresa = (int) $this->request->getGet('empresa_id') ?: null;
        $fecha   = (string) $this->request->getGet('fecha');
        $fecha   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;
        $origen  = trim((string) $this->request->getGet('origen')) ?: null;
        $destino = trim((string) $this->request->getGet('destino')) ?: null;

        return $this->respond($this->modelo->listar($ruta, $fecha, $empresa, $origen, $destino));
    }

    public function conexiones()
    {
        $origen  = trim((string) $this->request->getGet('origen'));
        $destino = trim((string) $this->request->getGet('destino'));
        $fecha   = (string) $this->request->getGet('fecha');
        $fecha   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;
        $empresa = (int) $this->request->getGet('empresa_id') ?: null;
        $orden   = (string) $this->request->getGet('orden');
        $orden   = in_array($orden, ['optimo', 'barato', 'rapido'], true) ? $orden : 'optimo';

        if ($origen === '' || $destino === '') {
            return $this->respond(['error' => 'Debes indicar origen y destino.'], 422);
        }

        return $this->respond($this->modelo->conexiones($origen, $destino, $fecha, $orden, $empresa));
    }

    public function ver(int $id)
    {
        $viaje = $this->modelo->buscar($id);
        if ($viaje === null) {
            return $this->respond(['error' => 'Viaje no encontrado'], 404);
        }

        $viaje['asientos_ocupados'] = $this->modelo->asientosOcupados($id);

        return $this->respond($viaje);
    }

    public function reservar(int $id)
    {
        $viaje = $this->modelo->buscar($id);
        if ($viaje === null) {
            return $this->respond(['error' => 'Viaje no encontrado'], 404);
        }
        if ($viaje['minutos_para_salir'] <= 0) {
            return $this->respond(['error' => 'El viaje ya salió'], 409);
        }

        $datos      = $this->entrada();
        $asiento    = (int) ($datos['asiento'] ?? 0);
        $referencia = substr((string) ($datos['referencia'] ?? ''), 0, 40);

        if ($asiento < 1 || $asiento > $viaje['capacidad']) {
            return $this->respond(['error' => 'Asiento fuera de rango (1 a ' . $viaje['capacidad'] . ')'], 422);
        }

        if (! $this->modelo->reservar($id, $asiento, $referencia)) {
            return $this->respond(['error' => "El asiento $asiento ya está ocupado"], 409);
        }

        return $this->respondCreated(['viaje_id' => $id, 'asiento' => $asiento, 'estado' => 'RESERVADO']);
    }

    public function liberar(int $id, int $asiento)
    {
        if (! $this->modelo->liberar($id, $asiento)) {
            return $this->respond(['error' => 'Ese asiento no estaba reservado'], 404);
        }

        return $this->respond(['viaje_id' => $id, 'asiento' => $asiento, 'estado' => 'LIBRE']);
    }

    private function entrada(): array
    {
        $json = null;
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            // cuerpo vacío o JSON inválido
        }

        return is_array($json) ? $json : (array) $this->request->getPost();
    }
}
