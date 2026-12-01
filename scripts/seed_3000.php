<?php
declare(strict_types=1);

$db = new mysqli('127.0.0.1', 'root', '', '', 3306);
if ($db->connect_error) {
    fwrite(STDERR, "Error de conexión: {$db->connect_error}\n");
    exit(1);
}
$db->set_charset('utf8mb4');

// Limpieza idempotente solo del lote 7100* y reservas sintéticas DIC-V*
$db->query("DELETE FROM bus_viajes.asientos_reservados WHERE referencia LIKE 'DIC-V%' OR referencia LIKE '7100%'");
$db->query("DELETE FROM bus_web.pasajes WHERE dni LIKE '7100%'");
$db->query("DELETE FROM bus_pagos.pagos WHERE referencia LIKE '7100%'");
$db->query("DELETE FROM bus_pasajeros.pasajeros WHERE dni LIKE '7100%'");

// Cargar todos los viajes de bus_viajes
$viajes = [];
$porRuta = [];
$uso = [];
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
    $id = (int) $row['id'];
    $row['id'] = $id;
    $row['capacidad'] = (int) $row['capacidad'];
    $row['asientos_piso1'] = (int) $row['asientos_piso1'];
    $row['precio'] = (float) $row['precio'];
    $viajes[$id] = $row;
    $porRuta[$row['origen'] . '|' . $row['destino']][] = $id;
    $uso[$id] = 0;
}

// Cargar asientos ya ocupados (cuentas demo + cuenta del usuario)
$ocupados = [];
$resOc = $db->query("SELECT viaje_id, asiento FROM bus_viajes.asientos_reservados");
while ($row = $resOc->fetch_assoc()) {
    $vid = (int) $row['viaje_id'];
    $ocupados[$vid][(int) $row['asiento']] = true;
    if (isset($uso[$vid])) {
        $uso[$vid]++;
    }
}

$maxIdRes = $db->query("SELECT COALESCE(MAX(id), 0) AS m FROM bus_pagos.pagos")->fetch_assoc();
$pagoId = max(100, (int) $maxIdRes['m'] + 1);

$pickPartner = static function (
    array $candidatos,
    string $minFecha,
    string $maxFecha,
    array $viajes,
    array $uso,
    array $ocupados
): ?int {
    $mejor = null;
    $mejorUso = PHP_INT_MAX;
    foreach ($candidatos as $cid) {
        $cv = $viajes[$cid];
        if ($cv['fecha'] < $minFecha || $cv['fecha'] > $maxFecha) {
            continue;
        }
        $ocCount = isset($ocupados[$cid]) ? count($ocupados[$cid]) : 0;
        if ($ocCount >= $cv['capacidad'] - 10) {
            continue;
        }
        if ($uso[$cid] < $mejorUso) {
            $mejorUso = $uso[$cid];
            $mejor = $cid;
            if ($mejorUso === 0) {
                break;
            }
        }
    }
    return $mejor;
};

$addDays = static function (string $fecha, int $dias): string {
    return date('Y-m-d', strtotime($fecha . ($dias >= 0 ? " +$dias days" : " $dias days")));
};

$pares = [];
$objetivo = 3000;

// Pasada 1: cubrir buses sin uso como IDA (fecha <= 2026-12-29)
foreach ($viajes as $vid => $v) {
    if (count($pares) >= $objetivo) {
        break;
    }
    if ($uso[$vid] > 0 || $v['fecha'] > '2026-12-29') {
        continue;
    }
    $revKey = $v['destino'] . '|' . $v['origen'];
    if (empty($porRuta[$revKey])) {
        continue;
    }
    $vuelta = $pickPartner($porRuta[$revKey], $addDays($v['fecha'], 1), $addDays($v['fecha'], 5), $viajes, $uso, $ocupados)
        ?? $pickPartner($porRuta[$revKey], $addDays($v['fecha'], 1), '2026-12-31', $viajes, $uso, $ocupados);
    if ($vuelta !== null) {
        $pares[] = [$vid, $vuelta];
        $uso[$vid]++;
        $uso[$vuelta]++;
    }
}

// Pasada 2: cubrir cualquier bus aún sin uso (p. ej. salidas del 30 y 31 de diciembre) como VUELTA
foreach ($viajes as $vid => $v) {
    if (count($pares) >= $objetivo) {
        break;
    }
    if ($uso[$vid] > 0 || $v['fecha'] < '2026-12-02') {
        continue;
    }
    $revKey = $v['destino'] . '|' . $v['origen'];
    if (empty($porRuta[$revKey])) {
        continue;
    }
    $ida = $pickPartner($porRuta[$revKey], $addDays($v['fecha'], -5), $addDays($v['fecha'], -1), $viajes, $uso, $ocupados)
        ?? $pickPartner($porRuta[$revKey], '2026-12-01', $addDays($v['fecha'], -1), $viajes, $uso, $ocupados);
    if ($ida !== null) {
        $pares[] = [$ida, $vid];
        $uso[$ida]++;
        $uso[$vid]++;
    }
}

// Pasada 3: completar hasta 3,000 pares eligiendo siempre los buses menos usados
$idsOrdenables = array_keys($viajes);
while (count($pares) < $objetivo) {
    usort($idsOrdenables, static fn (int $a, int $b): int => $uso[$a] <=> $uso[$b]);
    $agregado = false;
    foreach ($idsOrdenables as $vid) {
        $v = $viajes[$vid];
        if ($v['fecha'] > '2026-12-29') {
            continue;
        }
        $ocCount = isset($ocupados[$vid]) ? count($ocupados[$vid]) : 0;
        if ($ocCount >= $v['capacidad'] - 10) {
            continue;
        }
        $revKey = $v['destino'] . '|' . $v['origen'];
        if (empty($porRuta[$revKey])) {
            continue;
        }
        $vuelta = $pickPartner($porRuta[$revKey], $addDays($v['fecha'], 1), $addDays($v['fecha'], 6), $viajes, $uso, $ocupados)
            ?? $pickPartner($porRuta[$revKey], $addDays($v['fecha'], 1), '2026-12-31', $viajes, $uso, $ocupados);
        if ($vuelta !== null) {
            $pares[] = [$vid, $vuelta];
            $uso[$vid]++;
            $uso[$vuelta]++;
            $agregado = true;
            break;
        }
    }
    if (! $agregado) {
        break;
    }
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
];
$tarjetas = ['4512', '5301', '4111', '5244', '4916', '4024', '5412'];
$hash = '$2y$10$XzAdWni/7X653Qq/ZQjSw.9OrIuMepcpjrxi8bBUf4u9JfjBbOFiq'; // 123456

$elegirAsiento = static function (array $v, int $seed, array &$ocupados): array {
    $vid   = $v['id'];
    $cap   = $v['capacidad'];
    $piso1 = $v['asientos_piso1'];
    $preferPiso1 = ($piso1 > 0 && ($seed % 4 === 0));

    $rango = $preferPiso1 ? range(1, $piso1) : ($piso1 > 0 ? range($piso1 + 1, $cap) : range(1, $cap));
    $otro  = $preferPiso1 ? range($piso1 + 1, $cap) : ($piso1 > 0 ? range(1, $piso1) : []);

    foreach (array_merge($rango, $otro) as $a) {
        if (empty($ocupados[$vid][$a])) {
            $ocupados[$vid][$a] = true;
            $piso = ($piso1 > 0 && $a > $piso1) ? '2do Piso' : '1er Piso';
            return [$a, $piso];
        }
    }
    throw new RuntimeException("Sin asientos libres en viaje $vid");
};

$esc = static fn (string $s): string => $db->real_escape_string($s);

$pasajerosRows = [];
$pagosRows     = [];
$pasajesRows   = [];
$reservasRows  = [];

$totalPares = count($pares);
$nNombres   = count($nombres);
$nApellidos = count($apellidos);

for ($i = 0; $i < $totalPares; $i++) {
    $dni      = (string) (71000001 + $i);
    $nombre   = $nombres[($i * 7 + 3) % $nNombres] . ' ' . $apellidos[($i * 11 + 5) % $nApellidos] . ' ' . $apellidos[($i * 17 + 13) % $nApellidos];
    $telefono = '9' . str_pad((string) (10000000 + ($i * 7919) % 89999999), 8, '0', STR_PAD_LEFT);
    $ult4     = $tarjetas[$i % count($tarjetas)];

    $pasajerosRows[] = "('{$dni}', '" . $esc($nombre) . "', '{$telefono}', '{$hash}')";

    [$idIda, $idVuelta] = $pares[$i];
    foreach ([$idIda, $idVuelta] as $tramoIdx => $vid) {
        $v = $viajes[$vid];
        [$asiento, $piso] = $elegirAsiento($v, $i + $tramoIdx, $ocupados);
        $pid    = $pagoId++;
        $codigo = 'PG-' . str_pad((string) $pid, 8, '0', STR_PAD_LEFT);
        $ref    = "{$dni}-V{$vid}-A{$asiento}";

        $pagosRows[] = "({$pid}, '{$codigo}', '{$ref}', {$v['precio']}, '{$ult4}', '" . $esc($nombre) . "', 'APROBADO')";

        $pasajesRows[] = "('{$dni}', '" . $esc($nombre) . "', {$vid}, {$asiento}, '{$piso}', '" . $esc($v['empresa']) . "', '" . $esc($v['servicio']) . "', '"
            . $esc($v['origen']) . "', '" . $esc($v['destino']) . "', '" . $esc($v['terminal_origen']) . "', '" . $esc($v['terminal_destino']) . "', '"
            . $v['fecha'] . "', '" . $v['hora'] . "', '" . $esc($v['bus']) . "', {$v['precio']}, {$pid}, '{$codigo}', 'ACTIVO', 1)";

        $reservasRows[] = "({$vid}, {$asiento}, '{$ref}')";
    }
}

$insertarLotes = static function (mysqli $db, string $prefix, array $rows, int $chunk = 500): void {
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

$cubiertos = 0;
foreach ($uso as $cnt) {
    if ($cnt > 0) {
        $cubiertos++;
    }
}

echo "OK usuarios={$totalPares} boletos=" . count($pasajesRows) . " buses_con_reservas={$cubiertos}/" . count($viajes) . "\n";
