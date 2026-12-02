<div class="card border-0 shadow-lg rounded-4">
    <div class="card-body p-4 p-md-5">
        <h2 class="h4 mb-1">Iniciar sesión</h2>
        <p class="text-secondary mb-4">Ingresa con el correo y contraseña registrados.</p>

        <form action="<?= $e($url('/login')) ?>" method="post" novalidate>
            <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">

            <div class="mb-3">
                <label for="email" class="form-label">Correo electrónico</label>
                <input
                    type="email"
                    class="form-control <?= $firstError('email') ? 'is-invalid' : '' ?>"
                    id="email"
                    name="email"
                    value="<?= $e($old('email', '')) ?>"
                    maxlength="190"
                    autocomplete="username"
                    required
                    autofocus
                >
                <?php if ($firstError('email')): ?><div class="invalid-feedback"><?= $e($firstError('email')) ?></div><?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Contraseña</label>
                <input
                    type="password"
                    class="form-control <?= $firstError('password') ? 'is-invalid' : '' ?>"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
                <?php if ($firstError('password')): ?><div class="invalid-feedback"><?= $e($firstError('password')) ?></div><?php endif; ?>
            </div>

            <button class="btn btn-primary w-100 py-2" type="submit">Acceder de forma segura</button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= $e($url('/olvide-password')) ?>">¿Olvidaste tu contraseña?</a>
        </div>
    </div>
</div>
