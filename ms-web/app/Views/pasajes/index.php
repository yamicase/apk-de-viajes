<?= view('plantilla/cabecera', ['sinCaja' => true]) ?>

<section class="hero-banner">
    <div class="wrap">
        <?php if ($mensaje = session()->getFlashdata('ok')): ?>
            <p class="ok" style="margin-top:0;"><?= esc($mensaje) ?></p>
        <?php endif ?>
        <?php if ($mensaje = session()->getFlashdata('error')): ?>
            <p class="error" style="margin-top:0;"><?= esc($mensaje) ?></p>
        <?php endif ?>

        <div class="hero-grid">
            <div>
                <div class="hero-pill">Terminal Terrestre Digital del Perú</div>
                <h1 class="hero-title">Viaja por todo el Perú en las mejores flotas interprovinciales</h1>
                <p class="hero-sub">
                    Compara horarios, terminales y precios entre 11 empresas líderes en todo el mes de diciembre y emite tu boleto electrónico al instante.
                </p>

                <div class="hero-stats">
                    <span class="stat-chip"><b><?= ! empty($empresas) ? count($empresas) : 11 ?></b> empresas peruanas</span>
                    <span class="stat-chip"><b><?= ! empty($rutas) ? count($rutas) : 70 ?></b> rutas nacionales</span>
                    <span class="stat-chip"><b><?= ! empty($origenes) ? count($origenes) : 23 ?></b> ciudades conectadas</span>
                    <span class="stat-chip"><b>Todo diciembre</b> 2026</span>
                </div>

                <?php
                $listaOrigenes = ! empty($origenes) ? $origenes : ['Arequipa', 'Huaraz', 'Lima', 'Trujillo'];
                $listaDestinos = ! empty($destinos) ? $destinos : ['Arequipa', 'Ayacucho', 'Cajamarca', 'Caraz', 'Chiclayo', 'Chimbote', 'Cusco', 'Huancayo', 'Huaraz', 'Ica', 'Piura', 'Pucallpa', 'Sullana', 'Tacna', 'Trujillo'];
                ?>
                <form method="get" action="<?= base_url('viajes') ?>" class="search-bar">
                    <div class="sb-row-top">
                        <div class="sb-field">
                            <label for="sb-origen">Origen (Ciudad de salida)</label>
                            <input type="text" name="origen" id="sb-origen" list="lista-origenes" placeholder="¿De dónde sales? Ej: Lima" autocomplete="off">
                        </div>
                        <button type="button" class="btn-swap" title="Invertir origen y destino" aria-label="Invertir origen y destino"
                                onclick="var o=document.getElementById('sb-origen'),d=document.getElementById('sb-destino'),t=o.value;o.value=d.value;d.value=t;">&#8644;</button>
                        <div class="sb-field">
                            <label for="sb-destino">Destino (Lugar a donde vas)</label>
                            <input type="text" name="destino" id="sb-destino" list="lista-destinos" placeholder="¿A dónde vas? Ej: Cusco" autocomplete="off">
                        </div>
                    </div>
                    <div class="sb-row-bot">
                        <div class="sb-field">
                            <label for="sb-empresa">Empresa</label>
                            <select name="empresa" id="sb-empresa">
                                <option value="">Todas las empresas</option>
                                <?php foreach (($empresas ?? []) as $e): ?>
                                    <option value="<?= (int) $e['id'] ?>"><?= esc($e['nombre']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="sb-field">
                            <label for="sb-fecha">Fecha de viaje</label>
                            <input type="date" name="fecha" id="sb-fecha" min="<?= date('Y-m-d') ?>" value="2026-12-02">
                        </div>
                        <button type="submit" class="boton verde">Buscar pasajes</button>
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
            </div>

            <div class="auth-glass">
                <?php if (! empty($usuario)): ?>
                    <?php
                    $partes = preg_split('/\s+/', trim((string) $usuario['nombre'])) ?: [];
                    $ini    = strtoupper(mb_substr($partes[0] ?? 'U', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
                    ?>
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                        <div class="avatar-lg"><?= esc($ini) ?></div>
                        <div>
                            <div style="font-size:12px; color:#059669; font-weight:700; text-transform:uppercase;">Sesión activa</div>
                            <h2 style="margin:0; font-size:18px;"><?= esc($usuario['nombre']) ?></h2>
                        </div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                        <span class="chip" style="cursor:default;">DNI: <?= esc($usuario['dni']) ?></span>
                        <span class="chip" style="cursor:default;">Tel: <?= esc($usuario['telefono']) ?></span>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                        <a class="boton" href="<?= base_url('mi-panel') ?>">Mi panel y boletos</a>
                        <a class="boton verde" href="<?= base_url('viajes') ?>">Comprar pasaje</a>
                    </div>
                    <form method="post" action="<?= base_url('logout') ?>" style="margin-top:10px; text-align:right;">
                        <?= csrf_field() ?>
                        <button type="submit" class="peligro chico">Cerrar sesión</button>
                    </form>
                <?php else: ?>
                    <h2>Ingresa a tu cuenta</h2>
                    <p class="nota" style="margin:0 0 12px;">Inicia sesión con tu DNI y contraseña para comprar o gestionar tus boletos.</p>
                    <form method="post" action="<?= base_url('login') ?>">
                        <?= csrf_field() ?>
                        <div class="fila">
                            <label for="dni">DNI (8 dígitos)</label>
                            <input type="text" name="dni" id="dni" maxlength="8" inputmode="numeric" placeholder="Ej: 70000001" required>
                        </div>
                        <div class="fila">
                            <label for="password">Contraseña</label>
                            <input type="password" name="password" id="password" placeholder="••••••" required>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:12px;">
                            <button type="submit">Ingresar</button>
                            <a class="boton suave" href="<?= base_url('registro') ?>">Crear cuenta</a>
                        </div>
                    </form>
                    <div class="nota" style="margin:12px 0 0;">
                        <b>Demo (clave: <code>123456</code>):</b>
                        <div class="dni-chips">
                            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000001';document.getElementById('password').value='123456'">70000001 (Ana)</button>
                            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000002';document.getElementById('password').value='123456'">70000002 (Carlos)</button>
                            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000003';document.getElementById('password').value='123456'">70000003 (Lucía)</button>
                        </div>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>

<div class="wrap">
    <div class="sec-head">
        <h2>Destinos populares en el Perú</h2>
        <a href="<?= base_url('viajes') ?>">Ver las <?= ! empty($rutas) ? count($rutas) : 70 ?> rutas &rarr;</a>
    </div>

    <div class="dest-grid">
        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Arequipa') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#1e3a8a,#2563eb);">
                <div>
                    <div class="dest-tag">Sierra Sur · Ciudad Blanca</div>
                    <div class="dest-ruta">Lima &rarr; Arequipa</div>
                </div>
                <span style="font-size:20px;">&#9968;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">16 horas &middot; Javier Prado / Aramburú</div>
                <div class="dest-precio">Desde S/ 105</div>
            </div>
        </a>

        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Cusco') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#7c2d12,#d97706);">
                <div>
                    <div class="dest-tag">Sierra Sur · Capital Imperial</div>
                    <div class="dest-ruta">Lima &rarr; Cusco</div>
                </div>
                <span style="font-size:20px;">&#127956;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">21 horas &middot; Suite / Presidencial 180°</div>
                <div class="dest-precio">Desde S/ 150</div>
            </div>
        </a>

        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Trujillo') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#065f46,#10b981);">
                <div>
                    <div class="dest-tag">Costa Norte · Eterna Primavera</div>
                    <div class="dest-ruta">Lima &rarr; Trujillo</div>
                </div>
                <span style="font-size:20px;">&#9728;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">9 horas &middot; Plaza Norte / Javier Prado</div>
                <div class="dest-precio">Desde S/ 65</div>
            </div>
        </a>

        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Huaraz') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#0f766e,#0284c7);">
                <div>
                    <div class="dest-tag">Áncash · Callejón de Huaylas</div>
                    <div class="dest-ruta">Lima &rarr; Huaraz</div>
                </div>
                <span style="font-size:20px;">&#128507;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">8 horas &middot; Julio César / Allinbus / Cavassa</div>
                <div class="dest-precio">Desde S/ 52</div>
            </div>
        </a>

        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Piura') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#831843,#db2777);">
                <div>
                    <div class="dest-tag">Costa Norte · Ciudad del Eterno Calor</div>
                    <div class="dest-ruta">Lima &rarr; Piura</div>
                </div>
                <span style="font-size:20px;">&#127796;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">15 horas &middot; Salidas nocturnas Cama</div>
                <div class="dest-precio">Desde S/ 92</div>
            </div>
        </a>

        <a class="dest-card" href="<?= base_url('viajes?origen=Lima&destino=Ica') ?>">
            <div class="dest-top" style="background:linear-gradient(135deg,#4c1d95,#7c3aed);">
                <div>
                    <div class="dest-tag">Costa Sur · Huacachina</div>
                    <div class="dest-ruta">Lima &rarr; Ica</div>
                </div>
                <span style="font-size:20px;">&#127964;</span>
            </div>
            <div class="dest-body">
                <div class="dest-meta">4 horas &middot; Salidas frecuentes de día</div>
                <div class="dest-precio">Desde S/ 32</div>
            </div>
        </a>
    </div>

    <div class="sec-head">
        <h2>Empresas de transporte asociadas</h2>
        <a href="<?= base_url('viajes') ?>">Explorar todas las salidas &rarr;</a>
    </div>

    <?php
    $empresasLista = ! empty($empresas) ? $empresas : [
        ['id' => 1,  'nombre' => 'Cruz del Sur',            'color' => '#003876', 'terminal_lima' => 'Terminal Javier Prado'],
        ['id' => 2,  'nombre' => 'Oltursa',                 'color' => '#c8102e', 'terminal_lima' => 'Terminal Av. Aramburú'],
        ['id' => 3,  'nombre' => 'Movil Bus',               'color' => '#e65c00', 'terminal_lima' => 'Terminal Paseo de la República'],
        ['id' => 4,  'nombre' => 'Civa',                    'color' => '#157a42', 'terminal_lima' => 'Terminal Paseo de la República'],
        ['id' => 5,  'nombre' => 'TEPSA',                   'color' => '#0c6b9b', 'terminal_lima' => 'Terminal Javier Prado'],
        ['id' => 6,  'nombre' => 'Flores Hermanos',         'color' => '#6d28d9', 'terminal_lima' => 'Terminal Paseo de la República'],
        ['id' => 7,  'nombre' => 'Linea',                   'color' => '#b91c1c', 'terminal_lima' => 'Terminal Plaza Norte'],
        ['id' => 8,  'nombre' => 'Excluciva',               'color' => '#1e293b', 'terminal_lima' => 'Terminal Plaza Norte'],
        ['id' => 9,  'nombre' => 'Transportes Julio César', 'color' => '#d97706', 'terminal_lima' => 'Terminal Plaza Norte (Stand 88)'],
        ['id' => 10, 'nombre' => 'Allinbus',                'color' => '#0284c7', 'terminal_lima' => 'Terminal Plaza Norte (Stand LB-24)'],
        ['id' => 11, 'nombre' => 'Turismo Cavassa',         'color' => '#be123c', 'terminal_lima' => 'La Victoria (Jr. Raimondi 129)'],
    ];
    ?>
    <div class="emp-grid">
        <?php foreach ($empresasLista as $emp): ?>
            <a class="emp-card" style="border-left-color: <?= esc($emp['color']) ?>;" href="<?= base_url('viajes?empresa=' . (int) $emp['id']) ?>">
                <div>
                    <strong><?= esc($emp['nombre']) ?></strong>
                    <small><?= esc($emp['terminal_lima']) ?></small>
                </div>
                <span class="emp-go">Salidas &rarr;</span>
            </a>
        <?php endforeach ?>
    </div>

    <div class="trust-grid">
        <div class="trust-card">
            <span style="color:#3730a3; font-weight:800; font-size:13px;">01 &middot; SEGURIDAD</span>
            <strong>Acceso protegido por sesión</strong>
            <p>Tu DNI y contraseña verificados con bcrypt protegen tus compras, boletos y anulaciones.</p>
        </div>
        <div class="trust-card">
            <span style="color:#059669; font-weight:800; font-size:13px;">02 &middot; COMPENSACIÓN</span>
            <strong>Reserva y pago coordinados</strong>
            <p>Si el pago es rechazado, el asiento reservado se libera automáticamente en el servicio de viajes.</p>
        </div>
        <div class="trust-card">
            <span style="color:#d97706; font-weight:800; font-size:13px;">03 &middot; DISPONIBILIDAD</span>
            <strong>Boleto electrónico al instante</strong>
            <p>Consulta e imprime tu boleto en cualquier momento desde tu panel personal de pasajero.</p>
        </div>
    </div>
</div>

<?= view('plantilla/pie', ['sinCaja' => true]) ?>
