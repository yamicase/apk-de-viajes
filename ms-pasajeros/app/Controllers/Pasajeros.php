<?php

namespace App\Controllers;

use App\Models\PasajeroModel;
use CodeIgniter\API\ResponseTrait;

/**
 * MICROSERVICIO PASAJEROS
 *   GET  /api/pasajeros/{dni}  -> 200 pasajero | 404 no registrado
 *   POST /api/pasajeros        -> 201 creado | 409 ya existe | 422 datos no válidos
 *   POST /api/auth/login       -> 200 autenticado | 401 credenciales inválidas | 422
 * Responde siempre JSON. Nunca expone password_hash.
 */
class Pasajeros extends BaseController
{
    use ResponseTrait;

    private PasajeroModel $modelo;

    public function __construct()
    {
        $this->modelo = new PasajeroModel();
    }

    // Raíz: sirve para comprobar que el servicio está vivo
    public function estado()
    {
        return $this->respond([
            'servicio'  => 'pasajeros',
            'estado'    => 'activo',
            'endpoints' => ['GET /api/pasajeros/{dni}', 'POST /api/pasajeros', 'POST /api/auth/login', 'GET /api/estadisticas'],
        ]);
    }

    public function estadisticas()
    {
        return $this->respond([
            'total_pasajeros' => (int) $this->modelo->countAll(),
        ]);
    }

    public function ver(string $dni)
    {
        $pasajero = preg_match('/^\d{8}$/', $dni) ? $this->modelo->find($dni) : null;

        if ($pasajero === null) {
            return $this->respond(['error' => 'Pasajero no registrado'], 404);
        }

        return $this->respond($this->publico($pasajero));
    }

    public function login()
    {
        $datos    = $this->entrada();
        $dni      = trim((string) ($datos['dni'] ?? ''));
        $password = (string) ($datos['password'] ?? '');

        if (! preg_match('/^\d{8}$/', $dni) || $password === '') {
            return $this->respond(['error' => 'Ingresa tu DNI de 8 dígitos y tu contraseña.'], 422);
        }

        $pasajero = $this->modelo->find($dni);
        if ($pasajero === null || ! password_verify($password, (string) ($pasajero['password_hash'] ?? ''))) {
            return $this->respond(['error' => 'DNI o contraseña incorrectos.'], 401);
        }

        return $this->respond($this->publico($pasajero));
    }

    public function crear()
    {
        $datos  = $this->entrada();
        $reglas = [
            'dni' => ['rules' => 'required|exact_length[8]|is_natural', 'errors' => [
                'required' => 'El DNI es obligatorio.', 'exact_length' => 'El DNI debe tener 8 dígitos.',
                'is_natural' => 'El DNI solo admite números.']],
            'nombre' => ['rules' => 'required|min_length[3]|max_length[100]', 'errors' => [
                'required' => 'El nombre es obligatorio.', 'min_length' => 'El nombre es muy corto.',
                'max_length' => 'El nombre es muy largo.']],
            'telefono' => ['rules' => 'required|exact_length[9]|is_natural', 'errors' => [
                'required' => 'El teléfono es obligatorio.', 'exact_length' => 'El teléfono debe tener 9 dígitos.',
                'is_natural' => 'El teléfono solo admite números.']],
            'password' => ['rules' => 'required|min_length[6]|max_length[72]', 'errors' => [
                'required' => 'La contraseña es obligatoria.', 'min_length' => 'La contraseña debe tener al menos 6 caracteres.',
                'max_length' => 'La contraseña es demasiado larga.']],
        ];

        if (! $this->validateData($datos, $reglas)) {
            return $this->respond(['error' => 'Datos no válidos', 'detalles' => $this->validator->getErrors()], 422);
        }

        if ($this->modelo->find($datos['dni']) !== null) {
            return $this->respond(['error' => 'Ese DNI ya está registrado. Inicia sesión con tu contraseña.'], 409);
        }

        $this->modelo->insert([
            'dni'           => $datos['dni'],
            'nombre'        => trim($datos['nombre']),
            'telefono'      => $datos['telefono'],
            'password_hash' => password_hash((string) $datos['password'], PASSWORD_BCRYPT),
        ]);

        return $this->respondCreated($this->publico($this->modelo->find($datos['dni'])));
    }

    private function publico(array $pasajero): array
    {
        unset($pasajero['password_hash']);

        return $pasajero;
    }

    // Lee el cuerpo de la petición (JSON o formulario)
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
