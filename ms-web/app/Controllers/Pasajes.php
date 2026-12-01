<?php

namespace App\Controllers;

use App\Libraries\ApiClient;
use App\Libraries\ServicioNoDisponible;
use App\Models\PasajeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Controlador de la WEB (versión microservicios con autenticación por sesión).
 * Las credenciales se validan en el microservicio Pasajeros; la web guarda la sesión
 * y nunca permite operar sobre el DNI de otro usuario.
 */
class Pasajes extends BaseController
{
    private ApiClient $api;
    private PasajeModel $pasajes;

    public function __construct()
    {
        $this->api     = new ApiClient();
        $this->pasajes = new PasajeModel();
    }

    // Pantalla inicial
    public function index()
    {
        $rutas = $empresas = [];
        try {
            $rutas    = $this->api->llamar('viajes', 'GET', 'api/rutas')['data'];
            $empresas = $this->api->llamar('viajes', 'GET', 'api/empresas')['data'];
        } catch (ServicioNoDisponible $e) {
            // La portada sigue operativa aunque el servicio Viajes esté temporalmente caído
        }

        $ciudades = $this->ciudadesDesdeRutas($rutas);

        return view('pasajes/index', [
            'usuario'  => $this->usuarioActual(),
            'rutas'    => $rutas,
            'empresas' => $empresas,
            'origenes' => $ciudades['origenes'],
            'destinos' => $ciudades['destinos'],
        ]);
    }

    // Formulario de inicio de sesión
    public function loginForm()
    {
        if ($this->usuarioActual() !== null) {
            return redirect()->to(base_url('mi-panel'));
        }

        return view('pasajes/login', ['old' => []]);
    }

    // Valida DNI + contraseña contra el servicio Pasajeros y crea sesión
    public function login()
    {
        $dni      = trim((string) $this->request->getPost('dni'));
        $password = (string) $this->request->getPost('password');

        if (! preg_match('/^\d{8}$/', $dni) || $password === '') {
            return view('pasajes/login', [
                'error' => 'Ingresa tu DNI de 8 dígitos y tu contraseña.',
                'old'   => ['dni' => $dni],
            ]);
        }

        try {
            $r = $this->api->llamar('pasajeros', 'POST', 'api/auth/login', [
                'dni' => $dni, 'password' => $password,
            ]);
        } catch (ServicioNoDisponible $e) {
            return redirect()->to(base_url('login'))->with('error', $e->getMessage());
        }

        if ($r['status'] !== 200) {
            return view('pasajes/login', [
                'error' => $r['data']['error'] ?? 'DNI o contraseña incorrectos.',
                'old'   => ['dni' => $dni],
            ]);
        }

        session()->regenerate();
        session()->set('usuario', $r['data']);

        return redirect()->to(base_url('mi-panel'))->with('ok', 'Bienvenido, ' . $r['data']['nombre'] . '.');
    }

    // Cierra la sesión actual
    public function logout()
    {
        session()->remove('usuario');
        session()->destroy();

        return redirect()->to(base_url())->with('ok', 'Sesión cerrada correctamente.');
    }

    // Formulario de registro de nuevo pasajero
    public function registroForm()
    {
        if ($this->usuarioActual() !== null) {
            return redirect()->to(base_url('mi-panel'));
        }

        return view('pasajes/registrar', ['errores' => [], 'old' => []]);
    }

    // Crea cuenta en el servicio Pasajeros (con bcrypt) e inicia sesión automáticamente
    public function registrar()
    {
        $dni             = trim((string) $this->request->getPost('dni'));
        $nombre          = mb_scrub(trim((string) $this->request->getPost('nombre')));
        $telefono        = trim((string) $this->request->getPost('telefono'));
        $password        = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');
        $oldSeguro       = ['dni' => $dni, 'nombre' => $nombre, 'telefono' => $telefono];

        if ($password !== $passwordConfirm) {
            return view('pasajes/registrar', [
                'errores' => ['Las contraseñas no coinciden.'],
                'old'     => $oldSeguro,
            ]);
        }

        try {
            $r = $this->api->llamar('pasajeros', 'POST', 'api/pasajeros', [
                'dni' => $dni, 'nombre' => $nombre, 'telefono' => $telefono, 'password' => $password,
            ]);
        } catch (ServicioNoDisponible $e) {
            return redirect()->to(base_url('registro'))->with('error', $e->getMessage());
        }

        if (in_array($r['status'], [409, 422], true)) {
            return view('pasajes/registrar', [
                'errores' => $r['data']['detalles'] ?? [$r['data']['error'] ?? 'Datos no válidos.'],
                'old'     => $oldSeguro,
            ]);
        }
        if ($r['status'] !== 201) {
            return redirect()->to(base_url('registro'))->with('error', 'No se pudo registrar al pasajero.');
        }

        session()->regenerate();
        session()->set('usuario', $r['data']);

        return redirect()->to(base_url('mi-panel'))->with('ok', 'Cuenta creada correctamente. ¡Bienvenido, ' . $r['data']['nombre'] . '!');
    }

    // Panel del pasajero autenticado (protege contra acceso a otros DNIs)
    public function panel(?string $dniParam = null)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $usuario = $this->usuarioActual();
        if ($dniParam !== null && $dniParam !== $usuario['dni']) {
            return redirect()->to(base_url('mi-panel'))->with('error', 'Solo puedes ver tu propio panel de pasajero.');
        }

        try {
            $pasajero = $this->pasajero($usuario['dni']) ?? $usuario;
            session()->set('usuario', $pasajero);
        } catch (ServicioNoDisponible $e) {
            $pasajero = $usuario;
        }

        $todos = $this->pasajes->porPasajero($usuario['dni']);

        return view('pasajes/panel', [
            'pasajero'  => $pasajero,
            'activos'   => array_values(array_filter($todos, fn ($p) => $p['estado'] === 'ACTIVO')),
            'historial' => array_values(array_filter($todos, fn ($p) => $p['estado'] === 'ANULADO')),
        ]);
    }

    // Lista pública de viajes (con filtros, paginación y sesión opcional para comprar)
    public function viajes()
    {
        $ruta    = (int) $this->request->getGet('ruta') ?: null;
        $empresa = (int) $this->request->getGet('empresa') ?: null;
        $origen  = trim((string) $this->request->getGet('origen')) ?: null;
        $destino = trim((string) $this->request->getGet('destino')) ?: null;
        $fecha   = (string) $this->request->getGet('fecha');
        $fecha   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;

        $error  = null;
        $viajes = $rutas = $empresas = [];

        try {
            $rutas    = $this->api->llamar('viajes', 'GET', 'api/rutas')['data'];
            $empresas = $this->api->llamar('viajes', 'GET', 'api/empresas')['data'];
            $viajes   = $this->api->llamar('viajes', 'GET', 'api/viajes', [], array_filter([
                'ruta_id' => $ruta, 'empresa_id' => $empresa, 'origen' => $origen, 'destino' => $destino, 'fecha' => $fecha,
            ]))['data'];
        } catch (ServicioNoDisponible $e) {
            $error = $e->getMessage();
        }

        $ciudades  = $this->ciudadesDesdeRutas($rutas);
        $pagina    = max(1, (int) $this->request->getGet('pagina'));
        $porPagina = 20;
        $total     = count($viajes);
        $totalPag  = max(1, (int) ceil($total / $porPagina));
        $pagina    = min($pagina, $totalPag);
        $viajesPag = array_slice($viajes, ($pagina - 1) * $porPagina, $porPagina);

        return view('pasajes/viajes', [
            'pasajero'   => $this->usuarioActual(),
            'viajes'     => $viajesPag,
            'rutas'      => $rutas,
            'empresas'   => $empresas,
            'origenes'   => $ciudades['origenes'],
            'destinos'   => $ciudades['destinos'],
            'filtro'     => ['ruta' => $ruta, 'origen' => $origen, 'destino' => $destino, 'empresa' => $empresa, 'fecha' => $fecha],
            'paginacion' => ['pagina' => $pagina, 'totalPaginas' => $totalPag, 'total' => $total, 'porPagina' => $porPagina],
            'error'      => $error,
        ]);
    }

    // Mapa de asientos + datos de pago (requiere sesión)
    public function asientos(int $viajeId)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $pasajero = $this->usuarioActual();

        try {
            $viaje = $this->viaje($viajeId);
        } catch (ServicioNoDisponible $e) {
            return redirect()->to(base_url('viajes'))->with('error', $e->getMessage());
        }

        if ($viaje === null || $viaje['minutos_para_salir'] <= 0) {
            return redirect()->to(base_url('viajes'))->with('error', 'Ese viaje no está disponible.');
        }
        if ($this->pasajes->activoEnViaje($pasajero['dni'], $viajeId)) {
            return redirect()->to(base_url('mi-panel'))->with('error', 'Ya tienes un pasaje activo en ese viaje.');
        }

        return $this->pintarAsientos($pasajero, $viaje);
    }

    // Compatibilidad con URL antigua /comprar/{dni}/{viajeId}: bloquea acceso a otro DNI
    public function asientosLegacy(string $dniParam, int $viajeId)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $usuario = $this->usuarioActual();
        if ($dniParam !== $usuario['dni']) {
            return redirect()->to(base_url('mi-panel'))->with('error', 'No puedes comprar pasajes a nombre de otro DNI.');
        }

        return $this->asientos($viajeId);
    }

    // Botón "Pagar": siempre compra para el usuario autenticado en sesión
    public function confirmar()
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $pasajero = $this->usuarioActual();
        $dni      = $pasajero['dni'];
        $viajeId  = (int) $this->request->getPost('viaje_id');
        $asiento  = (int) $this->request->getPost('asiento');
        $tarjeta  = preg_replace('/\D/', '', (string) $this->request->getPost('tarjeta'));
        $titular  = mb_scrub(trim((string) $this->request->getPost('titular')));

        try {
            $viaje = $this->viaje($viajeId);
        } catch (ServicioNoDisponible $e) {
            return redirect()->to(base_url('viajes'))->with('error', $e->getMessage());
        }
        if ($viaje === null) {
            return redirect()->to(base_url('viajes'))->with('error', 'Datos de compra no válidos.');
        }

        $error = null;
        if ($viaje['minutos_para_salir'] <= 0) {
            $error = 'Ese viaje ya salió.';
        } elseif ($asiento < 1 || $asiento > (int) $viaje['capacidad']) {
            $error = 'Elige un asiento del mapa.';
        } elseif (strlen($titular) < 3) {
            $error = 'Escribe el nombre del titular de la tarjeta.';
        } elseif (strlen($tarjeta) !== 16) {
            $error = 'La tarjeta debe tener 16 dígitos.';
        } elseif ($this->pasajes->activoEnViaje($dni, $viajeId)) {
            $error = 'Ya tienes un pasaje activo en este viaje.';
        }

        if ($error === null) {
            $r = $this->comprar($pasajero, $viaje, $asiento, $tarjeta, $titular);
            if ($r['ok']) {
                return redirect()->to(base_url('boleto/' . $r['id']))->with('ok', 'Compra realizada. ¡Buen viaje!');
            }
            $error = $r['error'];

            try {
                $viaje = $this->viaje($viajeId) ?? $viaje;
            } catch (ServicioNoDisponible $e) {
                // se muestra el mapa anterior
            }
        }

        return $this->pintarAsientos($pasajero, $viaje, $error, ['asiento' => $asiento, 'titular' => $titular]);
    }

    // Boleto imprimible (solo visible para el dueño autenticado)
    public function boleto(int $id)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $pasaje = $this->pasajes->detalle($id);
        if ($pasaje === null) {
            throw PageNotFoundException::forPageNotFound('Boleto no encontrado.');
        }

        $usuario = $this->usuarioActual();
        if ($pasaje['dni'] !== $usuario['dni']) {
            return redirect()->to(base_url('mi-panel'))->with('error', 'No tienes permiso para ver este boleto.');
        }

        return view('pasajes/boleto', ['pasaje' => $pasaje]);
    }

    // Botón "Anular" (solo permite anular pasajes del usuario en sesión)
    public function anular(int $id)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $dni     = $this->usuarioActual()['dni'];
        $destino = redirect()->to(base_url('mi-panel'));
        $p       = $this->pasajes->detalle($id);

        if ($p === null || $p['dni'] !== $dni) {
            return $destino->with('error', 'No se encontró el pasaje en tu cuenta.');
        }
        if ($p['estado'] !== 'ACTIVO') {
            return $destino->with('error', 'Ese pasaje ya estaba anulado.');
        }
        if ($p['minutos_para_salir'] < 120) {
            return $destino->with('error', 'No se puede anular: el bus sale en menos de 2 horas.');
        }

        try {
            $r = $this->api->llamar('pagos', 'POST', 'api/pagos/' . (int) $p['pago_id'] . '/reembolsar');
        } catch (ServicioNoDisponible $e) {
            return $destino->with('error', 'No se pudo anular: ' . $e->getMessage() . ' No se hizo ningún cambio.');
        }
        if ($r['status'] !== 200) {
            return $destino->with('error', 'No se pudo reembolsar el pago: ' . ($r['data']['error'] ?? 'error desconocido'));
        }

        $this->pasajes->marcarAnulado($id);

        $aviso = null;
        try {
            $this->api->llamar('viajes', 'DELETE', 'api/viajes/' . (int) $p['viaje_id'] . '/asientos/' . (int) $p['asiento']);
        } catch (ServicioNoDisponible $e) {
            $aviso = 'El pasaje se anuló y el pago se reembolsó, pero el servicio de viajes no respondió: el asiento seguirá ocupado hasta que se libere manualmente.';
        }

        $destino = $destino->with('ok', 'Pasaje anulado y pago reembolsado.' . ($aviso === null ? ' El asiento quedó libre.' : ''));

        return $aviso === null ? $destino : $destino->with('error', $aviso);
    }

    private function usuarioActual(): ?array
    {
        $u = session('usuario');

        return is_array($u) && ! empty($u['dni']) ? $u : null;
    }

    private function requerirSesion()
    {
        if ($this->usuarioActual() === null) {
            return redirect()->to(base_url('login'))
                ->with('error', 'Debes iniciar sesión con tu DNI y contraseña para continuar.');
        }

        return null;
    }

    /**
     * Compra en 3 pasos entre servicios con compensación.
     */
    private function comprar(array $pasajero, array $viaje, int $asiento, string $tarjeta, string $titular): array
    {
        $referencia = $pasajero['dni'] . '-V' . $viaje['id'] . '-A' . $asiento;

        try {
            $reserva = $this->api->llamar('viajes', 'POST', 'api/viajes/' . (int) $viaje['id'] . '/reservar', [
                'asiento' => $asiento, 'referencia' => $referencia,
            ]);
            if ($reserva['status'] === 409) {
                return ['ok' => false, 'error' => "El asiento $asiento acaba de ser ocupado por otro pasajero. Elige otro."];
            }
            if ($reserva['status'] !== 201) {
                return ['ok' => false, 'error' => $reserva['data']['error'] ?? 'No se pudo reservar el asiento.'];
            }
        } catch (ServicioNoDisponible $e) {
            return ['ok' => false, 'error' => $e->getMessage() . ' Inténtalo más tarde.'];
        }

        try {
            $pago = $this->api->llamar('pagos', 'POST', 'api/pagos', [
                'monto' => (float) $viaje['precio'], 'tarjeta' => $tarjeta,
                'titular' => $titular, 'referencia' => $referencia,
            ]);
        } catch (ServicioNoDisponible $e) {
            $this->liberar($viaje, $asiento);

            return ['ok' => false, 'error' => $e->getMessage() . ' No se hizo ningún cobro y el asiento quedó libre. Inténtalo más tarde.'];
        }

        if ($pago['status'] !== 201) {
            $this->liberar($viaje, $asiento);

            return ['ok' => false, 'error' => $pago['status'] === 402
                ? 'Pago rechazado: ' . ($pago['data']['motivo'] ?? 'tarjeta no aprobada') . '. No se realizó ningún cobro.'
                : ($pago['data']['error'] ?? 'No se pudo procesar el pago.')];
        }

        try {
            $id = $this->pasajes->crear($pasajero, $viaje, $asiento, $pago['data']);
        } catch (\Throwable $e) {
            try {
                $this->api->llamar('pagos', 'POST', 'api/pagos/' . (int) $pago['data']['id'] . '/reembolsar');
            } catch (ServicioNoDisponible $x) {
                log_message('error', 'No se pudo reembolsar el pago ' . $pago['data']['id']);
            }
            $this->liberar($viaje, $asiento);

            return ['ok' => false, 'error' => 'No se pudo guardar el pasaje. Se devolvió el pago.'];
        }

        return ['ok' => true, 'id' => $id];
    }

    private function liberar(array $viaje, int $asiento): void
    {
        try {
            $this->api->llamar('viajes', 'DELETE', 'api/viajes/' . (int) $viaje['id'] . '/asientos/' . $asiento);
        } catch (ServicioNoDisponible $e) {
            log_message('error', "No se pudo liberar el asiento $asiento del viaje {$viaje['id']}");
        }
    }

    private function pasajero(string $dni): ?array
    {
        $r = $this->api->llamar('pasajeros', 'GET', 'api/pasajeros/' . rawurlencode($dni));

        return $r['status'] === 200 ? $r['data'] : null;
    }

    private function viaje(int $id): ?array
    {
        $r = $this->api->llamar('viajes', 'GET', "api/viajes/$id");

        return $r['status'] === 200 ? $r['data'] : null;
    }

    private function ciudadesDesdeRutas(array $rutas): array
    {
        $origenes = array_values(array_unique(array_column($rutas, 'origen')));
        $destinos = array_values(array_unique(array_column($rutas, 'destino')));
        sort($origenes);
        sort($destinos);

        return ['origenes' => $origenes, 'destinos' => $destinos];
    }

    private function pintarAsientos(array $pasajero, array $viaje, ?string $error = null, array $old = [])
    {
        return view('pasajes/asientos', [
            'pasajero' => $pasajero,
            'viaje'    => $viaje,
            'ocupados' => array_map('intval', $viaje['asientos_ocupados'] ?? []),
            'error'    => $error,
            'old'      => $old,
        ]);
    }
}
