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

    public function dashboard()
    {
        $servicios = [
            'pasajeros' => ['nombre' => 'ms-pasajeros', 'rol' => 'Autenticación y DNIs',     'bd' => 'bus_pasajeros', 'puerto' => '8081'],
            'viajes'    => ['nombre' => 'ms-viajes',    'rol' => 'Rutas, flotas y asientos', 'bd' => 'bus_viajes',    'puerto' => '8082'],
            'pagos'     => ['nombre' => 'ms-pagos',     'rol' => 'Cobros y reembolsos',      'bd' => 'bus_pagos',     'puerto' => '8083'],
        ];

        $salud   = [];
        $stats   = ['pasajeros' => null, 'viajes' => null, 'pagos' => null];
        $colores = [];

        foreach ($servicios as $clave => $meta) {
            $ping          = $this->api->ping($clave);
            $salud[$clave] = array_merge($meta, $ping);

            if ($ping['activo']) {
                try {
                    $r = $this->api->llamar($clave, 'GET', 'api/estadisticas');
                    if ($r['status'] === 200 && is_array($r['data'])) {
                        $stats[$clave] = $r['data'];
                    }
                } catch (ServicioNoDisponible $e) {
                    // métrica parcial si falla al instante
                }
            }
        }

        if ($salud['viajes']['activo']) {
            try {
                $re = $this->api->llamar('viajes', 'GET', 'api/empresas');
                if ($re['status'] === 200 && is_array($re['data'])) {
                    foreach ($re['data'] as $e) {
                        $colores[$e['nombre']] = $e['color'];
                    }
                }
            } catch (ServicioNoDisponible $e) {
                // usar colores por defecto
            }
        }

        $salud['web'] = [
            'nombre'      => 'ms-web',
            'rol'         => 'Portal web y orquestador',
            'bd'          => 'bus_web',
            'puerto'      => '8084',
            'activo'      => true,
            'status'      => 200,
            'latencia_ms' => 1,
            'error'       => null,
        ];

        return view('pasajes/dashboard', [
            'salud'   => $salud,
            'stats'   => $stats,
            'web'     => $this->pasajes->estadisticas(),
            'colores' => $colores,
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
        $origen     = trim((string) $this->request->getGet('origen')) ?: null;
        $destino    = trim((string) $this->request->getGet('destino')) ?: null;
        $fecha      = (string) $this->request->getGet('fecha');
        $fecha      = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;
        $ordenRaw       = (string) $this->request->getGet('orden');
        $orden          = in_array($ordenRaw, ['optimo', 'barato', 'rapido'], true) ? $ordenRaw : 'optimo';
        $ordenViajesRaw = (string) $this->request->getGet('orden_v');
        $ordenViajes    = in_array($ordenViajesRaw, ['hora', 'precio_asc', 'precio_desc', 'duracion'], true) ? $ordenViajesRaw : 'hora';
        $verEscalas     = (bool) $this->request->getGet('escalas');

        $error          = null;
        $viajes         = $rutas = $empresas = [];
        $conexionesData = ['escalas_evaluadas' => [], 'conexiones' => []];

        try {
            $rutas    = $this->api->llamar('viajes', 'GET', 'api/rutas')['data'];
            $empresas = $this->api->llamar('viajes', 'GET', 'api/empresas')['data'];
            $viajes   = $this->api->llamar('viajes', 'GET', 'api/viajes', [], array_filter([
                'ruta_id' => $ruta, 'empresa_id' => $empresa, 'origen' => $origen, 'destino' => $destino, 'fecha' => $fecha,
            ]))['data'];

            if ($origen !== null && $destino !== null && (empty($viajes) || $verEscalas)) {
                $respCon = $this->api->llamar('viajes', 'GET', 'api/conexiones', [], array_filter([
                    'origen'     => $origen,
                    'destino'    => $destino,
                    'fecha'      => $fecha,
                    'orden'      => $orden,
                    'empresa_id' => $empresa,
                ]));
                if (($respCon['status'] ?? 0) === 200 && is_array($respCon['data'])) {
                    $conexionesData = $respCon['data'];
                }
            }
        } catch (ServicioNoDisponible $e) {
            $error = $e->getMessage();
        }

        if ($ordenViajes !== 'hora' && $viajes !== []) {
            usort($viajes, static function (array $a, array $b) use ($ordenViajes): int {
                if ($ordenViajes === 'precio_asc') {
                    return ((float) $a['precio'] <=> (float) $b['precio'])
                        ?: strcmp((string) $a['fecha'], (string) $b['fecha'])
                        ?: strcmp((string) $a['hora'], (string) $b['hora']);
                }
                if ($ordenViajes === 'precio_desc') {
                    return ((float) $b['precio'] <=> (float) $a['precio'])
                        ?: strcmp((string) $a['fecha'], (string) $b['fecha'])
                        ?: strcmp((string) $a['hora'], (string) $b['hora']);
                }

                return ((int) $a['duracion_horas'] <=> (int) $b['duracion_horas'])
                    ?: ((float) $a['precio'] <=> (float) $b['precio'])
                    ?: strcmp((string) $a['fecha'], (string) $b['fecha'])
                    ?: strcmp((string) $a['hora'], (string) $b['hora']);
            });
        }

        $ciudades  = $this->ciudadesDesdeRutas($rutas);
        $pagina    = max(1, (int) $this->request->getGet('pagina'));
        $porPagina = 20;
        $total     = count($viajes);
        $totalPag  = max(1, (int) ceil($total / $porPagina));
        $pagina    = min($pagina, $totalPag);
        $viajesPag = array_slice($viajes, ($pagina - 1) * $porPagina, $porPagina);

        return view('pasajes/viajes', [
            'pasajero'       => $this->usuarioActual(),
            'viajes'         => $viajesPag,
            'rutas'          => $rutas,
            'empresas'       => $empresas,
            'origenes'       => $ciudades['origenes'],
            'destinos'       => $ciudades['destinos'],
            'conexionesData' => $conexionesData,
            'orden'          => $orden,
            'ordenViajes'    => $ordenViajes,
            'verEscalas'     => $verEscalas,
            'filtro'         => ['ruta' => $ruta, 'origen' => $origen, 'destino' => $destino, 'empresa' => $empresa, 'fecha' => $fecha],
            'paginacion'     => ['pagina' => $pagina, 'totalPaginas' => $totalPag, 'total' => $total, 'porPagina' => $porPagina],
            'error'          => $error,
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

        $pasajero    = $this->usuarioActual();
        $dni         = $pasajero['dni'];
        $viajeId     = (int) $this->request->getPost('viaje_id');
        $asiento     = (int) $this->request->getPost('asiento');
        $metodo      = strtoupper(trim((string) ($this->request->getPost('metodo_pago') ?: 'TARJETA')));
        $tarjeta     = preg_replace('/\D/', '', (string) $this->request->getPost('tarjeta'));
        $celular     = preg_replace('/\D/', '', (string) $this->request->getPost('celular'));
        $codigoAprob = preg_replace('/\D/', '', (string) $this->request->getPost('codigo_aprobacion'));
        $titular     = mb_scrub(trim((string) $this->request->getPost('titular')));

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
        } elseif (! in_array($metodo, ['TARJETA', 'YAPE', 'PLIN'], true)) {
            $error = 'Selecciona un método de pago válido.';
        } elseif (strlen($titular) < 3) {
            $error = 'Escribe el nombre completo del titular del pago.';
        } elseif ($metodo === 'TARJETA' && strlen($tarjeta) !== 16) {
            $error = 'La tarjeta debe tener 16 dígitos.';
        } elseif (($metodo === 'YAPE' || $metodo === 'PLIN') && ! preg_match('/^9\d{8}$/', $celular)) {
            $error = 'Ingresa un número de celular válido de 9 dígitos que empiece con 9.';
        } elseif (($metodo === 'YAPE' || $metodo === 'PLIN') && ! preg_match('/^\d{6}$/', $codigoAprob)) {
            $error = 'Ingresa el código de aprobación de 6 dígitos.';
        } elseif ($this->pasajes->activoEnViaje($dni, $viajeId)) {
            $error = 'Ya tienes un pasaje activo en este viaje.';
        }

        if ($error === null) {
            $montoFinal  = $this->calcularMonto($viaje, $asiento);
            $datosPago   = [
                'metodo_pago'       => $metodo,
                'titular'           => $titular,
                'tarjeta'           => $tarjeta,
                'celular'           => $celular,
                'codigo_aprobacion' => $codigoAprob,
            ];
            $r = $this->comprar($pasajero, $viaje, $asiento, $montoFinal, $datosPago);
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

        return $this->pintarAsientos($pasajero, $viaje, $error, [
            'asiento'     => $asiento,
            'titular'     => $titular,
            'metodo_pago' => $metodo,
            'celular'     => $celular,
        ]);
    }

    public function cambiarAsientoForm(int $id)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $pasaje  = $this->pasajes->detalle($id);
        $usuario = $this->usuarioActual();
        $destino = redirect()->to(base_url('mi-panel'));

        if ($pasaje === null || $pasaje['dni'] !== $usuario['dni']) {
            return $destino->with('error', 'No se encontró ese pasaje en tu cuenta.');
        }
        if ($pasaje['estado'] !== 'ACTIVO') {
            return $destino->with('error', 'Solo puedes cambiar asientos de pasajes activos.');
        }
        if ($pasaje['minutos_para_salir'] <= 0) {
            return $destino->with('error', 'Ese viaje ya salió.');
        }

        try {
            $viaje = $this->viaje((int) $pasaje['viaje_id']);
        } catch (ServicioNoDisponible $e) {
            return $destino->with('error', $e->getMessage());
        }
        if ($viaje === null) {
            return $destino->with('error', 'No se encontró el viaje asociado.');
        }

        return view('pasajes/cambiar_asiento', [
            'pasajero' => $usuario,
            'pasaje'   => $pasaje,
            'viaje'    => $viaje,
            'ocupados' => array_map('intval', $viaje['asientos_ocupados'] ?? []),
            'error'    => session()->getFlashdata('error'),
        ]);
    }

    public function cambiarAsiento(int $id)
    {
        if ($redir = $this->requerirSesion()) {
            return $redir;
        }

        $pasaje  = $this->pasajes->detalle($id);
        $usuario = $this->usuarioActual();
        $dni     = $usuario['dni'];
        $panel   = redirect()->to(base_url('mi-panel'));

        if ($pasaje === null || $pasaje['dni'] !== $dni) {
            return $panel->with('error', 'No se encontró ese pasaje en tu cuenta.');
        }
        if ($pasaje['estado'] !== 'ACTIVO') {
            return $panel->with('error', 'Solo puedes cambiar asientos de pasajes activos.');
        }
        if ($pasaje['minutos_para_salir'] <= 0) {
            return $panel->with('error', 'Ese viaje ya salió.');
        }

        $nuevoAsiento = (int) $this->request->getPost('asiento');
        $viajeId      = (int) $pasaje['viaje_id'];

        try {
            $viaje = $this->viaje($viajeId);
        } catch (ServicioNoDisponible $e) {
            return $panel->with('error', $e->getMessage());
        }
        if ($viaje === null) {
            return $panel->with('error', 'No se encontró el viaje asociado.');
        }

        $cap           = (int) $viaje['capacidad'];
        $piso1         = (int) ($viaje['asientos_piso1'] ?? 0);
        $dosPisos      = $piso1 > 0 && $piso1 < $cap;
        $asientoActual = (int) $pasaje['asiento'];
        $pisoActual    = ($dosPisos && $asientoActual <= $piso1) ? '1er Piso' : '2do Piso';
        $pisoNuevo     = ($dosPisos && $nuevoAsiento <= $piso1) ? '1er Piso' : ($dosPisos ? '2do Piso' : '1er Piso');

        $volver = redirect()->to(base_url('pasaje/cambiar-asiento/' . $id));

        if ($nuevoAsiento < 1 || $nuevoAsiento > $cap) {
            return $volver->with('error', 'Selecciona un asiento válido en el mapa.');
        }
        if ($nuevoAsiento === $asientoActual) {
            return $volver->with('error', 'Elige un asiento distinto al que ya tienes.');
        }
        if ($dosPisos && $pisoNuevo !== $pisoActual) {
            return $volver->with('error', "El cambio gratuito aplica solo dentro del mismo piso ({$pisoActual}).");
        }

        $ref = $dni . '-V' . $viajeId . '-A' . $nuevoAsiento;
        try {
            $reserva = $this->api->llamar('viajes', 'POST', "api/viajes/{$viajeId}/reservar", [
                'asiento' => $nuevoAsiento, 'referencia' => $ref,
            ]);
        } catch (ServicioNoDisponible $e) {
            return $volver->with('error', $e->getMessage());
        }

        if ($reserva['status'] === 409) {
            return $volver->with('error', "El asiento #{$nuevoAsiento} ya fue tomado por otro pasajero.");
        }
        if ($reserva['status'] !== 201) {
            return $volver->with('error', $reserva['data']['error'] ?? 'No se pudo reservar el nuevo asiento.');
        }

        try {
            $this->pasajes->actualizarAsiento($id, $nuevoAsiento, $pisoNuevo);
        } catch (\Throwable $e) {
            $this->liberar($viaje, $nuevoAsiento);

            return $volver->with('error', 'No se pudo actualizar tu boleto. Conservas tu asiento anterior.');
        }

        $this->liberar($viaje, $asientoActual);

        return redirect()->to(base_url('boleto/' . $id))
            ->with('ok', "Asiento actualizado de #{$asientoActual} a #{$nuevoAsiento} ({$pisoNuevo}).");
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
    private function comprar(array $pasajero, array $viaje, int $asiento, float $montoFinal, array $datosPago): array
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
            $pago = $this->api->llamar('pagos', 'POST', 'api/pagos', array_merge($datosPago, [
                'monto'      => $montoFinal,
                'referencia' => $referencia,
            ]));
        } catch (ServicioNoDisponible $e) {
            $this->liberar($viaje, $asiento);

            return ['ok' => false, 'error' => $e->getMessage() . ' No se hizo ningún cobro y el asiento quedó libre. Inténtalo más tarde.'];
        }

        if ($pago['status'] !== 201) {
            $this->liberar($viaje, $asiento);

            return ['ok' => false, 'error' => $pago['status'] === 402
                ? 'Pago rechazado: ' . ($pago['data']['motivo'] ?? 'operación no aprobada') . '. No se realizó ningún cobro.'
                : ($pago['data']['error'] ?? 'No se pudo procesar el pago.')];
        }

        try {
            $id = $this->pasajes->crear($pasajero, $viaje, $asiento, $pago['data'], $montoFinal);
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

    private function calcularMonto(array $viaje, int $asiento): float
    {
        $base     = (float) $viaje['precio'];
        $cap      = (int) $viaje['capacidad'];
        $piso1    = (int) ($viaje['asientos_piso1'] ?? 0);
        $dosPisos = $piso1 > 0 && $piso1 < $cap;

        if ($dosPisos && $asiento <= $piso1) {
            return round($base * 1.20, 2);
        }

        return round($base, 2);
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
