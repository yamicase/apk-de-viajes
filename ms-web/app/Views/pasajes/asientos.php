<?= view('plantilla/cabecera') ?>

<h1>ELIGE TU ASIENTO Y PAGA</h1>

<?php if (! empty($error)): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endif ?>
<p class="error" id="error-asiento" style="display:none;">Elige un asiento disponible en el mapa antes de pagar.</p>

<?php
$cap          = (int) $viaje['capacidad'];
$piso1        = (int) ($viaje['asientos_piso1'] ?? 0);
$dosPisos     = $piso1 > 0 && $piso1 < $cap;
$precioBase   = round((float) $viaje['precio'], 2);
$precioVip    = $dosPisos ? round($precioBase * 1.20, 2) : $precioBase;
$asientoOld   = (int) ($old['asiento'] ?? 0);
$pisoOld      = ($dosPisos && $asientoOld > $piso1) ? '2do Piso' : '1er Piso';
$precioActual = ($asientoOld > 0 && $dosPisos && $asientoOld <= $piso1) ? $precioVip : $precioBase;
$metodoOld    = strtoupper((string) ($old['metodo_pago'] ?? 'TARJETA'));
if (! in_array($metodoOld, ['TARJETA', 'YAPE', 'PLIN'], true)) {
    $metodoOld = 'TARJETA';
}
?>

<div class="resumen-viaje">
    <div>
        <span class="empresa-badge" style="background: <?= esc($viaje['empresa_color'] ?? '#1e293b') ?>;">
            <?= esc($viaje['empresa'] ?? 'PerúBus') ?>
        </span>
        <span class="servicio-pill"><?= esc($viaje['servicio'] ?? 'Estándar') ?></span>
        <span class="servicio-pill"><?= $dosPisos ? '2 Pisos' : '1 Piso' ?> &middot; <?= $cap ?> asientos</span>
        <div style="font-size:19px; font-weight:800; color:#0b192c; margin-top:8px;">
            <?= esc($viaje['origen']) ?> &rarr; <?= esc($viaje['destino']) ?>
        </div>
        <div class="nota" style="margin:4px 0 0;">
            <?= esc($viaje['terminal_origen'] ?? '') ?> &rarr; <?= esc($viaje['terminal_destino'] ?? '') ?>
        </div>
    </div>
    <div style="text-align:right;">
        <div><b><?= fecha_es($viaje['fecha']) ?></b> &middot; <?= hora_corta($viaje['hora']) ?> &rarr; <?= esc($viaje['hora_llegada'] ?? '') ?> (<?= (int) $viaje['duracion_horas'] ?> h)</div>
        <div class="nota" style="margin:3px 0;">Bus <?= esc($viaje['bus']) ?> &middot; Pasajero: <?= esc($pasajero['nombre']) ?> (DNI <?= esc($pasajero['dni']) ?>)</div>
        <div class="precio-big" id="precio-resumen"><?= soles($precioActual) ?></div>
        <?php if ($dosPisos): ?>
            <div class="nota" style="margin:2px 0 0;">
                2do Piso: <b><?= soles($precioBase) ?></b> &middot; 1er Piso VIP: <b><?= soles($precioVip) ?></b>
            </div>
        <?php endif ?>
    </div>
</div>

<form method="post" action="<?= base_url('comprar/confirmar') ?>" id="form-compra">
    <?= csrf_field() ?>
    <input type="hidden" name="viaje_id" value="<?= (int) $viaje['id'] ?>">

    <div class="compra-grid">
        <div>
            <h2 style="margin-top:0;">Mapa de asientos del bus</h2>
            <div class="leyenda">
                <span><span class="ley-dot" style="background:#dcfce7; border:1px solid #4ade80;"></span>Libre</span>
                <span><span class="ley-dot" style="background:#e2e8f0; border:1px solid #cbd5e1;"></span>Ocupado</span>
                <span><span class="ley-dot" style="background:#3730a3;"></span>Tu elección</span>
            </div>

            <div class="pisos-grid">
                <?php if ($dosPisos): ?>
                    <!-- 1ER PISO: VIP (2 + pasillo + 1) -->
                    <div class="piso-box">
                        <div class="piso-titulo">
                            1er Piso &middot; Salón VIP (2+1)
                            <span class="vip-tag"><?= soles($precioVip) ?> (+20%)</span>
                        </div>
                        <div class="bus">
                            <div class="cabina">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 14v7M4.5 9.5l6 2M19.5 9.5l-6 2"/>
                                </svg>
                                <span>Conductor</span>
                            </div>
                            <?php $filas1 = (int) ceil($piso1 / 3); ?>
                            <?php for ($f = 0; $f < $filas1; $f++): ?>
                                <div class="fila-asientos">
                                    <?php for ($c = 1; $c <= 3; $c++): ?>
                                        <?php
                                        $n = $f * 3 + $c;
                                        if ($n > $piso1) {
                                            break;
                                        }
                                        $ocupado = in_array($n, $ocupados, true);
                                        ?>
                                        <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                        <div class="asiento <?= $ocupado ? 'ocupado' : '' ?>">
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>"
                                                   data-piso="1er Piso VIP"
                                                   data-precio="<?= number_format($precioVip, 2, '.', '') ?>"
                                                <?= $ocupado ? 'disabled' : '' ?>
                                                <?= $asientoOld === $n ? 'checked' : '' ?>>
                                            <label for="a<?= $n ?>"><?= $n ?></label>
                                        </div>
                                    <?php endfor ?>
                                </div>
                            <?php endfor ?>
                            <div class="bus-extras">Escalera &middot; SS.HH.</div>
                        </div>
                    </div>

                    <!-- 2DO PISO: Panorámico (2 + pasillo + 2) -->
                    <div class="piso-box">
                        <div class="piso-titulo">2do Piso &middot; Panorámico (2+2) &middot; <?= soles($precioBase) ?></div>
                        <div class="bus">
                            <div class="cabina">
                                <span>Vista Panorámica &middot; Asientos <?= $piso1 + 1 ?>&ndash;<?= $cap ?></span>
                            </div>
                            <?php
                            $cant2  = $cap - $piso1;
                            $filas2 = (int) ceil($cant2 / 4);
                            ?>
                            <?php for ($f = 0; $f < $filas2; $f++): ?>
                                <div class="fila-asientos">
                                    <?php for ($c = 1; $c <= 4; $c++): ?>
                                        <?php
                                        $n = $piso1 + $f * 4 + $c;
                                        if ($n > $cap) {
                                            break;
                                        }
                                        $ocupado = in_array($n, $ocupados, true);
                                        ?>
                                        <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                        <div class="asiento <?= $ocupado ? 'ocupado' : '' ?>">
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>"
                                                   data-piso="2do Piso"
                                                   data-precio="<?= number_format($precioBase, 2, '.', '') ?>"
                                                <?= $ocupado ? 'disabled' : '' ?>
                                                <?= $asientoOld === $n ? 'checked' : '' ?>>
                                            <label for="a<?= $n ?>"><?= $n ?></label>
                                        </div>
                                    <?php endfor ?>
                                </div>
                            <?php endfor ?>
                            <div class="bus-extras">Escalera de bajada</div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- 1 SOLO PISO (2 + pasillo + 2) -->
                    <div class="piso-box">
                        <div class="piso-titulo">1er Piso &middot; Bus Panorámico (2+2) &middot; <?= soles($precioBase) ?></div>
                        <div class="bus">
                            <div class="cabina">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 14v7M4.5 9.5l6 2M19.5 9.5l-6 2"/>
                                </svg>
                                <span>Conductor / Frente</span>
                            </div>
                            <?php $filas = (int) ceil($cap / 4); ?>
                            <?php for ($f = 0; $f < $filas; $f++): ?>
                                <div class="fila-asientos">
                                    <?php for ($c = 1; $c <= 4; $c++): ?>
                                        <?php
                                        $n = $f * 4 + $c;
                                        if ($n > $cap) {
                                            break;
                                        }
                                        $ocupado = in_array($n, $ocupados, true);
                                        ?>
                                        <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                        <div class="asiento <?= $ocupado ? 'ocupado' : '' ?>">
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>"
                                                   data-piso="1er Piso"
                                                   data-precio="<?= number_format($precioBase, 2, '.', '') ?>"
                                                <?= $ocupado ? 'disabled' : '' ?>
                                                <?= $asientoOld === $n ? 'checked' : '' ?>>
                                            <label for="a<?= $n ?>"><?= $n ?></label>
                                        </div>
                                    <?php endfor ?>
                                </div>
                            <?php endfor ?>
                            <div class="bus-extras">SS.HH. Posterior</div>
                        </div>
                    </div>
                <?php endif ?>
            </div>

            <div>
                <span class="asiento-badge" id="asiento-elegido">
                    <?= $asientoOld > 0 ? "Asiento elegido: #$asientoOld ($pisoOld) · " . soles($precioActual) : 'Ningún asiento seleccionado' ?>
                </span>
            </div>
        </div>

        <div class="pago-box">
            <h2 style="margin-top:0;">Método de pago</h2>
            <div class="metodo-tabs">
                <div class="metodo-tab">
                    <input type="radio" name="metodo_pago" id="mp-tarjeta" value="TARJETA" <?= $metodoOld === 'TARJETA' ? 'checked' : '' ?>>
                    <label for="mp-tarjeta"><span>Tarjeta</span><small>Débito / Crédito</small></label>
                </div>
                <div class="metodo-tab yape">
                    <input type="radio" name="metodo_pago" id="mp-yape" value="YAPE" <?= $metodoOld === 'YAPE' ? 'checked' : '' ?>>
                    <label for="mp-yape"><span>Yape</span><small>Billetera BCP</small></label>
                </div>
                <div class="metodo-tab plin">
                    <input type="radio" name="metodo_pago" id="mp-plin" value="PLIN" <?= $metodoOld === 'PLIN' ? 'checked' : '' ?>>
                    <label for="mp-plin"><span>Plin</span><small>BBVA / Interbank</small></label>
                </div>
            </div>

            <div class="fila">
                <label for="titular">Titular del pago</label>
                <input type="text" name="titular" id="titular" maxlength="100" value="<?= esc($old['titular'] ?? $pasajero['nombre']) ?>" required>
            </div>

            <div id="campos-tarjeta" <?= $metodoOld !== 'TARJETA' ? 'style="display:none;"' : '' ?>>
                <div class="fila">
                    <label for="tarjeta">Número de tarjeta (16 dígitos)</label>
                    <input type="text" name="tarjeta" id="tarjeta" maxlength="19" inputmode="numeric" placeholder="4125 1257 8568 5345" <?= $metodoOld === 'TARJETA' ? 'required' : '' ?>>
                </div>
                <p class="nota">Pago simulado con tarjeta: termina en <b>0</b> simula rechazo bancario (HTTP 402) y libera el asiento.</p>
            </div>

            <div id="campos-billetera" <?= $metodoOld === 'TARJETA' ? 'style="display:none;"' : '' ?>>
                <div class="fila">
                    <label for="celular">Número de celular afiliado (9 dígitos)</label>
                    <input type="text" name="celular" id="celular" maxlength="9" inputmode="numeric" value="<?= esc($old['celular'] ?? ($pasajero['telefono'] ?? '')) ?>" placeholder="987654321" <?= $metodoOld !== 'TARJETA' ? 'required' : '' ?>>
                </div>
                <div class="fila">
                    <label for="codigo_aprobacion">Código de aprobación (6 dígitos)</label>
                    <input type="text" name="codigo_aprobacion" id="codigo_aprobacion" maxlength="6" inputmode="numeric" placeholder="Ej: 482910" <?= $metodoOld !== 'TARJETA' ? 'required' : '' ?>>
                </div>
                <p class="nota">Pago simulado Yape / Plin: código <b>000000</b> simula rechazo (HTTP 402) y libera el asiento.</p>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
                <button type="submit" class="boton verde" id="btn-pagar">Pagar <?= soles($precioActual) ?></button>
                <a class="boton claro" href="<?= base_url('viajes') ?>">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="asiento"]');
    var badge = document.getElementById('asiento-elegido');
    var err = document.getElementById('error-asiento');
    var precioResumen = document.getElementById('precio-resumen');
    var btnPagar = document.getElementById('btn-pagar');

    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            var piso = r.getAttribute('data-piso') || '1er Piso';
            var p = parseFloat(r.getAttribute('data-precio') || '<?= number_format($precioBase, 2, '.', '') ?>');
            var textoPrecio = 'S/ ' + p.toFixed(2);
            badge.textContent = 'Asiento elegido: #' + r.value + ' (' + piso + ') · ' + textoPrecio;
            precioResumen.textContent = textoPrecio;
            btnPagar.textContent = 'Pagar ' + textoPrecio;
            err.style.display = 'none';
        });
    });

    var metodos = document.querySelectorAll('input[name="metodo_pago"]');
    var cTarjeta = document.getElementById('campos-tarjeta');
    var cBilletera = document.getElementById('campos-billetera');
    var inTarjeta = document.getElementById('tarjeta');
    var inCelular = document.getElementById('celular');
    var inCodigo = document.getElementById('codigo_aprobacion');

    function syncMetodo() {
        var sel = document.querySelector('input[name="metodo_pago"]:checked');
        var esTarjeta = !sel || sel.value === 'TARJETA';
        cTarjeta.style.display = esTarjeta ? '' : 'none';
        cBilletera.style.display = esTarjeta ? 'none' : '';
        inTarjeta.required = esTarjeta;
        inCelular.required = !esTarjeta;
        inCodigo.required = !esTarjeta;
    }
    metodos.forEach(function (m) {
        m.addEventListener('change', syncMetodo);
    });
    syncMetodo();

    document.getElementById('form-compra').addEventListener('submit', function (e) {
        var seleccionado = document.querySelector('input[name="asiento"]:checked');
        if (!seleccionado) {
            e.preventDefault();
            err.style.display = 'block';
            err.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
})();
</script>

<?= view('plantilla/pie') ?>
