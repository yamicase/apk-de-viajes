<?= view('plantilla/cabecera') ?>

<h1>SALIDAS Y RUTAS INTERPROVINCIALES</h1>

<?php if (! empty($error)): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endif ?>

<?php if ($pasajero): ?>
    <p class="info">Comprando como <b><?= esc($pasajero['nombre']) ?></b> (DNI <?= esc($pasajero['dni']) ?>)</p>
<?php else: ?>
    <p class="nota">Para comprar un pasaje debes <a href="<?= base_url('login') ?>">iniciar sesión</a> o <a href="<?= base_url('registro') ?>">crear una cuenta</a>.</p>
<?php endif ?>

<?php
$listaOrigenes = ! empty($origenes) ? $origenes : ['Arequipa', 'Huaraz', 'Lima', 'Trujillo'];
$listaDestinos = ! empty($destinos) ? $destinos : ['Arequipa', 'Ayacucho', 'Cajamarca', 'Caraz', 'Chiclayo', 'Chimbote', 'Cusco', 'Huancayo', 'Huaraz', 'Ica', 'Piura', 'Pucallpa', 'Sullana', 'Tacna', 'Trujillo'];
?>
<form method="get" action="<?= base_url('viajes') ?>" class="filtros">
    <div class="od-pair">
        <div class="f-campo">
            <label for="f-origen">Origen (Salida)</label>
            <input type="text" name="origen" id="f-origen" list="lista-origenes" value="<?= esc($filtro['origen'] ?? '') ?>" placeholder="Ej: Lima" autocomplete="off">
        </div>
        <button type="button" class="btn-swap" title="Invertir origen y destino" aria-label="Invertir origen y destino"
                onclick="var o=document.getElementById('f-origen'),d=document.getElementById('f-destino'),t=o.value;o.value=d.value;d.value=t;">&#8644;</button>
        <div class="f-campo">
            <label for="f-destino">Destino (Llegada)</label>
            <input type="text" name="destino" id="f-destino" list="lista-destinos" value="<?= esc($filtro['destino'] ?? '') ?>" placeholder="Ej: Cusco" autocomplete="off">
        </div>
    </div>
    <div class="f-campo">
        <label for="f-empresa">Empresa</label>
        <select name="empresa" id="f-empresa">
            <option value="">Todas las empresas</option>
            <?php foreach ($empresas as $e): ?>
                <option value="<?= $e['id'] ?>" <?= (int) ($filtro['empresa'] ?? 0) === (int) $e['id'] ? 'selected' : '' ?>>
                    <?= esc($e['nombre']) ?>
                </option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="f-campo">
        <label for="f-fecha">Fecha</label>
        <input type="date" name="fecha" id="f-fecha" min="<?= date('Y-m-d') ?>" value="<?= esc($filtro['fecha'] ?? '') ?>">
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <button type="submit">Filtrar</button>
        <?php if (! empty($filtro['ruta']) || ! empty($filtro['origen']) || ! empty($filtro['destino']) || ! empty($filtro['empresa']) || ! empty($filtro['fecha'])): ?>
            <a class="boton claro" href="<?= base_url('viajes') ?>">Limpiar</a>
        <?php endif ?>
    </div>
    <datalist id="lista-origenes">
        <?php foreach ($listaOrigenes as $ciu): ?>
            <option value="<?= esc($ciu) ?>">
        <?php endforeach ?>
    </datalist>
    <datalist id="lista-destinos">
        <?php foreach ($listaDestinos as $ciu): ?>
            <option value="<?= esc($ciu) ?>">
        <?php endforeach ?>
    </datalist>
</form>

<?php
$ordenVAct  = $ordenViajes ?? 'hora';
$baseParams = array_filter([
    'ruta'    => $filtro['ruta'] ?? null,
    'origen'  => $filtro['origen'] ?? null,
    'destino' => $filtro['destino'] ?? null,
    'empresa' => $filtro['empresa'] ?? null,
    'orden_v' => $ordenVAct !== 'hora' ? $ordenVAct : null,
]);
$urlOrdenV = static function (string $ordV) use ($filtro): string {
    $q = array_filter([
        'ruta'    => $filtro['ruta'] ?? null,
        'origen'  => $filtro['origen'] ?? null,
        'destino' => $filtro['destino'] ?? null,
        'empresa' => $filtro['empresa'] ?? null,
        'fecha'   => $filtro['fecha'] ?? null,
        'orden_v' => $ordV !== 'hora' ? $ordV : null,
    ]);

    return base_url('viajes' . ($q ? '?' . http_build_query($q) : ''));
};
$urlFecha = static function (?string $f) use ($baseParams): string {
    $q = $baseParams;
    if ($f !== null) {
        $q['fecha'] = $f;
    }

    return base_url('viajes' . ($q ? '?' . http_build_query($q) : ''));
};
$fechasRapidas = [
    '2026-12-01' => 'Hoy 1 Dic',
    '2026-12-02' => '2 Dic',
    '2026-12-08' => '8 Dic (Feriado)',
    '2026-12-15' => '15 Dic',
    '2026-12-24' => '24 Dic (Navidad)',
    '2026-12-30' => '30 Dic (Año Nuevo)',
    '2026-12-31' => '31 Dic',
];
?>
<div class="dni-chips" style="margin:-2px 0 16px; align-items:center;">
    <span class="nota" style="margin:0 4px 0 0;"><b>Fechas de diciembre:</b></span>
    <a class="chip <?= empty($filtro['fecha']) ? 'activo' : '' ?>" href="<?= $urlFecha(null) ?>">Todo el mes</a>
    <?php foreach ($fechasRapidas as $fVal => $fLabel): ?>
        <a class="chip <?= ($filtro['fecha'] ?? '') === $fVal ? 'activo' : '' ?>" href="<?= $urlFecha($fVal) ?>">
            <?= esc($fLabel) ?>
        </a>
    <?php endforeach ?>
</div>

<?php
$conexiones        = $conexionesData['conexiones'] ?? [];
$escalasEvaluadas  = $conexionesData['escalas_evaluadas'] ?? [];
$origenCon         = $conexionesData['origen'] ?? ($filtro['origen'] ?? '');
$destinoCon        = $conexionesData['destino'] ?? ($filtro['destino'] ?? '');
$hayFiltroOD       = ! empty($filtro['origen']) && ! empty($filtro['destino']);
$urlOrden          = static function (string $ord) use ($filtro, $verEscalas): string {
    $q = array_filter([
        'ruta'    => $filtro['ruta'] ?? null,
        'origen'  => $filtro['origen'] ?? null,
        'destino' => $filtro['destino'] ?? null,
        'empresa' => $filtro['empresa'] ?? null,
        'fecha'   => $filtro['fecha'] ?? null,
        'orden'   => $ord,
        'escalas' => $verEscalas ? 1 : null,
    ]);

    return base_url('viajes' . ($q ? '?' . http_build_query($q) : ''));
};
$urlEscalas = static function (bool $activar) use ($filtro, $orden): string {
    $q = array_filter([
        'ruta'    => $filtro['ruta'] ?? null,
        'origen'  => $filtro['origen'] ?? null,
        'destino' => $filtro['destino'] ?? null,
        'empresa' => $filtro['empresa'] ?? null,
        'fecha'   => $filtro['fecha'] ?? null,
        'orden'   => $orden !== 'optimo' ? $orden : null,
        'escalas' => $activar ? 1 : null,
    ]);

    return base_url('viajes' . ($q ? '?' . http_build_query($q) : ''));
};
$formatoEspera = static function (int $min): string {
    $h = intdiv($min, 60);
    $m = $min % 60;
    if ($h > 0 && $m > 0) {
        return "{$h} h {$m} min";
    }
    if ($h > 0) {
        return "{$h} h";
    }

    return "{$m} min";
};
?>

<?php if (empty($viajes) && empty($conexiones)): ?>
    <p class="info">No hay salidas disponibles ni combinaciones con escala con esos filtros.</p>
<?php endif ?>

<?php if (! empty($viajes)): ?>
    <?php
    $pag   = $paginacion ?? ['pagina' => 1, 'totalPaginas' => 1, 'total' => count($viajes), 'porPagina' => count($viajes)];
    $desde = ($pag['pagina'] - 1) * $pag['porPagina'] + 1;
    $hasta = $desde + count($viajes) - 1;
    ?>
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
        <p class="nota" style="margin:0;">
            Mostrando <b><?= $desde ?>&ndash;<?= $hasta ?></b> de <b><?= (int) $pag['total'] ?></b> salidas directas disponibles
            <?php if ($pag['totalPaginas'] > 1): ?>
                (Página <?= (int) $pag['pagina'] ?> de <?= (int) $pag['totalPaginas'] ?>)
            <?php endif ?>
        </p>
        <?php if ($hayFiltroOD): ?>
            <?php if (empty($verEscalas)): ?>
                <a class="chip" href="<?= $urlEscalas(true) ?>">Ver también opciones con escala &rarr;</a>
            <?php else: ?>
                <a class="chip activo" href="<?= $urlEscalas(false) ?>">Ocultar opciones con escala</a>
            <?php endif ?>
        <?php endif ?>
    </div>

    <div class="dni-chips" style="margin:0 0 14px; align-items:center;">
        <span class="nota" style="margin:0 4px 0 0;"><b>Ordenar salidas por:</b></span>
        <a class="chip <?= $ordenVAct === 'hora' ? 'activo' : '' ?>" href="<?= $urlOrdenV('hora') ?>">Más temprano</a>
        <a class="chip <?= $ordenVAct === 'precio_asc' ? 'activo' : '' ?>" href="<?= $urlOrdenV('precio_asc') ?>">Menor precio</a>
        <a class="chip <?= $ordenVAct === 'precio_desc' ? 'activo' : '' ?>" href="<?= $urlOrdenV('precio_desc') ?>">Mayor precio</a>
        <a class="chip <?= $ordenVAct === 'duracion' ? 'activo' : '' ?>" href="<?= $urlOrdenV('duracion') ?>">Más rápido</a>
    </div>

    <div class="viaje-lista">
        <?php foreach ($viajes as $v): ?>
            <div class="viaje-card" style="border-left-color: <?= esc($v['empresa_color'] ?? '#1e293b') ?>;">
                <div>
                    <span class="empresa-badge" style="background: <?= esc($v['empresa_color'] ?? '#1e293b') ?>;">
                        <?= esc($v['empresa'] ?? 'PerúBus') ?>
                    </span>
                    <div><span class="servicio-pill"><?= esc($v['servicio'] ?? 'Estándar') ?></span></div>
                    <div class="bus-code">
                        Bus <?= esc($v['bus']) ?> &middot;
                        <?= ((int) ($v['asientos_piso1'] ?? 0) > 0) ? '2 pisos' : '1 piso' ?> &middot;
                        <?= (int) $v['capacidad'] ?> asientos
                    </div>
                </div>

                <div>
                    <div class="horario">
                        <div>
                            <div class="hora-big"><?= hora_corta($v['hora']) ?></div>
                            <div style="font-weight:700; font-size:13px;"><?= esc($v['origen']) ?></div>
                        </div>
                        <div class="duracion-line"><?= (int) $v['duracion_horas'] ?> h</div>
                        <div style="text-align:right;">
                            <div class="hora-big">
                                <?= esc($v['hora_llegada'] ?? '') ?>
                                <?php if (! empty($v['dias_llegada']) && (int) $v['dias_llegada'] > 0): ?>
                                    <span class="mas-dia">+<?= (int) $v['dias_llegada'] ?>d</span>
                                <?php endif ?>
                            </div>
                            <div style="font-weight:700; font-size:13px;"><?= esc($v['destino']) ?></div>
                        </div>
                    </div>
                    <div class="terminales">
                        <span><?= esc($v['terminal_origen'] ?? '') ?></span>
                        <span><?= esc($v['terminal_destino'] ?? '') ?></span>
                    </div>
                    <div class="fecha-tag">Salida: <b><?= fecha_es($v['fecha']) ?></b></div>
                </div>

                <div class="viaje-cta">
                    <div class="precio-big"><?= soles($v['precio']) ?></div>
                    <div class="libres <?= (int) $v['disponibles'] <= 5 ? 'pocos' : '' ?>">
                        <?= (int) $v['disponibles'] ?> de <?= (int) $v['capacidad'] ?> libres
                    </div>
                    <?php if ($v['disponibles'] <= 0): ?>
                        <span class="nota">Agotado</span>
                    <?php elseif ($pasajero): ?>
                        <a class="boton verde chico" href="<?= base_url('comprar/' . $v['id']) ?>">Elegir asiento</a>
                    <?php else: ?>
                        <a class="boton suave chico" href="<?= base_url('login') ?>">Iniciar sesión</a>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <?php if ($pag['totalPaginas'] > 1): ?>
        <?php
        $pagParams = array_filter([
            'ruta'    => $filtro['ruta'] ?? null,
            'origen'  => $filtro['origen'] ?? null,
            'destino' => $filtro['destino'] ?? null,
            'empresa' => $filtro['empresa'] ?? null,
            'fecha'   => $filtro['fecha'] ?? null,
            'orden_v' => $ordenVAct !== 'hora' ? $ordenVAct : null,
        ]);
        $urlPag = static function (int $p) use ($pagParams): string {
            $q = $pagParams;
            $q['pagina'] = $p;

            return base_url('viajes?' . http_build_query($q));
        };
        $inicioP = max(1, $pag['pagina'] - 3);
        $finP    = min($pag['totalPaginas'], $pag['pagina'] + 3);
        ?>
        <div style="display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:22px; align-items:center;">
            <?php if ($pag['pagina'] > 1): ?>
                <a class="boton suave chico" href="<?= $urlPag($pag['pagina'] - 1) ?>">&laquo; Anterior</a>
            <?php endif ?>
            <?php for ($p = $inicioP; $p <= $finP; $p++): ?>
                <a class="boton chico <?= $p === $pag['pagina'] ? '' : 'suave' ?>" href="<?= $urlPag($p) ?>"><?= $p ?></a>
            <?php endfor ?>
            <?php if ($pag['pagina'] < $pag['totalPaginas']): ?>
                <a class="boton suave chico" href="<?= $urlPag($pag['pagina'] + 1) ?>">Siguiente &raquo;</a>
            <?php endif ?>
        </div>
    <?php endif ?>
<?php endif ?>

<?php if (! empty($conexiones)): ?>
    <section class="conexion-box">
        <?php if (empty($viajes)): ?>
            <p class="info" style="margin-top:0;">
                No encontramos un viaje directo de <b><?= esc($origenCon) ?></b> a <b><?= esc($destinoCon) ?></b><?= ! empty($filtro['fecha']) ? ' para esa fecha' : '' ?>,
                pero sí <b><?= count($conexiones) ?> opciones óptimas con 1 escala en la ruta</b>
                <?php if (! empty($escalasEvaluadas)): ?>
                    (vía <b><?= esc(implode(' / ', $escalasEvaluadas)) ?></b>)<?php endif ?><?= ! empty($conexionesData['fecha_flexible']) ? ' (mostrando fechas más cercanas disponibles)' : '' ?>.
            </p>
        <?php else: ?>
            <h2 style="margin-top:0;">Opciones óptimas con escala (<?= esc($origenCon) ?> &rarr; <?= esc($destinoCon) ?>)</h2>
        <?php endif ?>

        <div class="dni-chips" style="margin:0 0 14px; align-items:center;">
            <span class="nota" style="margin:0 4px 0 0;"><b>Ordenar combinaciones por:</b></span>
            <a class="chip <?= ($orden ?? 'optimo') === 'optimo' ? 'activo' : '' ?>" href="<?= $urlOrden('optimo') ?>">Óptima (Recomendada)</a>
            <a class="chip <?= ($orden ?? '') === 'barato' ? 'activo' : '' ?>" href="<?= $urlOrden('barato') ?>">Más barata</a>
            <a class="chip <?= ($orden ?? '') === 'rapido' ? 'activo' : '' ?>" href="<?= $urlOrden('rapido') ?>">Más rápida</a>
        </div>

        <?php foreach ($conexiones as $con): ?>
            <?php $t1 = $con['tramo1']; $t2 = $con['tramo2']; ?>
            <article class="conexion-card">
                <div class="conexion-head">
                    <div>
                        <div class="conexion-ruta">
                            <?= esc($t1['origen']) ?> &rarr; <?= esc($con['escala']) ?> &rarr; <?= esc($t2['destino']) ?>
                        </div>
                        <div class="conexion-meta">
                            Duración total: <b><?= number_format((float) $con['duracion_total_horas'], 1) ?> h</b>
                            &middot; Espera en <?= esc($con['escala']) ?>: <b><?= esc($formatoEspera((int) $con['espera_minutos'])) ?></b>
                            &middot; Desvío en ruta: <b>+<?= (int) $con['desvio_pct'] ?>%</b>
                        </div>
                        <?php if (! empty($con['etiquetas'])): ?>
                            <div class="conexion-badges">
                                <?php foreach ($con['etiquetas'] as $et): ?>
                                    <?php
                                    $cls = 'badge-opt';
                                    if (str_contains($et, 'barata')) {
                                        $cls = 'badge-barato';
                                    } elseif (str_contains($et, 'rápida')) {
                                        $cls = 'badge-rapido';
                                    }
                                    ?>
                                    <span class="<?= $cls ?>"><?= esc($et) ?></span>
                                <?php endforeach ?>
                            </div>
                        <?php endif ?>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:11px; color:var(--muted); font-weight:700; text-transform:uppercase;">Total combinado (2 tramos)</div>
                        <div class="precio-big" style="color:var(--accent);"><?= soles($con['precio_total']) ?></div>
                    </div>
                </div>

                <div class="conexion-tramos">
                    <?php foreach ([['num' => 1, 'v' => $t1], ['num' => 2, 'v' => $t2]] as $idx => $tr): ?>
                        <?php $tv = $tr['v']; ?>
                        <div class="tramo-card">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                                    <span style="font-size:11px; font-weight:800; color:var(--primary); text-transform:uppercase;">Tramo <?= $tr['num'] ?></span>
                                    <span class="empresa-badge" style="background: <?= esc($tv['empresa_color'] ?? '#1e293b') ?>;">
                                        <?= esc($tv['empresa'] ?? 'PerúBus') ?>
                                    </span>
                                </div>
                                <div class="horario">
                                    <div>
                                        <div style="font-size:18px; font-weight:800; color:var(--navy);"><?= hora_corta($tv['hora']) ?></div>
                                        <div style="font-weight:700; font-size:13px;"><?= esc($tv['origen']) ?></div>
                                    </div>
                                    <div class="duracion-line"><?= (int) $tv['duracion_horas'] ?> h</div>
                                    <div style="text-align:right;">
                                        <div style="font-size:18px; font-weight:800; color:var(--navy);">
                                            <?= esc($tv['hora_llegada'] ?? '') ?>
                                            <?php if (! empty($tv['dias_llegada']) && (int) $tv['dias_llegada'] > 0): ?>
                                                <span class="mas-dia">+<?= (int) $tv['dias_llegada'] ?>d</span>
                                            <?php endif ?>
                                        </div>
                                        <div style="font-weight:700; font-size:13px;"><?= esc($tv['destino']) ?></div>
                                    </div>
                                </div>
                                <div class="terminales">
                                    <span><?= esc($tv['terminal_origen'] ?? '') ?></span>
                                    <span><?= esc($tv['terminal_destino'] ?? '') ?></span>
                                </div>
                                <div class="fecha-tag">
                                    Salida: <b><?= fecha_es($tv['fecha']) ?></b> &middot;
                                    <?= esc($tv['servicio'] ?? '') ?> (Bus <?= esc($tv['bus']) ?>)
                                </div>
                            </div>

                            <div class="tramo-foot">
                                <div>
                                    <strong style="font-size:16px; color:var(--navy);"><?= soles($tv['precio']) ?></strong>
                                    <span class="libres <?= (int) $tv['disponibles'] <= 5 ? 'pocos' : '' ?>" style="margin:0 0 0 6px;">
                                        <?= (int) $tv['disponibles'] ?> libres
                                    </span>
                                </div>
                                <?php if ($pasajero): ?>
                                    <a class="boton verde chico" href="<?= base_url('comprar/' . $tv['id']) ?>">Comprar Tramo <?= $tr['num'] ?></a>
                                <?php else: ?>
                                    <a class="boton suave chico" href="<?= base_url('login') ?>">Iniciar sesión</a>
                                <?php endif ?>
                            </div>
                        </div>
                        <?php if ($idx === 0): ?>
                            <div class="escala-sep">
                                <span>Escala en</span>
                                <strong style="font-size:14px; margin:2px 0;"><?= esc($con['escala']) ?></strong>
                                <span>Espera: <?= esc($formatoEspera((int) $con['espera_minutos'])) ?></span>
                            </div>
                        <?php endif ?>
                    <?php endforeach ?>
                </div>
            </article>
        <?php endforeach ?>
    </section>
<?php endif ?>

<?= view('plantilla/pie') ?>
