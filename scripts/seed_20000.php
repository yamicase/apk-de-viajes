<?php
declare(strict_types=1);

ini_set('memory_limit', '512M');
set_time_limit(0);
mt_srand(20261220);

$db = new mysqli('127.0.0.1', 'root', '', '', 3306);
if ($db->connect_error) {
    fwrite(STDERR, "Error de conexión: {$db->connect_error}\n");
    exit(1);
}
$db->set_charset('utf8mb4');

// Limpieza idempotente solo del lote 730* (73000001 a 73020000)
$db->query("DELETE FROM bus_viajes.asientos_reservados WHERE referencia LIKE '730%'");
$db->query("DELETE FROM bus_web.pasajes WHERE dni LIKE '730%'");
$db->query("DELETE FROM bus_pagos.pagos WHERE referencia LIKE '730%'");
$db->query("DELETE FROM bus_pasajeros.pasajeros WHERE dni LIKE '730%'");

$viajes      = [];
$porRuta     = [];
$ocupadosMap = [];

$res = $db->query("
    SELECT v.id, v.ruta_id, r.origen, r.destino, v.fecha, v.hora, v.bus, v.precio,
           v.capacidad, v.asientos_piso1, v.servicio, v.terminal_origen, v.terminal_destino,
           e.nombre AS empresa
    FROM bus_viajes.viajes v
    JOIN bus_viajes.rutas r ON r.id = v.ruta_id
    JOIN bus_viajes.empresas e ON e.id = v.empresa_id
    ORDER BY v.fecha, v.hora, v.id
");
while ($row = $res->fetch_assoc()) {
    $id                    = (int) $row['id'];
    $row['id']             = $id;
    $row['capacidad']      = (int) $row['capacidad'];
    $row['asientos_piso1'] = (int) $row['asientos_piso1'];
    $row['precio']         = (float) $row['precio'];
    $viajes[$id]           = $row;
    $porRuta[$row['origen'] . '|' . $row['destino']][] = $id;
}

$resOc = $db->query("SELECT viaje_id, asiento FROM bus_viajes.asientos_reservados");
while ($row = $resOc->fetch_assoc()) {
    $ocupadosMap[(int) $row['viaje_id']][(int) $row['asiento']] = true;
}

$maxIdRes = $db->query("SELECT COALESCE(MAX(id), 0) AS m FROM bus_pagos.pagos")->fetch_assoc();
$pagoId   = max(30000, (int) $maxIdRes['m'] + 1);

// Preparar asientos libres aleatorios, disponibilidad en vivo y tope variable por bus
$libres       = [];
$disp         = [];
$maxNuevos    = [];
$poolIda      = [];
$rutasPop     = ['Arequipa', 'Cusco', 'Trujillo', 'Huaraz', 'Piura', 'Ica', 'Chiclayo', 'Huancayo'];
$fechasFuerte = ['2026-12-08', '2026-12-23', '2026-12-24', '2026-12-25', '2026-12-29', '2026-12-30', '2026-12-31'];

foreach ($viajes as $vid => $v) {
    $avail = [];
    for ($a = 1; $a <= $v['capacidad']; $a++) {
        if (empty($ocupadosMap[$vid][$a])) {
            $avail[] = $a;
        }
    }
    shuffle($avail);
    $libres[$vid] = $avail;
    $disp[$vid]   = count($avail);

    $esPopular = in_array($v['origen'], $rutasPop, true) || in_array($v['destino'], $rutasPop, true);
    $esFeriado = in_array($v['fecha'], $fechasFuerte, true);

    if ($esFeriado && $esPopular) {
        $tope = mt_rand(18, 42);
        $peso = mt_rand(4, 9);
    } elseif ($esPopular) {
        $tope = mt_rand(8, 28);
        $peso = mt_rand(2, 6);
    } elseif ($esFeriado) {
        $tope = mt_rand(10, 26);
        $peso = mt_rand(2, 5);
    } else {
        $tope = mt_rand(2, 12);
        $peso = mt_rand(1, 3);
    }
    $maxNuevos[$vid] = min($tope, max(0, $disp[$vid] - 5));

    if ($v['fecha'] <= '2026-12-30' && $disp[$vid] > 5) {
        for ($w = 0; $w < $peso; $w++) {
            $poolIda[] = $vid;
        }
    }
}

$addDays = static function (string $fecha, int $dias): string {
    return date('Y-m-d', strtotime($fecha . ($dias >= 0 ? " +$dias days" : " $dias days")));
};

$asignados = []; // [$vid => count]

$elegirVuelta = static function (array $vIda, bool $ignorarTope) use (&$porRuta, &$viajes, &$disp, &$maxNuevos, &$asignados, $addDays): ?int {
    $revKey = $vIda['destino'] . '|' . $vIda['origen'];
    if (empty($porRuta[$revKey])) {
        return null;
    }
    $minD     = $addDays($vIda['fecha'], 1);
    $prefMaxD = $addDays($vIda['fecha'], 6);

    $candsPref = [];
    $candsAny  = [];
    foreach ($porRuta[$revKey] as $cid) {
        $cv = $viajes[$cid];
        if ($cv['fecha'] < $minD) {
            continue;
        }
        if ($disp[$cid] <= 5) {
            continue;
        }
        $usado = $asignados[$cid] ?? 0;
        if (! $ignorarTope && $usado >= $maxNuevos[$cid]) {
            continue;
        }
        if ($cv['fecha'] <= $prefMaxD) {
            $candsPref[] = $cid;
        } else {
            $candsAny[] = $cid;
        }
    }

    $lista = ! empty($candsPref) ? $candsPref : $candsAny;
    if (empty($lista)) {
        return null;
    }
    return $lista[mt_rand(0, count($lista) - 1)];
};

$objetivo = 20000;
$pares    = [];
$poolLen  = count($poolIda);
$intentos = 0;

while (count($pares) < $objetivo && $intentos < 600000) {
    $intentos++;
    $vid   = $poolIda[mt_rand(0, $poolLen - 1)];
    $usado = $asignados[$vid] ?? 0;
    if ($disp[$vid] <= 5) {
        continue;
    }
    $ignorarTope = ($intentos > 150000);
    if (! $ignorarTope && $usado >= $maxNuevos[$vid]) {
        continue;
    }
    $vuelta = $elegirVuelta($viajes[$vid], $ignorarTope);
    if ($vuelta === null) {
        continue;
    }

    $pares[] = [$vid, $vuelta];
    $disp[$vid]--;
    $disp[$vuelta]--;
    $asignados[$vid]    = ($asignados[$vid] ?? 0) + 1;
    $asignados[$vuelta] = ($asignados[$vuelta] ?? 0) + 1;
}

if (count($pares) < $objetivo) {
    fwrite(STDERR, "Solo se pudieron formar " . count($pares) . " pares.\n");
    exit(1);
}

$nombres = [
    'Alejandro', 'Álvaro', 'Ana', 'Andrea', 'Andrés', 'Ángel', 'Antonella', 'Ariana', 'Bruno', 'Camila',
    'Carlos', 'Carolina', 'César', 'Claudia', 'Cristian', 'Daniel', 'Daniela', 'David', 'Diego', 'Eduardo',
    'Elena', 'Emilio', 'Estefanía', 'Fabiana', 'Fabián', 'Fernando', 'Fiorella', 'Francisco', 'Gabriel', 'Gabriela',
    'Gianella', 'Gonzalo', 'Guillermo', 'Gustavo', 'Héctor', 'Hugo', 'Isabel', 'Javier', 'Jesús', 'Jimena',
    'Joaquín', 'Jorge', 'José', 'Juan', 'Juliana', 'Julio', 'Karen', 'Karla', 'Katherine', 'Kevin',
    'Laura', 'Leonardo', 'Liliana', 'Lorena', 'Lucía', 'Luis', 'Manuel', 'Marco', 'María', 'Mariana',
    'Martín', 'Mateo', 'Melissa', 'Miguel', 'Milagros', 'Natalia', 'Nicolás', 'Óscar', 'Pablo', 'Paola',
    'Patricia', 'Pedro', 'Rafael', 'Raúl', 'Renato', 'Renzo', 'Ricardo', 'Roberto', 'Rodrigo', 'Rosa',
    'Sandra', 'Sebastián', 'Sergio', 'Sofía', 'Stefhany', 'Tatiana', 'Valeria', 'Vanessa', 'Víctor', 'Ximena',
    'Aldo', 'Braulio', 'Cintia', 'Dante', 'Erika', 'Franco', 'Gino', 'Heidi', 'Iván', 'Jazmín',
];
$apellidos = [
    'Quispe', 'Flores', 'Rojas', 'Sánchez', 'Chávez', 'Mendoza', 'Castillo', 'Huamán', 'Vargas', 'Salazar',
    'Paredes', 'Gutiérrez', 'Ramos', 'Morales', 'Díaz', 'Torres', 'Espinoza', 'Castro', 'Herrera', 'Medina',
    'Navarro', 'Villanueva', 'Delgado', 'Cárdenas', 'Campos', 'Vega', 'Peña', 'Ríos', 'León', 'Ortiz',
    'Córdova', 'Aguilar', 'Alarcón', 'Bautista', 'Benítez', 'Cabrera', 'Calderón', 'Carrillo', 'Céspedes', 'Cruz',
    'Domínguez', 'Escobar', 'Fernández', 'Gálvez', 'Gómez', 'Gonzales', 'Guevara', 'Hernández', 'Ibarra', 'Jiménez',
    'Lozano', 'Maldonado', 'Mamani', 'Mejía', 'Miranda', 'Montoya', 'Núñez', 'Ortega', 'Palacios', 'Pérez',
    'Ponce', 'Ramírez', 'Reyes', 'Rivera', 'Rodríguez', 'Romero', 'Ruiz', 'Salinas', 'Silva', 'Solís',
    'Soto', 'Tapia', 'Tello', 'Valverde', 'Vásquez', 'Velásquez', 'Vera', 'Zavaleta', 'Zúñiga', 'Apaza',
    'Paucar', 'Yupanqui', 'Condori', 'Ccopa', 'Arias', 'Barrios', 'Linares', 'Noriega', 'Quinteros', 'Sarmiento',
];
$tarjetas = ['4512', '5301', '4111', '5244', '4916', '4024', '5412', '4815', '5590'];
$hash     = '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'; // 123456
$esc      = static fn (string $s): string => $db->real_escape_string($s);

$pasajerosRows = [];
$pagosRows     = [];
$pasajesRows   = [];
$reservasRows  = [];

$nNom = count($nombres);
$nApe = count($apellidos);

foreach ($pares as $i => [$idIda, $idVuelta]) {
    $dni      = (string) (73000001 + $i);
    $nombre   = $nombres[mt_rand(0, $nNom - 1)] . ' ' . $apellidos[mt_rand(0, $nApe - 1)] . ' ' . $apellidos[mt_rand(0, $nApe - 1)];
    $telefono = '9' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
    $ult4     = $tarjetas[mt_rand(0, count($tarjetas) - 1)];

    $pasajerosRows[] = "('{$dni}', '" . $esc($nombre) . "', '{$telefono}', '{$hash}')";

    foreach ([$idIda, $idVuelta] as $vid) {
        $v       = $viajes[$vid];
        $asiento = array_pop($libres[$vid]);
        if ($asiento === null) {
            throw new RuntimeException("Sin asiento en $vid");
        }
        $piso   = ($v['asientos_piso1'] > 0 && $asiento > $v['asientos_piso1']) ? '2do Piso' : '1er Piso';
        $pid    = $pagoId++;
        $codigo = 'PG-' . str_pad((string) $pid, 8, '0', STR_PAD_LEFT);
        $ref    = "{$dni}-V{$vid}-A{$asiento}";

        $pagosRows[]    = "({$pid}, '{$codigo}', '{$ref}', {$v['precio']}, '{$ult4}', '" . $esc($nombre) . "', 'APROBADO')";
        $pasajesRows[]  = "('{$dni}', '" . $esc($nombre) . "', {$vid}, {$asiento}, '{$piso}', '" . $esc($v['empresa']) . "', '" . $esc($v['servicio']) . "', '"
            . $esc($v['origen']) . "', '" . $esc($v['destino']) . "', '" . $esc($v['terminal_origen']) . "', '" . $esc($v['terminal_destino']) . "', '"
            . $v['fecha'] . "', '" . $v['hora'] . "', '" . $esc($v['bus']) . "', {$v['precio']}, {$pid}, '{$codigo}', 'ACTIVO', 1)";
        $reservasRows[] = "({$vid}, {$asiento}, '{$ref}')";
    }
}

$insertarLotes = static function (mysqli $db, string $prefix, array $rows, int $chunk = 1000): void {
    $db->begin_transaction();
    foreach (array_chunk($rows, $chunk) as $part) {
        $sql = $prefix . implode(",\n", $part);
        if (! $db->query($sql)) {
            $db->rollback();
            fwrite(STDERR, "Error SQL: {$db->error}\n");
            exit(1);
        }
    }
    $db->commit();
};

$insertarLotes($db, "INSERT INTO bus_pasajeros.pasajeros (dni, nombre, telefono, password_hash) VALUES\n", $pasajerosRows);
$insertarLotes($db, "INSERT INTO bus_pagos.pagos (id, codigo, referencia, monto, tarjeta_ult4, titular, estado) VALUES\n", $pagosRows);
$insertarLotes($db, "INSERT INTO bus_web.pasajes (dni, pasajero_nombre, viaje_id, asiento, piso, empresa, servicio, origen, destino, terminal_origen, terminal_destino, fecha, hora, bus, monto, pago_id, pago_codigo, estado, ocupa) VALUES\n", $pasajesRows);
$insertarLotes($db, "INSERT INTO bus_viajes.asientos_reservados (viaje_id, asiento, referencia) VALUES\n", $reservasRows);

echo "OK nuevos_usuarios=" . count($pares) . " nuevos_boletos=" . count($pasajesRows) . " buses_tocados=" . count($asignados) . "\n";
