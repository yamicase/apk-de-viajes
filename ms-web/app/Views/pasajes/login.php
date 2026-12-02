<?= view('plantilla/cabecera') ?>

<h1>INICIAR SESIÓN</h1>

<?php if (! empty($error)): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endif ?>

<div class="auth-wrap">
    <p class="nota" style="margin-top:0;">Ingresa con tu DNI y contraseña para comprar pasajes o ver tus boletos.</p>
    <form method="post" action="<?= base_url('login') ?>">
        <?= csrf_field() ?>
        <div class="fila">
            <label for="dni">DNI (8 dígitos)</label>
            <input type="text" name="dni" id="dni" maxlength="8" inputmode="numeric" value="<?= esc($old['dni'] ?? '') ?>" placeholder="Ej: 70000001" required autofocus>
        </div>
        <div class="fila">
            <label for="password">Contraseña</label>
            <input type="password" name="password" id="password" placeholder="••••••" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:14px; flex-wrap:wrap;">
            <button type="submit">Ingresar</button>
            <a class="boton suave" href="<?= base_url('registro') ?>">Crear cuenta nueva</a>
        </div>
    </form>

    <div class="nota" style="margin-top:16px; margin-bottom:0;">
        <b>Cuentas de prueba (clave: <code>123456</code>):</b>
        <div class="dni-chips">
            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000001';document.getElementById('password').value='123456'">70000001 (Ana)</button>
            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000002';document.getElementById('password').value='123456'">70000002 (Carlos)</button>
            <button type="button" class="chip" onclick="document.getElementById('dni').value='70000003';document.getElementById('password').value='123456'">70000003 (Lucía)</button>
        </div>
    </div>
</div>

<?= view('plantilla/pie') ?>
