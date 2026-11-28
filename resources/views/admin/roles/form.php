<?php
$editing = is_array($role);
$selectedPermissionIds = array_key_exists('permission_ids', $oldInput)
    ? array_map('intval', (array) $oldInput['permission_ids'])
    : array_map('intval', (array) ($role['permission_ids'] ?? []));
$activeValue = array_key_exists('activo', $oldInput) ? (bool) $oldInput['activo'] : ($editing ? (bool) $role['activo'] : true);
$action = $editing ? '/admin/roles/' . $role['id'] : '/admin/roles';
$grouped = [];
foreach ($permissions as $permissionItem) { $grouped[$permissionItem['modulo']][] = $permissionItem; }
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div><h1 class="h2 mb-1"><?= $editing ? 'Editar rol' : 'Registrar rol' ?></h1><p class="text-secondary mb-0">Selecciona las capacidades que heredarán sus usuarios.</p></div>
    <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/roles')) ?>">Volver</a>
</div>

<form action="<?= $e($url($action)) ?>" method="post" novalidate>
    <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control <?= $firstError('nombre') ? 'is-invalid' : '' ?>" id="nombre" name="nombre" maxlength="80" value="<?= $e($old('nombre', $role['nombre'] ?? '')) ?>" required>
                    <?php if ($firstError('nombre')): ?><div class="invalid-feedback"><?= $e($firstError('nombre')) ?></div><?php endif; ?>
                </div>
                <div class="col-md-7">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <input type="text" class="form-control <?= $firstError('descripcion') ? 'is-invalid' : '' ?>" id="descripcion" name="descripcion" maxlength="255" value="<?= $e($old('descripcion', $role['descripcion'] ?? '')) ?>">
                    <?php if ($firstError('descripcion')): ?><div class="invalid-feedback"><?= $e($firstError('descripcion')) ?></div><?php endif; ?>
                </div>
            </div>
            <input type="hidden" name="activo" value="0">
            <div class="form-check form-switch mt-3">
                <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" <?= $activeValue ? 'checked' : '' ?>>
                <label class="form-check-label" for="activo">Rol activo</label>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Permisos activos</h2></div>
        <div class="card-body">
            <?php foreach ($grouped as $module => $items): ?>
                <fieldset class="mb-4">
                    <legend class="h6 text-uppercase text-secondary border-bottom pb-2"><?= $e($module) ?></legend>
                    <div class="row g-2">
                        <?php foreach ($items as $permissionItem): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="form-check permission-option">
                                    <input class="form-check-input" type="checkbox" name="permission_ids[]" value="<?= $e($permissionItem['id']) ?>" id="permission_<?= $e($permissionItem['id']) ?>" <?= in_array((int) $permissionItem['id'], $selectedPermissionIds, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="permission_<?= $e($permissionItem['id']) ?>">
                                        <span class="fw-semibold d-block"><?= $e($permissionItem['nombre']) ?></span>
                                        <code class="small"><?= $e($permissionItem['clave']) ?></code>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Guardar cambios' : 'Registrar rol' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $e($url('/admin/roles')) ?>">Cancelar</a>
    </div>
</form>
