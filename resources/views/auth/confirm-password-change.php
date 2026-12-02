<div class="card border-0 shadow-lg rounded-4">
    <div class="card-body p-4 p-md-5">
        <h2 class="h4 mb-1">Confirmar cambio de contraseña</h2>

        <?php if ($tokenValid): ?>
            <p class="text-secondary mb-4">
                Este enlace confirma la solicitud iniciada desde tu perfil. Al continuar se invalidarán las sesiones anteriores.
            </p>
            <form action="<?= $e($url('/confirmar-cambio-password')) ?>" method="post" data-confirm="¿Confirmar el cambio de contraseña?">
                <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="token" value="<?= $e($token) ?>">
                <button class="btn btn-success w-100 py-2" type="submit">Confirmar cambio</button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning mb-4">
                El enlace no es válido, ya fue utilizado, fue reemplazado o expiró.
            </div>
            <a class="btn btn-primary w-100" href="<?= $e($url('/login')) ?>">Ir al inicio de sesión</a>
        <?php endif; ?>
    </div>
</div>
