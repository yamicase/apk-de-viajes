<?php helper('formato'); ?>
<?php
$usuarioSesion = session('usuario');
$logueado      = is_array($usuarioSesion) && ! empty($usuarioSesion['dni']);
$iniciales     = '';
$nombreCorto   = '';
if ($logueado) {
    $partes      = preg_split('/\s+/', trim((string) $usuarioSesion['nombre'])) ?: [];
    $nombreCorto = implode(' ', array_slice($partes, 0, 2));
    $iniciales   = strtoupper(
        mb_substr($partes[0] ?? 'U', 0, 1) . mb_substr($partes[1] ?? '', 0, 1)
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PerúBus Terminal · Venta de Pasajes Interprovinciales</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --navy: #0b192c;
            --navy-mid: #162d4c;
            --primary: #3730a3;
            --primary-hover: #312e81;
            --primary-soft: #eef2ff;
            --accent: #059669;
            --accent-hover: #047857;
            --amber: #d97706;
            --danger: #dc2626;
            --danger-hover: #b91c1c;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --radius: 14px;
            --shadow-sm: 0 2px 8px rgba(15, 23, 42, .05);
            --shadow-md: 0 10px 28px rgba(15, 23, 42, .08);
        }
        * { box-sizing: border-box; }
        html, body { min-height: 100%; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background:
                linear-gradient(180deg, rgba(11, 25, 44, .46) 0%, rgba(15, 23, 42, .64) 100%),
                url('<?= base_url('img/fondo-bus.jpg') ?>') center center / cover no-repeat fixed;
            margin: 0;
            color: var(--text);
            display: flex;
            flex-direction: column;
            line-height: 1.45;
        }
        a { color: var(--primary); }

        /* Topbar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(11, 25, 44, .96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(255, 255, 255, .08);
            color: #fff;
            padding: 12px clamp(18px, 3vw, 44px);
        }
        .topbar-in {
            max-width: none;
            width: 100%;
            margin: auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            color: #fff;
            text-decoration: none;
        }
        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #4f46e5, #059669);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(79, 70, 229, .35);
        }
        .brand-text strong { font-size: 17px; display: block; line-height: 1.15; letter-spacing: .2px; }
        .brand-text small { font-size: 11px; color: #94a3b8; font-weight: 500; display: block; }
        .nav { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .nav a {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 13px;
            border-radius: 999px;
            transition: background .15s, color .15s;
        }
        .nav a:hover { background: rgba(255, 255, 255, .1); color: #fff; }
        .nav a.cta-nav { background: var(--accent); color: #fff; }
        .nav a.cta-nav:hover { background: var(--accent-hover); }
        .user-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .14);
            padding: 4px 12px 4px 5px !important;
            color: #fff !important;
        }
        .avatar-xs {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #10b981);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-logout-top {
            background: rgba(239, 68, 68, .18);
            color: #fecaca;
            border: 1px solid rgba(239, 68, 68, .3);
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-logout-top:hover { background: rgba(239, 68, 68, .35); color: #fff; }

        /* Containers */
        .wrap { max-width: none; width: 100%; margin: 0 auto; padding: 0 clamp(20px, 3vw, 48px); }
        .caja {
            background: rgba(255, 255, 255, .95);
            backdrop-filter: blur(6px);
            max-width: none;
            width: calc(100% - clamp(32px, 5vw, 88px));
            margin: 26px auto 0;
            padding: 28px 32px;
            border-radius: var(--radius);
            border: 1px solid rgba(255, 255, 255, .45);
            box-shadow: var(--shadow-md);
        }
        h1 {
            font-size: 23px;
            margin: 0 0 18px;
            color: var(--navy);
            border-bottom: 2px solid var(--border);
            padding-bottom: 12px;
            letter-spacing: -.2px;
        }
        h2 { font-size: 17px; color: var(--navy); margin: 22px 0 10px; }
        label { font-weight: 600; color: #334155; font-size: 13px; }
        input, select {
            padding: 9px 12px;
            margin: 4px 0;
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: var(--text);
            transition: border-color .15s, box-shadow .15s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(55, 48, 163, .14);
        }
        .fila { margin: 10px 0; }
        button, .boton {
            background: var(--primary);
            color: #fff;
            border: 0;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background .15s, transform .1s, box-shadow .15s;
        }
        button:hover, .boton:hover { background: var(--primary-hover); box-shadow: 0 4px 12px rgba(55, 48, 163, .22); }
        button:active, .boton:active { transform: translateY(1px); }
        .boton.verde { background: var(--accent); }
        .boton.verde:hover { background: var(--accent-hover); box-shadow: 0 4px 12px rgba(5, 150, 105, .25); }
        .boton.claro { background: #64748b; }
        .boton.claro:hover { background: #475569; box-shadow: none; }
        .boton.suave { background: var(--primary-soft); color: var(--primary); }
        .boton.suave:hover { background: #e0e7ff; box-shadow: none; }
        button.peligro { background: var(--danger); }
        button.peligro:hover { background: var(--danger-hover); box-shadow: 0 4px 12px rgba(220, 38, 38, .22); }
        .chico { padding: 6px 12px; font-size: 12px; border-radius: 7px; }

        /* Alerts */
        .ok, .error, .info { padding: 11px 15px; border-radius: 9px; margin: 12px 0; font-size: 14px; font-weight: 500; }
        .ok    { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; border-left: 4px solid #10b981; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; border-left: 4px solid #ef4444; }
        .info  { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; border-left: 4px solid #3b82f6; }
        .nota  { color: var(--muted); font-size: 13px; margin: 6px 0 12px; }

        table { width: 100%; border-collapse: collapse; margin: 10px 0 20px; font-size: 14px; }
        th, td { border-bottom: 1px solid var(--border); padding: 11px 10px; text-align: left; }
        th { background: #f8fafc; color: var(--navy); font-weight: 700; border-top: 1px solid var(--border); font-size: 12px; text-transform: uppercase; letter-spacing: .4px; }

        /* Hero Banner (Portada) */
        .hero-banner {
            background: linear-gradient(180deg, rgba(11, 25, 44, .34) 0%, rgba(11, 25, 44, .14) 100%);
            color: #fff;
            padding: 34px 0 42px;
            border-bottom: 1px solid rgba(255, 255, 255, .14);
        }
        .hero-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(360px, 460px); gap: clamp(24px, 4vw, 72px); align-items: center; }
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, .12);
            border: 1px solid rgba(255, 255, 255, .18);
            color: #e0e7ff;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        .hero-title {
            font-size: 32px;
            line-height: 1.15;
            margin: 0 0 12px;
            font-weight: 800;
            letter-spacing: -.4px;
            color: #fff;
        }
        .hero-sub { font-size: 15px; color: #cbd5e1; margin: 0 0 18px; max-width: 780px; }
        .hero-stats { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 22px; }
        .stat-chip {
            background: rgba(255, 255, 255, .08);
            border: 1px solid rgba(255, 255, 255, .12);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            color: #e2e8f0;
        }
        .stat-chip b { color: #fff; }
        .search-bar {
            background: #fff;
            color: var(--text);
            padding: 14px;
            border-radius: 12px;
            box-shadow: 0 16px 36px rgba(0, 0, 0, .25);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .sb-row-top {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 8px;
            align-items: end;
        }
        .od-pair {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 8px;
            align-items: end;
            grid-column: span 2;
        }
        .btn-swap {
            width: 38px;
            height: 38px;
            padding: 0 !important;
            border-radius: 9px;
            background: var(--primary-soft);
            color: var(--primary);
            border: 1px solid #c7d2fe;
            font-size: 16px;
            font-weight: 800;
            line-height: 1;
            flex-shrink: 0;
            transition: background .15s, transform .2s;
        }
        .btn-swap:hover {
            background: #e0e7ff;
            color: var(--primary-hover);
            box-shadow: none;
            transform: rotate(180deg);
        }
        .sb-row-bot {
            display: grid;
            grid-template-columns: 1.1fr 1fr auto;
            gap: 10px;
            align-items: end;
        }
        .search-bar .sb-field label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .4px;
            color: var(--muted);
            margin-bottom: 2px;
        }
        .search-bar .sb-field input, .search-bar .sb-field select { margin: 0; padding: 8px 10px; font-size: 13px; }
        .search-bar button { height: 38px; padding: 0 20px; white-space: nowrap; }

        .auth-glass {
            background: rgba(255, 255, 255, .94);
            backdrop-filter: blur(8px);
            color: var(--text);
            border-radius: var(--radius);
            padding: 22px 24px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, .28);
            border: 1px solid rgba(255, 255, 255, .6);
        }
        .auth-glass h2 { margin: 0 0 6px; font-size: 18px; }
        .avatar-lg {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #3730a3, #059669);
            color: #fff;
            font-weight: 800;
            font-size: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Sections below hero */
        .sec-head { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin: 30px 0 14px; }
        .sec-head h2 { margin: 0; font-size: 20px; color: #fff; text-shadow: 0 2px 8px rgba(0, 0, 0, .55); }
        .sec-head a { font-size: 13px; font-weight: 600; text-decoration: none; color: #e0e7ff; background: rgba(11, 25, 44, .55); padding: 5px 12px; border-radius: 999px; border: 1px solid rgba(255, 255, 255, .2); }
        .sec-head a:hover { background: rgba(11, 25, 44, .8); color: #fff; }

        .dest-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .dest-card {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            background: rgba(255, 255, 255, .95);
            box-shadow: var(--shadow-sm);
            transition: transform .15s, box-shadow .15s, border-color .15s;
        }
        .dest-card:hover { transform: translateY(-3px); border-color: #a5b4fc; box-shadow: var(--shadow-md); }
        .dest-top {
            padding: 16px 16px 14px;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .dest-tag { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; opacity: .9; }
        .dest-ruta { font-weight: 800; font-size: 18px; margin-top: 2px; }
        .dest-body { padding: 12px 16px 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .dest-meta { font-size: 12px; color: var(--muted); }
        .dest-precio { font-size: 16px; font-weight: 800; color: var(--accent); white-space: nowrap; }

        .emp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
        .emp-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: rgba(255, 255, 255, .95);
            border: 1px solid var(--border);
            border-left-width: 5px;
            border-radius: 10px;
            padding: 12px 14px;
            text-decoration: none;
            color: var(--text);
            box-shadow: var(--shadow-sm);
            transition: transform .12s, box-shadow .12s;
        }
        .emp-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .emp-card strong { display: block; font-size: 14px; color: var(--navy); }
        .emp-card small { display: block; font-size: 11px; color: var(--muted); margin-top: 2px; }
        .emp-go { font-size: 12px; font-weight: 700; color: var(--primary); white-space: nowrap; }

        .trust-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 26px; }
        .trust-card { background: rgba(255, 255, 255, .95); border: 1px solid var(--border); border-radius: 12px; padding: 16px 18px; box-shadow: var(--shadow-sm); }
        .trust-card strong { display: block; font-size: 14px; color: var(--navy); margin: 6px 0 4px; }
        .trust-card p { margin: 0; font-size: 12px; color: var(--muted); }

        .dni-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .chip {
            font-size: 12px;
            background: #e2e8f0;
            color: #334155;
            padding: 4px 10px;
            border-radius: 999px;
            cursor: pointer;
            border: 0;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .chip:hover { background: #cbd5e1; }
        .chip.activo { background: var(--primary); color: #fff; }

        /* Filtros y tarjetas de viajes */
        .filtros {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            align-items: end;
            background: #f8fafc;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            margin: 12px 0 16px;
        }
        .filtros .f-campo label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .4px;
            color: var(--muted);
            margin-bottom: 2px;
        }
        .filtros select, .filtros input { margin: 0; }
        .viaje-lista { display: flex; flex-direction: column; gap: 12px; }
        .viaje-card {
            display: grid;
            grid-template-columns: 1.05fr 1.7fr .9fr;
            gap: 18px;
            align-items: center;
            border: 1px solid var(--border);
            border-left-width: 5px;
            border-radius: 12px;
            padding: 16px 20px;
            background: #fff;
            box-shadow: var(--shadow-sm);
            transition: box-shadow .15s, transform .12s;
        }
        .viaje-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }
        .empresa-badge { display: inline-block; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 6px; letter-spacing: .2px; }
        .servicio-pill { display: inline-block; background: #f1f5f9; color: #334155; font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 999px; margin-top: 6px; border: 1px solid var(--border); }
        .bus-code { font-size: 12px; color: var(--muted); margin-top: 6px; }
        .horario { display: flex; align-items: center; gap: 12px; }
        .hora-big { font-size: 21px; font-weight: 800; color: var(--navy); }
        .duracion-line { flex: 1; text-align: center; font-size: 12px; color: var(--muted); border-bottom: 2px dashed #cbd5e1; padding-bottom: 4px; position: relative; }
        .terminales { font-size: 12px; color: #475569; margin-top: 6px; display: flex; justify-content: space-between; gap: 10px; }
        .fecha-tag { font-size: 12px; color: var(--muted); margin-top: 5px; }
        .mas-dia { font-size: 11px; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 4px; font-weight: 700; margin-left: 4px; }
        .viaje-cta { text-align: right; }
        .precio-big { font-size: 22px; font-weight: 800; color: var(--navy); }
        .libres { font-size: 12px; color: var(--accent); font-weight: 700; margin: 4px 0 9px; }
        .libres.pocos { color: #d97706; }

        /* Mapa de asientos y compra */
        .compra-grid { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(360px, .95fr); gap: clamp(22px, 3vw, 44px); align-items: start; margin-top: 18px; }
        .resumen-viaje {
            background: linear-gradient(135deg, #f8fafc, #eef2ff);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
        }
        .pisos-grid { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; margin: 10px 0 6px; }
        .piso-box { display: flex; flex-direction: column; align-items: center; }
        .piso-titulo {
            font-size: 12px;
            font-weight: 700;
            color: var(--navy);
            background: var(--primary-soft);
            border: 1px solid #c7d2fe;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 6px;
        }
        .bus {
            display: inline-block;
            border: 2px solid var(--navy);
            border-radius: 26px 26px 12px 12px;
            padding: 12px 14px 14px;
            background: #f8fafc;
            box-shadow: inset 0 2px 6px rgba(15, 23, 42, .05);
        }
        .cabina {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
            color: var(--muted);
            border-bottom: 2px solid #cbd5e1;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .bus-extras {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 2px dashed #cbd5e1;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .fila-asientos { display: flex; gap: 6px; margin: 6px 0; justify-content: center; }
        .pasillo { width: 22px; }
        .asiento { position: relative; }
        .asiento input { position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0; }
        .asiento label {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            margin: 0;
            border-radius: 8px;
            background: #dcfce7;
            border: 1px solid #4ade80;
            color: #166534;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 2px 0 #86efac;
            transition: transform .1s, background .12s, box-shadow .12s;
        }
        .asiento label:hover { transform: translateY(-1px); }
        .asiento input:checked + label {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 4px 10px rgba(55, 48, 163, .35);
        }
        .asiento.ocupado label {
            background: #e2e8f0;
            border-color: #cbd5e1;
            color: #94a3b8;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        .asiento.actual label {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
            cursor: default;
            box-shadow: 0 2px 0 #fcd34d;
            transform: none;
        }
        .asiento.otro-piso label {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #cbd5e1;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        .vip-tag {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 999px;
            margin-left: 6px;
        }
        .metodo-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin: 6px 0 14px;
        }
        .metodo-tab { position: relative; }
        .metodo-tab input { position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0; }
        .metodo-tab label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 10px 8px;
            border-radius: 10px;
            border: 2px solid var(--border);
            background: #fff;
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: border-color .15s, background .15s, box-shadow .15s;
        }
        .metodo-tab label small { font-size: 10px; font-weight: 600; color: var(--muted); }
        .metodo-tab input:checked + label {
            border-color: var(--primary);
            background: var(--primary-soft);
            color: var(--primary);
            box-shadow: 0 4px 10px rgba(55, 48, 163, .14);
        }
        .metodo-tab.yape input:checked + label {
            border-color: #742284;
            background: #faf5ff;
            color: #6b21a8;
        }
        .metodo-tab.plin input:checked + label {
            border-color: #0284c7;
            background: #f0f9ff;
            color: #0369a1;
        }
        .leyenda { font-size: 12px; color: var(--muted); margin: 4px 0 8px; display: flex; gap: 14px; flex-wrap: wrap; }
        .ley-dot { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: middle; margin-right: 4px; }
        .asiento-badge { display: inline-block; margin-top: 8px; padding: 6px 14px; border-radius: 8px; background: var(--primary-soft); color: var(--primary); font-weight: 700; font-size: 13px; }
        .pago-box { background: #f8fafc; border: 1px solid var(--border); border-radius: 12px; padding: 20px 22px; }

        /* Tarjetas de boleto en Panel y Boleto Electrónico */
        .ticket-card {
            border: 1px solid var(--border);
            border-left: 5px solid var(--primary);
            border-radius: 12px;
            padding: 15px 18px;
            background: #fff;
            display: grid;
            grid-template-columns: 1.5fr 1fr auto;
            gap: 14px;
            align-items: center;
            box-shadow: var(--shadow-sm);
            margin-bottom: 12px;
        }
        .boleto {
            border: 2px solid var(--navy);
            border-radius: 14px;
            overflow: hidden;
            margin: 14px 0;
            background: #fff;
            box-shadow: var(--shadow-md);
        }
        .boleto-head {
            background: linear-gradient(135deg, #0b192c, #3730a3);
            color: #fff;
            padding: 16px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .boleto-body { padding: 20px 22px; position: relative; }
        .boleto-ruta { font-size: 22px; font-weight: 800; color: var(--navy); margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .boleto-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 14px; border-top: 2px dashed #cbd5e1; padding-top: 16px; }
        .b-dato small { display: block; color: var(--muted); font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: .3px; }
        .b-dato span { font-size: 15px; font-weight: 700; color: var(--navy); }
        .boleto-foot { border-top: 1px solid var(--border); background: #f8fafc; padding: 12px 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; font-size: 12px; color: var(--muted); }
        .estado { font-weight: 700; padding: 4px 12px; border-radius: 999px; font-size: 12px; display: inline-block; margin-top: 4px; }
        .estado.activo { background: #dcfce7; color: #166534; }
        .estado.anulado { background: #fee2e2; color: #991b1b; }

        .auth-wrap { max-width: 460px; margin: 10px auto; background: #f8fafc; border: 1px solid var(--border); border-radius: 12px; padding: 22px 24px; }

        /* Rutas con escalas óptimas */
        .conexion-box { margin-top: 22px; padding-top: 18px; border-top: 2px dashed var(--border); }
        .conexion-card {
            border: 1px solid #cbd5e1;
            border-left: 5px solid var(--accent);
            border-radius: 14px;
            padding: 18px 20px;
            background: #fff;
            box-shadow: var(--shadow-sm);
            margin-bottom: 16px;
        }
        .conexion-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }
        .conexion-ruta { font-size: 18px; font-weight: 800; color: var(--navy); }
        .conexion-meta { font-size: 13px; color: var(--muted); margin-top: 3px; }
        .conexion-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
        .badge-opt, .badge-barato, .badge-rapido {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        .badge-opt    { background: #e0e7ff; color: #3730a3; }
        .badge-barato { background: #dcfce7; color: #166534; }
        .badge-rapido { background: #fef3c7; color: #92400e; }
        .conexion-tramos { display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: stretch; }
        .tramo-card {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 13px 15px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
        }
        .tramo-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border);
        }
        .escala-sep {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 10px 12px;
            background: #eef2ff;
            border: 1px dashed #a5b4fc;
            border-radius: 10px;
            font-size: 12px;
            color: var(--primary);
            font-weight: 700;
            min-width: 124px;
        }

        /* Dashboard de estadísticas y salud */
        .sec-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 16px; }
        .sec-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 12px;
            font-weight: 700;
        }
        .health-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px; }
        .health-card {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            border-top: 4px solid var(--accent);
        }
        .health-card.caido { border-top-color: var(--danger); background: #fef2f2; }
        .health-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 4px; }
        .dot-on, .dot-off { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }
        .dot-on  { background: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, .2); }
        .dot-off { background: #ef4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, .2); }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
        .kpi-card {
            background: linear-gradient(135deg, #0b192c, #1e293b);
            color: #fff;
            border-radius: 12px;
            padding: 16px 18px;
            box-shadow: var(--shadow-sm);
        }
        .kpi-card small { display: block; font-size: 11px; color: #cbd5e1; text-transform: uppercase; font-weight: 700; letter-spacing: .4px; }
        .kpi-val { font-size: 26px; font-weight: 800; margin: 4px 0 2px; line-height: 1.1; }
        .kpi-sub { font-size: 12px; color: #94a3b8; }
        .dash-grid { display: grid; grid-template-columns: 1.15fr .85fr; gap: 18px; margin-bottom: 18px; }
        .dash-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
            box-shadow: var(--shadow-sm);
        }
        .dash-panel h2 { margin: 0 0 12px; font-size: 16px; color: var(--navy); }
        .bar-row { margin-bottom: 10px; }
        .bar-head { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; gap: 8px; }
        .bar-track { height: 9px; background: #f1f5f9; border-radius: 999px; overflow: hidden; }
        .bar-fill { height: 100%; border-radius: 999px; background: var(--primary); }
        .cal-chart {
            display: grid;
            grid-template-columns: repeat(31, minmax(8px, 1fr));
            gap: 4px;
            align-items: end;
            height: 148px;
            padding: 12px 6px 4px;
            border-bottom: 1px solid var(--border);
        }
        .cal-col { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 4px; }
        .cal-bar { width: 100%; background: linear-gradient(180deg, #4f46e5, #059669); border-radius: 4px 4px 0 0; min-height: 4px; }
        .cal-lbl { font-size: 10px; color: var(--muted); font-weight: 700; }

        .site-footer {
            margin-top: auto;
            padding: 26px 18px 20px;
            text-align: center;
            color: #e2e8f0;
            text-shadow: 0 1px 4px rgba(0, 0, 0, .55);
            font-size: 12px;
        }

        @media (max-width: 1024px) {
            .dest-grid { grid-template-columns: repeat(2, 1fr); }
            .health-grid, .kpi-grid { grid-template-columns: repeat(2, 1fr); }
            .dash-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 860px) {
            .hero-grid, .dest-grid, .trust-grid, .viaje-card, .compra-grid, .ticket-card, .sb-row-top, .sb-row-bot, .filtros, .conexion-tramos, .od-pair, .health-grid, .kpi-grid {
                grid-template-columns: 1fr;
            }
            .od-pair { grid-column: span 1; }
            .btn-swap { width: 100%; height: 34px; }
            .viaje-cta { text-align: left; }
            .hero-title { font-size: 25px; }
            .caja { padding: 20px 16px; width: calc(100% - 24px); }
        }
        @media print {
            body { background: #fff !important; }
            .topbar, .ok, .error, .acciones, .site-footer { display: none !important; }
            .caja { box-shadow: none; border: 0; max-width: none; width: 100%; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-in">
        <a class="brand" href="<?= base_url() ?>">
            <span class="brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 6v6M16 6v6M2 12h20M4 17h16M5 17v2a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1v-2M15 17v2a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1v-2"/>
                    <rect x="3" y="4" width="18" height="13" rx="3"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>PerúBus Terminal</strong>
                <small>Grupo 19 · Pasajes Interprovinciales</small>
            </span>
        </a>
        <nav class="nav">
            <a href="<?= base_url() ?>">Inicio</a>
            <a href="<?= base_url('viajes') ?>">Salidas y rutas</a>
            <a href="<?= base_url('dashboard') ?>">Monitor y Stats</a>
            <?php if ($logueado): ?>
                <a href="<?= base_url('mi-panel') ?>" class="user-pill" title="<?= esc($usuarioSesion['nombre']) ?>">
                    <span class="avatar-xs"><?= esc($iniciales) ?></span>
                    <span><?= esc($nombreCorto) ?></span>
                </a>
                <form method="post" action="<?= base_url('logout') ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-logout-top">Salir</button>
                </form>
            <?php else: ?>
                <a href="<?= base_url('login') ?>">Iniciar sesión</a>
                <a href="<?= base_url('registro') ?>" class="cta-nav">Crear cuenta</a>
            <?php endif ?>
        </nav>
    </div>
</header>

<?php if (empty($sinCaja)): ?>
<main class="caja">
    <?php if ($mensaje = session()->getFlashdata('ok')): ?>
        <p class="ok"><?= esc($mensaje) ?></p>
    <?php endif ?>
    <?php if ($mensaje = session()->getFlashdata('error')): ?>
        <p class="error"><?= esc($mensaje) ?></p>
    <?php endif ?>
<?php endif ?>
