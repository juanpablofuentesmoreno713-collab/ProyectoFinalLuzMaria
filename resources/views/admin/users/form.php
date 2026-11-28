<?php
$editing = is_array($user);
$selectedRoleIds = array_key_exists('role_ids', $oldInput)
    ? array_map('intval', (array) $oldInput['role_ids'])
    : array_map('intval', (array) ($user['role_ids'] ?? []));
$activeValue = array_key_exists('activo', $oldInput)
    ? (bool) $oldInput['activo']
    : ($editing ? (bool) $user['activo'] : true);
$action = $editing ? '/admin/usuarios/' . $user['id'] : '/admin/usuarios';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1"><?= $editing ? 'Editar usuario' : 'Registrar usuario' ?></h1>
        <p class="text-secondary mb-0">La autorización efectiva será la unión de los permisos de sus roles activos.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/usuarios')) ?>">Volver</a>
</div>

<form action="<?= $e($url($action)) ?>" method="post" novalidate>
    <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Datos de acceso</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control <?= $firstError('nombre') ? 'is-invalid' : '' ?>" id="nombre" name="nombre" maxlength="120" value="<?= $e($old('nombre', $user['nombre'] ?? '')) ?>" required>
                        <?php if ($firstError('nombre')): ?><div class="invalid-feedback"><?= $e($firstError('nombre')) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control <?= $firstError('email') ? 'is-invalid' : '' ?>" id="email" name="email" maxlength="190" value="<?= $e($old('email', $user['email'] ?? '')) ?>" autocomplete="off" required>
                        <?php if ($firstError('email')): ?><div class="invalid-feedback"><?= $e($firstError('email')) ?></div><?php endif; ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label"><?= $editing ? 'Nueva contraseña' : 'Contraseña' ?></label>
                            <input type="password" class="form-control <?= $firstError('password') ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                            <?php if ($firstError('password')): ?><div class="invalid-feedback"><?= $e($firstError('password')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                            <input type="password" class="form-control <?= $firstError('password_confirmation') ? 'is-invalid' : '' ?>" id="password_confirmation" name="password_confirmation" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                            <?php if ($firstError('password_confirmation')): ?><div class="invalid-feedback"><?= $e($firstError('password_confirmation')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-text mt-2">
                        <?= $editing ? 'Deja ambos campos vacíos para conservar la contraseña actual.' : 'Mínimo 12 caracteres, mayúscula, minúscula, número y símbolo.' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Roles</h2></div>
                <div class="card-body">
                    <?php if ($roles === []): ?>
                        <div class="alert alert-warning mb-0">No existen roles activos.</div>
                    <?php endif; ?>
                    <?php foreach ($roles as $role): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="role_ids[]" value="<?= $e($role['id']) ?>" id="role_<?= $e($role['id']) ?>" <?= in_array((int) $role['id'], $selectedRoleIds, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="role_<?= $e($role['id']) ?>">
                                <span class="fw-semibold"><?= $e($role['nombre']) ?></span>
                                <?php if ($role['descripcion']): ?><span class="d-block small text-secondary"><?= $e($role['descripcion']) ?></span><?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($firstError('role_ids')): ?><div class="text-danger small mt-2"><?= $e($firstError('role_ids')) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <input type="hidden" name="activo" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" <?= $activeValue ? 'checked' : '' ?>>
                        <label class="form-check-label" for="activo">Cuenta activa</label>
                    </div>
                    <div class="form-text">Las cuentas inactivas no pueden iniciar sesión.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Guardar cambios' : 'Registrar usuario' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/usuarios')) ?>">Cancelar</a>
    </div>
</form>
