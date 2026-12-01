<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Tabla "pasajeros" de la base propia de este servicio (bus_pasajeros).
 */
class PasajeroModel extends Model
{
    protected $table            = 'pasajeros';
    protected $primaryKey       = 'dni';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = ['dni', 'nombre', 'telefono', 'password_hash'];
}
