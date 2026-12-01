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
