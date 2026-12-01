    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_file(WRITEPATH . 'apagado.flag')) {
            return service('response')
                ->setStatusCode(503)
                ->setJSON(['error' => 'Servicio no disponible (apagado para la demostración)']);
        }
    }
