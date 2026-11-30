<div class="card border-0 shadow-lg rounded-4">
    <div class="card-body p-4 p-md-5">
        <h2 class="h4 mb-1">Restablecer contraseña</h2>

        <?php if ($tokenValid): ?>
            <p class="text-secondary mb-4">Define una contraseña nueva para completar la recuperación.</p>
            <form action="<?= $e($url('/restablecer-password')) ?>" method="post" novalidate>
                <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="token" value="<?= $e($token) ?>">

                <div class="mb-3">
                    <label for="password" class="form-label">Nueva contraseña</label>
                    <input
                        type="password"
                        class="form-control <?= $firstError('password') ? 'is-invalid' : '' ?>"
                        id="password"
                        name="password"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                        autofocus
                    >
                    <?php if ($firstError('password')): ?>
                        <div class="invalid-feedback"><?= $e($firstError('password')) ?></div>
                    <?php endif; ?>
                    <div class="form-text">Usa al menos 12 caracteres, mayúscula, minúscula, número y símbolo.</div>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Confirmar nueva contraseña</label>
                    <input
                        type="password"
                        class="form-control <?= $firstError('password_confirmation') ? 'is-invalid' : '' ?>"
                        id="password_confirmation"
                        name="password_confirmation"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                    >
                    <?php if ($firstError('password_confirmation')): ?>
                        <div class="invalid-feedback"><?= $e($firstError('password_confirmation')) ?></div>
                    <?php endif; ?>
                </div>

                <button class="btn btn-primary w-100 py-2" type="submit">Guardar nueva contraseña</button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning mb-4">
                El enlace no es válido, ya fue utilizado o expiró. Solicita uno nuevo.
            </div>
            <a class="btn btn-primary w-100" href="<?= $e($url('/olvide-password')) ?>">Solicitar otro enlace</a>
        <?php endif; ?>

        <div class="text-center mt-4"><a href="<?= $e($url('/login')) ?>">Volver al inicio de sesión</a></div>
    </div>
</div>
