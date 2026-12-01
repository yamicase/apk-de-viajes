<?= view('plantilla/cabecera') ?>

<h1>ELIGE TU ASIENTO Y PAGA</h1>

<?php if (! empty($error)): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endif ?>
<p class="error" id="error-asiento" style="display:none;">Elige un asiento disponible en el mapa antes de pagar.</p>

<?php
$cap        = (int) $viaje['capacidad'];
$piso1      = (int) ($viaje['asientos_piso1'] ?? 0);
$dosPisos   = $piso1 > 0 && $piso1 < $cap;
$asientoOld = (int) ($old['asiento'] ?? 0);
$pisoOld    = ($dosPisos && $asientoOld > $piso1) ? '2do Piso' : '1er Piso';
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
        <div class="precio-big"><?= soles($viaje['precio']) ?></div>
    </div>
</div>

<form method="post" action="<?= base_url('comprar/confirmar') ?>" id="form-compra">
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
                        <div class="piso-titulo">1er Piso &middot; Salón VIP (2+1)</div>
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
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>" data-piso="1er Piso"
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
                        <div class="piso-titulo">2do Piso &middot; Panorámico (2+2)</div>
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
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>" data-piso="2do Piso"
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
                        <div class="piso-titulo">1er Piso &middot; Bus Panorámico (2+2)</div>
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
                                            <input type="radio" name="asiento" id="a<?= $n ?>" value="<?= $n ?>" data-piso="1er Piso"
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
                    <?= $asientoOld > 0 ? "Asiento elegido: #$asientoOld ($pisoOld)" : 'Ningún asiento seleccionado' ?>
                </span>
            </div>
        </div>

        <div class="pago-box">
            <h2 style="margin-top:0;">Pago con tarjeta</h2>
            <div class="fila">
                <label for="titular">Titular de la tarjeta</label>
                <input type="text" name="titular" id="titular" maxlength="100" value="<?= esc($old['titular'] ?? $pasajero['nombre']) ?>" required>
            </div>
            <div class="fila">
                <label for="tarjeta">Número de tarjeta (16 dígitos)</label>
                <input type="text" name="tarjeta" id="tarjeta" maxlength="19" inputmode="numeric" placeholder="4125 1257 8568 5345" required>
            </div>
            <p class="nota">Pago simulado de práctica: sirve cualquier número de 16 dígitos. Si termina en 0, el banco lo rechaza (HTTP 402) y el asiento se libera automáticamente.</p>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
                <button type="submit" class="boton verde">Pagar <?= soles($viaje['precio']) ?></button>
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
    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            var piso = r.getAttribute('data-piso') || '1er Piso';
            badge.textContent = 'Asiento elegido: #' + r.value + ' (' + piso + ')';
            err.style.display = 'none';
        });
    });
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
