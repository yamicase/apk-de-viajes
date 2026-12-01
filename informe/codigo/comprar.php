    /**
     * Compra en 3 pasos entre servicios. No hay una transacción única (cada servicio
     * tiene su base), así que si un paso falla se COMPENSA deshaciendo los anteriores.
     */
    private function comprar(array $pasajero, array $viaje, int $asiento, string $tarjeta, string $titular): array
    {
        $referencia = $pasajero['dni'] . '-V' . $viaje['id'] . '-A' . $asiento;

        try {
            // Paso 1: reservar el asiento (servicio Viajes)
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
            // Paso 2: cobrar (servicio Pagos)
            $pago = $this->api->llamar('pagos', 'POST', 'api/pagos', [
                'monto' => (float) $viaje['precio'], 'tarjeta' => $tarjeta,
                'titular' => $titular, 'referencia' => $referencia,
            ]);
        } catch (ServicioNoDisponible $e) {
            $this->liberar($viaje, $asiento);   // compensación: devolver el asiento

            return ['ok' => false, 'error' => $e->getMessage() . ' No se hizo ningún cobro y el asiento quedó libre. Inténtalo más tarde.'];
        }

        if ($pago['status'] !== 201) {
            $this->liberar($viaje, $asiento);   // compensación

            return ['ok' => false, 'error' => $pago['status'] === 402
                ? 'Pago rechazado: ' . ($pago['data']['motivo'] ?? 'tarjeta no aprobada') . '. No se realizó ningún cobro.'
                : ($pago['data']['error'] ?? 'No se pudo procesar el pago.')];
        }

        try {
            // Paso 3: guardar el pasaje en la base de la web
            $id = $this->pasajes->crear($pasajero, $viaje, $asiento, $pago['data']);
        } catch (\Throwable $e) {
            // compensación: devolver el dinero y el asiento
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
