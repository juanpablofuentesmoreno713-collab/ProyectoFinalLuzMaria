<?php
$editing = is_array($permission);
$activeValue = array_key_exists('activo', $oldInput) ? (bool) $oldInput['activo'] : ($editing ? (bool) $permission['activo'] : true);
$action = $editing ? '/admin/permisos/' . $permission['id'] : '/admin/permisos';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div><h1 class="h2 mb-1"><?= $editing ? 'Editar permiso' : 'Registrar permiso' ?></h1><p class="text-secondary mb-0">Las rutas y acciones protegidas utilizan la clave exacta.</p></div>
    <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/permisos')) ?>">Volver</a>
</div>

<form action="<?= $e($url($action)) ?>" method="post" novalidate>
    <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="clave" class="form-label">Clave</label>
                    <input type="text" class="form-control font-monospace <?= $firstError('clave') ? 'is-invalid' : '' ?>" id="clave" name="clave" maxlength="120" value="<?= $e($old('clave', $permission['clave'] ?? '')) ?>" placeholder="productos.editar" required>
                    <?php if ($firstError('clave')): ?><div class="invalid-feedback"><?= $e($firstError('clave')) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="modulo" class="form-label">Módulo</label>
                    <input type="text" class="form-control <?= $firstError('modulo') ? 'is-invalid' : '' ?>" id="modulo" name="modulo" maxlength="80" value="<?= $e($old('modulo', $permission['modulo'] ?? '')) ?>" placeholder="productos" required>
                    <?php if ($firstError('modulo')): ?><div class="invalid-feedback"><?= $e($firstError('modulo')) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="nombre" class="form-label">Nombre visible</label>
                    <input type="text" class="form-control <?= $firstError('nombre') ? 'is-invalid' : '' ?>" id="nombre" name="nombre" maxlength="120" value="<?= $e($old('nombre', $permission['nombre'] ?? '')) ?>" required>
                    <?php if ($firstError('nombre')): ?><div class="invalid-feedback"><?= $e($firstError('nombre')) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <input type="text" class="form-control <?= $firstError('descripcion') ? 'is-invalid' : '' ?>" id="descripcion" name="descripcion" maxlength="255" value="<?= $e($old('descripcion', $permission['descripcion'] ?? '')) ?>">
                    <?php if ($firstError('descripcion')): ?><div class="invalid-feedback"><?= $e($firstError('descripcion')) ?></div><?php endif; ?>
                </div>
            </div>
            <input type="hidden" name="activo" value="0">
            <div class="form-check form-switch mt-4">
                <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" <?= $activeValue ? 'checked' : '' ?>>
                <label class="form-check-label" for="activo">Permiso activo</label>
            </div>
            <div class="alert alert-info mt-4 mb-0">
                Los permisos críticos de administración no pueden renombrarse ni desactivarse. Un permiso nuevo se asigna automáticamente al rol Administrador.
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Guardar cambios' : 'Registrar permiso' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/permisos')) ?>">Cancelar</a>
    </div>
</form>
