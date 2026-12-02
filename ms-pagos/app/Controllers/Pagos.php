<?php

namespace App\Controllers;

use App\Models\PagoModel;
use CodeIgniter\API\ResponseTrait;

/**
 * MICROSERVICIO PAGOS
 *   POST /api/pagos                   -> 201 aprobado | 402 rechazado | 422 datos no válidos
 *   GET  /api/pagos/{id}              -> 200 | 404
 *   POST /api/pagos/{id}/reembolsar   -> 200 | 404 | 409
 */
class Pagos extends BaseController
{
    use ResponseTrait;

    private PagoModel $modelo;

    public function __construct()
    {
        $this->modelo = new PagoModel();
    }

    public function estado()
    {
        return $this->respond([
            'servicio'  => 'pagos',
            'estado'    => 'activo',
            'endpoints' => ['POST /api/pagos', 'GET /api/pagos/{id}', 'POST /api/pagos/{id}/reembolsar', 'GET /api/estadisticas'],
        ]);
    }

    public function estadisticas()
    {
        return $this->respond($this->modelo->estadisticas());
    }

    public function crear()
    {
        $datos  = $this->entrada();
        $metodo = strtoupper(trim((string) ($datos['metodo_pago'] ?? 'TARJETA')));

        if (! in_array($metodo, ['TARJETA', 'YAPE', 'PLIN'], true)) {
            return $this->respond(['error' => 'Método de pago no válido (usa TARJETA, YAPE o PLIN).'], 422);
        }

        $reglas = [
            'monto' => ['rules' => 'required|numeric|greater_than[0]', 'errors' => [
                'required' => 'El monto es obligatorio.', 'numeric' => 'El monto debe ser un número.',
                'greater_than' => 'El monto debe ser mayor que cero.']],
            'titular' => ['rules' => 'required|min_length[3]|max_length[100]', 'errors' => [
                'required' => 'El titular es obligatorio.', 'min_length' => 'El nombre del titular es muy corto.',
                'max_length' => 'El nombre del titular es muy largo.']],
            'referencia' => ['rules' => 'required|max_length[40]', 'errors' => [
                'required' => 'La referencia es obligatoria.', 'max_length' => 'La referencia es muy larga.']],
        ];

        if ($metodo === 'TARJETA') {
            $reglas['tarjeta'] = ['rules' => 'required|exact_length[16]|is_natural', 'errors' => [
                'required' => 'La tarjeta es obligatoria.', 'exact_length' => 'La tarjeta debe tener 16 dígitos.',
                'is_natural' => 'La tarjeta solo admite números.']];
        } else {
            $reglas['celular'] = ['rules' => 'required|regex_match[/^9\d{8}$/]', 'errors' => [
                'required' => 'El celular es obligatorio.', 'regex_match' => 'El celular debe tener 9 dígitos y empezar con 9.']];
            $reglas['codigo_aprobacion'] = ['rules' => 'required|exact_length[6]|is_natural', 'errors' => [
                'required' => 'El código de aprobación es obligatorio.', 'exact_length' => 'El código debe tener 6 dígitos.',
                'is_natural' => 'El código solo admite números.']];
        }

        if (! $this->validateData($datos, $reglas)) {
            return $this->respond(['error' => 'Datos no válidos', 'detalles' => $this->validator->getErrors()], 422);
        }

        $datos['metodo_pago'] = $metodo;
        $numero               = $metodo === 'TARJETA' ? (string) $datos['tarjeta'] : (string) $datos['celular'];
        $codigoAprob          = (string) ($datos['codigo_aprobacion'] ?? '');
        $auth                 = $this->modelo->autorizar($metodo, $numero, $codigoAprob);

        if (! $auth['aprobado']) {
            $pago = $this->modelo->registrar($datos, 'RECHAZADO', $auth['motivo']);

            // 402 Payment Required: el cobro no se pudo realizar
            return $this->respond([
                'id' => (int) $pago['id'], 'codigo' => $pago['codigo'], 'metodo_pago' => $pago['metodo_pago'],
                'estado' => 'RECHAZADO', 'motivo' => $auth['motivo'],
            ], 402);
        }

        $pago = $this->modelo->registrar($datos, 'APROBADO');

        return $this->respondCreated([
            'id' => (int) $pago['id'], 'codigo' => $pago['codigo'], 'metodo_pago' => $pago['metodo_pago'],
            'estado' => 'APROBADO', 'monto' => (float) $pago['monto'],
        ]);
    }

    public function ver(int $id)
    {
        $pago = $this->modelo->find($id);
        if ($pago === null) {
            return $this->respond(['error' => 'Pago no encontrado'], 404);
        }

        return $this->respond($pago);
    }

    public function reembolsar(int $id)
    {
        $pago = $this->modelo->find($id);
        if ($pago === null) {
            return $this->respond(['error' => 'Pago no encontrado'], 404);
        }
        if ($pago['estado'] !== 'APROBADO') {
            return $this->respond(['error' => 'Solo se reembolsan pagos aprobados (estado actual: ' . $pago['estado'] . ')'], 409);
        }

        $this->modelo->update($id, ['estado' => 'REEMBOLSADO']);

        return $this->respond(['id' => $id, 'codigo' => $pago['codigo'], 'estado' => 'REEMBOLSADO']);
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
