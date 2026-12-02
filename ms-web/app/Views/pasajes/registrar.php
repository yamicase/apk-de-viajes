<?= view('plantilla/cabecera') ?>

<h1>CREAR CUENTA DE PASAJERO</h1>

<p class="info">Registra tu DNI y una contraseña para proteger tus compras y boletos.</p>

<?php foreach ($errores as $mensaje): ?>
    <p class="error"><?= esc($mensaje) ?></p>
<?php endforeach ?>

<div class="auth-wrap">
    <form method="post" action="<?= base_url('registro') ?>">
        <?= csrf_field() ?>
        <div class="fila">
            <label for="dni">DNI (8 dígitos)</label>
            <input type="text" name="dni" id="dni" maxlength="8" inputmode="numeric" value="<?= esc($old['dni'] ?? '') ?>" placeholder="Ej: 71234567" required autofocus>
        </div>
        <div class="fila">
            <label for="nombre">Nombre completo</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" value="<?= esc($old['nombre'] ?? '') ?>" placeholder="Ej: Juan Pérez" required>
        </div>
        <div class="fila">
            <label for="telefono">Teléfono celular (9 dígitos)</label>
            <input type="text" name="telefono" id="telefono" maxlength="9" inputmode="numeric" value="<?= esc($old['telefono'] ?? '') ?>" placeholder="Ej: 987654321" required>
        </div>
        <div class="fila">
            <label for="password">Contraseña (mín. 6 caracteres)</label>
            <input type="password" name="password" id="password" minlength="6" maxlength="72" required>
        </div>
        <div class="fila">
            <label for="password_confirm">Confirmar contraseña</label>
            <input type="password" name="password_confirm" id="password_confirm" minlength="6" maxlength="72" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:16px; flex-wrap:wrap;">
            <button type="submit" class="boton verde">Registrarme</button>
            <a class="boton suave" href="<?= base_url('login') ?>">Ya tengo cuenta</a>
        </div>
    </form>
</div>

<?= view('plantilla/pie') ?>
