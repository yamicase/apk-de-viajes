<?= view('plantilla/cabecera') ?>

<h1>CAMBIAR ASIENTO DEL BOLETO #<?= str_pad((string) $pasaje['id'], 6, '0', STR_PAD_LEFT) ?></h1>

<?php if (! empty($error)): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endif ?>
<p class="error" id="error-cambio" style="display:none;">Elige un asiento libre en tu piso antes de confirmar el cambio.</p>

<?php
$cap           = (int) $viaje['capacidad'];
$piso1         = (int) ($viaje['asientos_piso1'] ?? 0);
$dosPisos      = $piso1 > 0 && $piso1 < $cap;
$asientoActual = (int) $pasaje['asiento'];
$pisoActual    = ($dosPisos && $asientoActual <= $piso1) ? '1er Piso' : '2do Piso';
?>

<div class="resumen-viaje">
    <div>
        <span class="empresa-badge" style="background: <?= esc($viaje['empresa_color'] ?? '#1e293b') ?>;">
            <?= esc($viaje['empresa'] ?? 'PerúBus') ?>
        </span>
        <span class="servicio-pill"><?= esc($viaje['servicio'] ?? 'Estándar') ?></span>
        <div style="font-size:19px; font-weight:800; color:#0b192c; margin-top:8px;">
            <?= esc($viaje['origen']) ?> &rarr; <?= esc($viaje['destino']) ?>
        </div>
        <div class="nota" style="margin:4px 0 0;">
            <?= fecha_es($viaje['fecha']) ?> &middot; <?= hora_corta($viaje['hora']) ?> h &middot; Bus <?= esc($viaje['bus']) ?>
        </div>
    </div>
    <div style="text-align:right;">
        <div style="font-size:12px; color:var(--muted); font-weight:700; text-transform:uppercase;">Asiento actual</div>
        <div class="precio-big">#<?= $asientoActual ?> (<?= $dosPisos ? esc($pisoActual) : '1er Piso' ?>)</div>
        <div class="nota" style="margin:2px 0 0;">Cambio gratuito dentro del mismo piso</div>
    </div>
</div>

<form method="post" action="<?= base_url('pasaje/cambiar-asiento/' . (int) $pasaje['id']) ?>" id="form-cambio" style="margin-top:18px;">
    <?= csrf_field() ?>
    <div class="leyenda">
        <span><span class="ley-dot" style="background:#dcfce7; border:1px solid #4ade80;"></span>Libre</span>
        <span><span class="ley-dot" style="background:#fef3c7; border:1px solid #f59e0b;"></span>Tu asiento actual (#<?= $asientoActual ?>)</span>
        <span><span class="ley-dot" style="background:#3730a3;"></span>Nuevo asiento</span>
        <span><span class="ley-dot" style="background:#e2e8f0; border:1px solid #cbd5e1;"></span>Ocupado / Otro piso</span>
    </div>

    <div class="pisos-grid">
        <?php if ($dosPisos): ?>
            <!-- 1ER PISO -->
            <div class="piso-box">
                <div class="piso-titulo">
                    1er Piso &middot; Salón VIP (2+1)
                    <?= $pisoActual !== '1er Piso' ? '<span class="nota">(solo lectura)</span>' : '' ?>
                </div>
                <div class="bus">
                    <div class="cabina"><span>Conductor</span></div>
                    <?php $filas1 = (int) ceil($piso1 / 3); ?>
                    <?php for ($f = 0; $f < $filas1; $f++): ?>
                        <div class="fila-asientos">
                            <?php for ($c = 1; $c <= 3; $c++): ?>
                                <?php
                                $n = $f * 3 + $c;
                                if ($n > $piso1) {
                                    break;
                                }
                                $esActual  = ($n === $asientoActual);
                                $otroPiso  = ($pisoActual !== '1er Piso');
                                $ocupado   = in_array($n, $ocupados, true);
                                $clase     = $esActual ? 'actual' : ($otroPiso ? 'otro-piso' : ($ocupado ? 'ocupado' : ''));
                                $deshab    = $esActual || $otroPiso || $ocupado;
                                ?>
                                <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                <div class="asiento <?= $clase ?>">
                                    <input type="radio" name="asiento" id="ca<?= $n ?>" value="<?= $n ?>" data-piso="1er Piso" <?= $deshab ? 'disabled' : '' ?>>
                                    <label for="ca<?= $n ?>"><?= $n ?></label>
                                </div>
                            <?php endfor ?>
                        </div>
                    <?php endfor ?>
                    <div class="bus-extras">Escalera &middot; SS.HH.</div>
                </div>
            </div>

            <!-- 2DO PISO -->
            <div class="piso-box">
                <div class="piso-titulo">
                    2do Piso &middot; Panorámico (2+2)
                    <?= $pisoActual !== '2do Piso' ? '<span class="nota">(solo lectura)</span>' : '' ?>
                </div>
                <div class="bus">
                    <div class="cabina"><span>Vista Panorámica &middot; Asientos <?= $piso1 + 1 ?>&ndash;<?= $cap ?></span></div>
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
                                $esActual  = ($n === $asientoActual);
                                $otroPiso  = ($pisoActual !== '2do Piso');
                                $ocupado   = in_array($n, $ocupados, true);
                                $clase     = $esActual ? 'actual' : ($otroPiso ? 'otro-piso' : ($ocupado ? 'ocupado' : ''));
                                $deshab    = $esActual || $otroPiso || $ocupado;
                                ?>
                                <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                <div class="asiento <?= $clase ?>">
                                    <input type="radio" name="asiento" id="ca<?= $n ?>" value="<?= $n ?>" data-piso="2do Piso" <?= $deshab ? 'disabled' : '' ?>>
                                    <label for="ca<?= $n ?>"><?= $n ?></label>
                                </div>
                            <?php endfor ?>
                        </div>
                    <?php endfor ?>
                    <div class="bus-extras">Escalera de bajada</div>
                </div>
            </div>
        <?php else: ?>
            <div class="piso-box">
                <div class="piso-titulo">1er Piso &middot; Bus Panorámico (2+2)</div>
                <div class="bus">
                    <div class="cabina"><span>Conductor / Frente</span></div>
                    <?php $filas = (int) ceil($cap / 4); ?>
                    <?php for ($f = 0; $f < $filas; $f++): ?>
                        <div class="fila-asientos">
                            <?php for ($c = 1; $c <= 4; $c++): ?>
                                <?php
                                $n = $f * 4 + $c;
                                if ($n > $cap) {
                                    break;
                                }
                                $esActual = ($n === $asientoActual);
                                $ocupado  = in_array($n, $ocupados, true);
                                $clase    = $esActual ? 'actual' : ($ocupado ? 'ocupado' : '');
                                ?>
                                <?php if ($c === 3): ?><span class="pasillo"></span><?php endif ?>
                                <div class="asiento <?= $clase ?>">
                                    <input type="radio" name="asiento" id="ca<?= $n ?>" value="<?= $n ?>" data-piso="1er Piso" <?= ($esActual || $ocupado) ? 'disabled' : '' ?>>
                                    <label for="ca<?= $n ?>"><?= $n ?></label>
                                </div>
                            <?php endfor ?>
                        </div>
                    <?php endfor ?>
                    <div class="bus-extras">SS.HH. Posterior</div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div style="margin:10px 0 18px;">
        <span class="asiento-badge" id="cambio-elegido">Ningún asiento nuevo seleccionado</span>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="submit" class="boton verde">Confirmar cambio de asiento</button>
        <a class="boton claro" href="<?= base_url('mi-panel') ?>">Volver al panel</a>
    </div>
</form>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="asiento"]');
    var badge = document.getElementById('cambio-elegido');
    var err = document.getElementById('error-cambio');
    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            var piso = r.getAttribute('data-piso') || '1er Piso';
            badge.textContent = 'Nuevo asiento elegido: #' + r.value + ' (' + piso + ')';
            err.style.display = 'none';
        });
    });
    document.getElementById('form-cambio').addEventListener('submit', function (e) {
        if (!document.querySelector('input[name="asiento"]:checked')) {
            e.preventDefault();
            err.style.display = 'block';
            err.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
})();
</script>

<?= view('plantilla/pie') ?>
