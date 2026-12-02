<?= view('plantilla/cabecera') ?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-bottom:2px solid var(--border); padding-bottom:12px; margin-bottom:18px;">
    <h1 style="margin:0; border:0; padding:0;">MONITOR EN VIVO Y ESTADÍSTICAS DEL SISTEMA</h1>
    <a class="boton chico" href="<?= base_url('dashboard') ?>">Actualizar métricas</a>
</div>

<div class="sec-bar">
    <span class="sec-pill">CSRF activo (sesión)</span>
    <span class="sec-pill">Autenticación interna X-API-Key</span>
    <span class="sec-pill">Contraseñas bcrypt</span>
    <span class="sec-pill">Tolerancia a fallos + Compensación</span>
</div>

<h2 style="margin-top:0;">Estado de los 4 Microservicios</h2>
<div class="health-grid">
    <?php foreach ($salud as $s): ?>
        <div class="health-card <?= $s['activo'] ? '' : 'caido' ?>">
            <div class="health-top">
                <strong style="color:var(--navy); font-size:15px;">
                    <span class="<?= $s['activo'] ? 'dot-on' : 'dot-off' ?>"></span><?= esc($s['nombre']) ?>
                </strong>
                <span class="estado <?= $s['activo'] ? 'activo' : 'anulado' ?>" style="margin:0;">
                    <?= $s['activo'] ? 'ACTIVO' : 'CAÍDO' ?>
                </span>
            </div>
            <div style="font-size:12px; color:#334155; font-weight:600;"><?= esc($s['rol']) ?></div>
            <div class="nota" style="margin:6px 0 0;">
                Puerto <b>:<?= esc($s['puerto']) ?></b> &middot; BD <code><?= esc($s['bd']) ?></code><br>
                <?= $s['activo'] ? 'Latencia: <b>' . (int) $s['latencia_ms'] . ' ms</b>' : 'Error: <b>' . esc($s['error'] ?? 'No responde') . '</b>' ?>
            </div>
        </div>
    <?php endforeach ?>
</div>

<?php
$resWeb    = $web['resumen'];
$totPas    = $stats['pasajeros']['total_pasajeros'] ?? null;
$stViajes  = $stats['viajes'];
$stPagos   = $stats['pagos'];
?>
<div class="kpi-grid">
    <div class="kpi-card">
        <small>Pasajeros registrados</small>
        <div class="kpi-val"><?= $totPas !== null ? number_format((int) $totPas) : 'N/D' ?></div>
        <div class="kpi-sub">Fuente: ms-pasajeros</div>
    </div>
    <div class="kpi-card" style="background:linear-gradient(135deg,#312e81,#4338ca);">
        <small>Boletos activos</small>
        <div class="kpi-val"><?= number_format((int) $resWeb['activos']) ?></div>
        <div class="kpi-sub">Anulados: <?= number_format((int) $resWeb['anulados']) ?> (ms-web)</div>
    </div>
    <div class="kpi-card" style="background:linear-gradient(135deg,#065f46,#059669);">
        <small>Ingresos aprobados</small>
        <div class="kpi-val">S/ <?= number_format((float) ($stPagos['monto_aprobado'] ?? $resWeb['ingresos_activos']), 2) ?></div>
        <div class="kpi-sub">Pagos: <?= $stPagos !== null ? number_format((int) $stPagos['aprobados']) . ' aprobados' : 'ms-web respaldo' ?></div>
    </div>
    <div class="kpi-card" style="background:linear-gradient(135deg,#92400e,#d97706);">
        <small>Flota y ocupación</small>
        <div class="kpi-val"><?= $stViajes !== null ? number_format((float) $stViajes['ocupacion_pct'], 1) . '%' : 'N/D' ?></div>
        <div class="kpi-sub">
            <?= $stViajes !== null ? number_format((int) $stViajes['salidas']) . ' salidas · ' . (int) $stViajes['rutas'] . ' rutas' : 'ms-viajes caído' ?>
        </div>
    </div>
</div>

<?php
$maxEmp = max(1, (int) ($web['por_empresa'][0]['boletos'] ?? 1));
$maxRut = max(1, (int) ($web['top_rutas'][0]['boletos'] ?? 1));
$totPisos = 0;
foreach ($web['por_piso'] as $pp) {
    $totPisos += (int) $pp['cantidad'];
}
$totPisos = max(1, $totPisos);
$maxDia = 1;
foreach ($web['por_dia_dic'] as $dd) {
    if ((int) $dd['boletos'] > $maxDia) {
        $maxDia = (int) $dd['boletos'];
    }
}
?>

<div class="dash-grid">
    <section class="dash-panel">
        <h2>Boletos e ingresos por empresa (<?= count($web['por_empresa']) ?> empresas)</h2>
        <?php foreach ($web['por_empresa'] as $emp): ?>
            <?php
            $pct = round(((int) $emp['boletos'] / $maxEmp) * 100, 1);
            $col = $colores[$emp['empresa']] ?? '#3730a3';
            ?>
            <div class="bar-row">
                <div class="bar-head">
                    <strong><?= esc($emp['empresa']) ?></strong>
                    <span><b><?= number_format((int) $emp['boletos']) ?></b> boletos &middot; S/ <?= number_format((float) $emp['ingresos'], 2) ?></span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width:<?= $pct ?>%; background:<?= esc($col) ?>;"></div>
                </div>
            </div>
        <?php endforeach ?>
    </section>

    <div style="display:flex; flex-direction:column; gap:18px;">
        <section class="dash-panel">
            <h2>Top 10 rutas más demandadas</h2>
            <?php foreach ($web['top_rutas'] as $r): ?>
                <?php $pct = round(((int) $r['boletos'] / $maxRut) * 100, 1); ?>
                <div class="bar-row">
                    <div class="bar-head">
                        <span><b><?= esc($r['origen']) ?> &rarr; <?= esc($r['destino']) ?></b></span>
                        <span><?= number_format((int) $r['boletos']) ?> &middot; S/ <?= number_format((float) $r['ingresos'], 0) ?></span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:<?= $pct ?>%; background:#059669;"></div>
                    </div>
                </div>
            <?php endforeach ?>
        </section>

        <section class="dash-panel">
            <h2>Distribución por piso y métodos de pago</h2>
            <?php foreach ($web['por_piso'] as $pp): ?>
                <?php $pct = round(((int) $pp['cantidad'] / $totPisos) * 100, 1); ?>
                <div class="bar-row">
                    <div class="bar-head">
                        <strong><?= esc($pp['piso']) ?></strong>
                        <span><?= number_format((int) $pp['cantidad']) ?> (<?= $pct ?>%)</span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:<?= $pct ?>%; background:<?= $pp['piso'] === '1er Piso' ? '#d97706' : '#3730a3' ?>;"></div>
                    </div>
                </div>
            <?php endforeach ?>

            <?php if (! empty($stPagos['por_metodo'])): ?>
                <div style="border-top:1px solid var(--border); margin-top:12px; padding-top:10px;">
                    <div style="font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; margin-bottom:8px;">Pagos por método (ms-pagos)</div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <?php foreach ($stPagos['por_metodo'] as $mp): ?>
                            <span class="chip" style="cursor:default;">
                                <b><?= esc($mp['metodo']) ?>:</b> <?= number_format((int) $mp['cantidad']) ?> (S/ <?= number_format((float) $mp['monto'], 2) ?>)
                            </span>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>
        </section>
    </div>
</div>

<section class="dash-panel">
    <h2>Demanda diaria en Diciembre 2026 (<?= number_format((int) $resWeb['activos']) ?> boletos activos)</h2>
    <div class="cal-chart">
        <?php foreach ($web['por_dia_dic'] as $dd): ?>
            <?php $hPct = max(3, (int) round(((int) $dd['boletos'] / $maxDia) * 100)); ?>
            <div class="cal-col" title="<?= esc($dd['fecha']) ?>: <?= number_format((int) $dd['boletos']) ?> boletos">
                <div class="cal-bar" style="height:<?= $hPct ?>%;"></div>
                <span class="cal-lbl"><?= (int) $dd['dia'] ?></span>
            </div>
        <?php endforeach ?>
    </div>
    <p class="nota" style="margin:8px 0 0;">Pasa el cursor sobre cada barra para ver la cantidad exacta de boletos emitidos por día en diciembre.</p>
</section>

<?= view('plantilla/pie') ?>
