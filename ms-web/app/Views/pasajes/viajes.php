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
    <div class="f-campo">
        <label for="f-origen">Origen (Salida)</label>
        <input type="text" name="origen" id="f-origen" list="lista-origenes" value="<?= esc($filtro['origen'] ?? '') ?>" placeholder="Ej: Lima" autocomplete="off">
    </div>
    <div class="f-campo">
        <label for="f-destino">Destino (Llegada)</label>
        <input type="text" name="destino" id="f-destino" list="lista-destinos" value="<?= esc($filtro['destino'] ?? '') ?>" placeholder="Ej: Cusco" autocomplete="off">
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
$baseParams = array_filter([
    'ruta'    => $filtro['ruta'] ?? null,
    'origen'  => $filtro['origen'] ?? null,
    'destino' => $filtro['destino'] ?? null,
    'empresa' => $filtro['empresa'] ?? null,
]);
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

<?php if (empty($viajes)): ?>
    <p class="info">No hay salidas disponibles con esos filtros.</p>
<?php else: ?>
    <?php
    $pag   = $paginacion ?? ['pagina' => 1, 'totalPaginas' => 1, 'total' => count($viajes), 'porPagina' => count($viajes)];
    $desde = ($pag['pagina'] - 1) * $pag['porPagina'] + 1;
    $hasta = $desde + count($viajes) - 1;
    ?>
    <p class="nota">
        Mostrando <b><?= $desde ?>&ndash;<?= $hasta ?></b> de <b><?= (int) $pag['total'] ?></b> salidas disponibles
        <?php if ($pag['totalPaginas'] > 1): ?>
            (Página <?= (int) $pag['pagina'] ?> de <?= (int) $pag['totalPaginas'] ?>)
        <?php endif ?>
    </p>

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

<?= view('plantilla/pie') ?>
