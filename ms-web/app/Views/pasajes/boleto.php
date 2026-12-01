<?= view('plantilla/cabecera') ?>

<h1>BOLETO ELECTRÓNICO DE VIAJE</h1>

<div class="boleto">
    <div class="boleto-head">
        <div>
            <div style="font-size:19px; font-weight:800;"><?= esc($pasaje['empresa'] ?: 'PerúBus') ?></div>
            <?php if (! empty($pasaje['servicio'])): ?>
                <div style="font-size:12px; opacity:.88;"><?= esc($pasaje['servicio']) ?> &middot; Bus <?= esc($pasaje['bus']) ?></div>
            <?php endif ?>
        </div>
        <div style="text-align:right;">
            <div style="font-size:12px; opacity:.85;">BOLETO N° <?= str_pad((string) $pasaje['id'], 6, '0', STR_PAD_LEFT) ?></div>
            <span class="estado <?= $pasaje['estado'] === 'ACTIVO' ? 'activo' : 'anulado' ?>"><?= esc($pasaje['estado']) ?></span>
        </div>
    </div>

    <div class="boleto-body">
        <div class="boleto-ruta">
            <div>
                <?= esc($pasaje['origen']) ?> &rarr; <?= esc($pasaje['destino']) ?>
                <?php if (! empty($pasaje['terminal_origen'])): ?>
                    <div class="nota" style="margin:4px 0 0; font-weight:400;">
                        Embarque: <b><?= esc($pasaje['terminal_origen']) ?></b> &rarr; Llegada: <b><?= esc($pasaje['terminal_destino']) ?></b>
                    </div>
                <?php endif ?>
            </div>
            <div style="background:#eef2ff; color:#3730a3; padding:8px 16px; border-radius:9px; font-size:16px; border:1px solid #c7d2fe;">
                Asiento #<?= (int) $pasaje['asiento'] ?><?= ! empty($pasaje['piso']) ? ' · ' . esc($pasaje['piso']) : '' ?>
            </div>
        </div>

        <div class="boleto-grid">
            <div class="b-dato"><small>Pasajero</small><span><?= esc($pasaje['nombre']) ?></span></div>
            <div class="b-dato"><small>DNI</small><span><?= esc($pasaje['dni']) ?></span></div>
            <div class="b-dato"><small>Fecha de viaje</small><span><?= fecha_es($pasaje['fecha']) ?></span></div>
            <div class="b-dato"><small>Hora de embarque</small><span><?= hora_corta($pasaje['hora']) ?> h</span></div>
            <div class="b-dato"><small>Bus asignado</small><span><?= esc($pasaje['bus']) ?></span></div>
            <div class="b-dato"><small>Importe pagado</small><span><?= soles($pasaje['monto']) ?></span></div>
            <div class="b-dato"><small>Código de pago</small><span><?= esc($pasaje['codigo_pago'] ?? '-') ?></span></div>
        </div>
    </div>

    <div class="boleto-foot">
        <span>Presenta este boleto electrónico y tu DNI físico 30 minutos antes de la salida.</span>
        <svg width="130" height="24" viewBox="0 0 130 24" aria-hidden="true">
            <rect x="0" y="2" width="3" height="20" fill="#0b192c"/><rect x="5" y="2" width="1" height="20" fill="#0b192c"/>
            <rect x="9" y="2" width="4" height="20" fill="#0b192c"/><rect x="16" y="2" width="2" height="20" fill="#0b192c"/>
            <rect x="21" y="2" width="1" height="20" fill="#0b192c"/><rect x="25" y="2" width="3" height="20" fill="#0b192c"/>
            <rect x="31" y="2" width="2" height="20" fill="#0b192c"/><rect x="36" y="2" width="5" height="20" fill="#0b192c"/>
            <rect x="44" y="2" width="1" height="20" fill="#0b192c"/><rect x="48" y="2" width="3" height="20" fill="#0b192c"/>
            <rect x="54" y="2" width="2" height="20" fill="#0b192c"/><rect x="59" y="2" width="4" height="20" fill="#0b192c"/>
            <rect x="66" y="2" width="1" height="20" fill="#0b192c"/><rect x="70" y="2" width="3" height="20" fill="#0b192c"/>
            <rect x="76" y="2" width="2" height="20" fill="#0b192c"/><rect x="81" y="2" width="4" height="20" fill="#0b192c"/>
            <rect x="88" y="2" width="1" height="20" fill="#0b192c"/><rect x="92" y="2" width="3" height="20" fill="#0b192c"/>
            <rect x="98" y="2" width="2" height="20" fill="#0b192c"/><rect x="103" y="2" width="5" height="20" fill="#0b192c"/>
            <rect x="111" y="2" width="2" height="20" fill="#0b192c"/><rect x="116" y="2" width="3" height="20" fill="#0b192c"/>
            <rect x="122" y="2" width="4" height="20" fill="#0b192c"/>
        </svg>
    </div>
</div>

<p class="acciones" style="display:flex; gap:10px; flex-wrap:wrap;">
    <button type="button" onclick="window.print()">Imprimir boleto</button>
    <a class="boton claro" href="<?= base_url('mi-panel') ?>">Volver al panel</a>
</p>

<?= view('plantilla/pie') ?>
