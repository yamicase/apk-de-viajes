<?= view('plantilla/cabecera') ?>

<h1>PANEL DEL PASAJERO</h1>

<?php
$partes = preg_split('/\s+/', trim((string) $pasajero['nombre'])) ?: [];
$ini    = strtoupper(mb_substr($partes[0] ?? 'U', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
?>
<div class="resumen-viaje">
    <div style="display:flex; align-items:center; gap:14px;">
        <div class="avatar-lg"><?= esc($ini) ?></div>
        <div>
            <div style="font-size:19px; font-weight:800; color:#0b192c;"><?= esc($pasajero['nombre']) ?></div>
            <div class="nota" style="margin:3px 0 0;">
                DNI: <b><?= esc($pasajero['dni']) ?></b> &middot; Teléfono: <b><?= esc($pasajero['telefono']) ?></b>
            </div>
        </div>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <span class="chip" style="cursor:default;">Activos: <?= count($activos) ?></span>
        <span class="chip" style="cursor:default;">Anulados: <?= count($historial) ?></span>
        <a class="boton verde" href="<?= base_url('viajes') ?>">Comprar nuevo pasaje</a>
    </div>
</div>

<h2>Pasajes activos</h2>
<?php if (empty($activos)): ?>
    <p class="info">Todavía no tienes pasajes activos. Explora las salidas disponibles para comprar tu boleto.</p>
<?php else: ?>
    <?php foreach ($activos as $p): ?>
        <div class="ticket-card">
            <div>
                <div style="font-size:12px; color:#64748b; font-weight:700;">
                    BOLETO #<?= (int) $p['id'] ?> &middot; <?= esc($p['empresa'] ?: 'PerúBus') ?>
                    <?php if (! empty($p['servicio'])): ?>
                        &middot; <?= esc($p['servicio']) ?>
                    <?php endif ?>
                </div>
                <div style="font-size:17px; font-weight:800; color:#0b192c; margin:3px 0;">
                    <?= esc($p['origen']) ?> &rarr; <?= esc($p['destino']) ?>
                </div>
                <?php if (! empty($p['terminal_origen'])): ?>
                    <div class="nota" style="margin:0;"><?= esc($p['terminal_origen']) ?> &rarr; <?= esc($p['terminal_destino']) ?></div>
                <?php endif ?>
            </div>
            <div>
                <div style="font-weight:700;"><?= fecha_es($p['fecha']) ?> &middot; <?= hora_corta($p['hora']) ?> h</div>
                <div class="nota" style="margin:3px 0 0;">
                    Asiento <b>#<?= (int) $p['asiento'] ?></b><?= ! empty($p['piso']) ? ' (' . esc($p['piso']) . ')' : '' ?> &middot; Bus <?= esc($p['bus']) ?> &middot; <b><?= soles($p['monto']) ?></b>
                </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end;">
                <a class="boton chico" href="<?= base_url('boleto/' . $p['id']) ?>">Ver boleto</a>
                <?php if ((int) $p['minutos_para_salir'] > 0): ?>
                    <a class="boton suave chico" href="<?= base_url('pasaje/cambiar-asiento/' . $p['id']) ?>">Cambiar asiento</a>
                <?php endif ?>
                <form method="post" action="<?= base_url('pasaje/anular/' . $p['id']) ?>" style="margin:0;"
                      onsubmit="return confirm('¿Anular este pasaje y reembolsar el pago?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="peligro chico">Anular</button>
                </form>
            </div>
        </div>
    <?php endforeach ?>
<?php endif ?>

<?php if (! empty($historial)): ?>
    <h2>Historial de pasajes anulados</h2>
    <table>
        <tr><th>Boleto</th><th>Empresa</th><th>Ruta</th><th>Fecha</th><th>Asiento</th><th>Monto</th><th>Anulado el</th></tr>
        <?php foreach ($historial as $p): ?>
            <tr>
                <td>#<?= $p['id'] ?></td>
                <td><?= esc($p['empresa'] ?: 'PerúBus') ?></td>
                <td><?= esc($p['origen']) ?> &rarr; <?= esc($p['destino']) ?></td>
                <td><?= fecha_es($p['fecha']) ?></td>
                <td>#<?= (int) $p['asiento'] ?></td>
                <td><?= soles($p['monto']) ?></td>
                <td><?= $p['fecha_anulacion'] ? date('d/m/Y H:i', strtotime($p['fecha_anulacion'])) : '-' ?></td>
            </tr>
        <?php endforeach ?>
    </table>
<?php endif ?>

<?= view('plantilla/pie') ?>
