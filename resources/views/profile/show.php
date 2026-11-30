<div class="mb-4">
    <h1 class="h2 mb-1">Mi perfil</h1>
    <p class="text-secondary mb-0">Consulta tu acceso y actualiza tus datos personales permitidos.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Datos de la cuenta</h2></div>
            <div class="card-body">
                <form action="<?= $e($url('/perfil')) ?>" method="post" novalidate>
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control <?= $firstError('nombre') ? 'is-invalid' : '' ?>" id="nombre" name="nombre" maxlength="120" value="<?= $e($old('nombre', $user['nombre'] ?? '')) ?>" required>
                        <?php if ($firstError('nombre')): ?><div class="invalid-feedback"><?= $e($firstError('nombre')) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" value="<?= $e($user['email'] ?? '') ?>" disabled>
                        <div class="form-text">El correo solo puede modificarse desde la administración de usuarios.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Roles activos</label>
                        <div><?= $e(implode(', ', $user['roles'] ?? [])) ?></div>
                    </div>
                    <button class="btn btn-primary" type="submit">Guardar perfil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Solicitar cambio de contraseña</h2></div>
            <div class="card-body">
                <p class="text-secondary">Después de validar la contraseña actual, SIGIMO enviará un enlace de confirmación al correo de la cuenta.</p>
                <form action="<?= $e($url('/perfil/password')) ?>" method="post" novalidate>
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Contraseña actual</label>
                        <input type="password" class="form-control <?= $firstError('current_password') ? 'is-invalid' : '' ?>" id="current_password" name="current_password" autocomplete="current-password" required>
                        <?php if ($firstError('current_password')): ?><div class="invalid-feedback"><?= $e($firstError('current_password')) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Nueva contraseña</label>
                        <input type="password" class="form-control <?= $firstError('password') ? 'is-invalid' : '' ?>" id="new_password" name="password" autocomplete="new-password" required>
                        <?php if ($firstError('password')): ?><div class="invalid-feedback"><?= $e($firstError('password')) ?></div><?php endif; ?>
                        <div class="form-text">Mínimo 12 caracteres, mayúscula, minúscula, número y símbolo.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                        <input type="password" class="form-control <?= $firstError('password_confirmation') ? 'is-invalid' : '' ?>" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                        <?php if ($firstError('password_confirmation')): ?><div class="invalid-feedback"><?= $e($firstError('password_confirmation')) ?></div><?php endif; ?>
                    </div>
                    <button class="btn btn-outline-primary" type="submit">Enviar enlace de confirmación</button>
                </form>
            </div>
        </div>
    </div>
</div>
