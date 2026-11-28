<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Permisos</h1>
        <p class="text-secondary mb-0">Define capacidades granulares con el formato módulo.acción.</p>
    </div>
    <a class="btn btn-primary" href="<?= $e($url('/admin/permisos/crear')) ?>">Registrar permiso</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= $e($url('/admin/permisos')) ?>" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label">Buscar</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= $e($filters['q']) ?>" placeholder="Clave, nombre o descripción">
            </div>
            <div class="col-md-3">
                <label for="module" class="form-label">Módulo</label>
                <select class="form-select" id="module" name="module">
                    <option value="">Todos</option>
                    <?php foreach ($modules as $module): ?><option value="<?= $e($module) ?>" <?= $filters['module'] === $module ? 'selected' : '' ?>><?= $e($module) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label">Estado</label>
                <select class="form-select" id="status" name="status">
                    <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>Todos</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivos</option>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Clave</th><th>Nombre</th><th>Módulo</th><th>Roles</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if ($result->items === []): ?><tr><td colspan="6" class="text-center text-secondary py-5">No se encontraron permisos.</td></tr><?php endif; ?>
            <?php foreach ($result->items as $item): ?>
                <tr>
                    <td><code><?= $e($item['clave']) ?></code></td>
                    <td><div class="fw-semibold"><?= $e($item['nombre']) ?></div><div class="small text-secondary"><?= $e($item['descripcion'] ?? '') ?></div></td>
                    <td><?= $e($item['modulo']) ?></td>
                    <td><?= $e($item['roles_count']) ?></td>
                    <td><span class="badge <?= $item['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $item['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= $e($url('/admin/permisos/' . $item['id'] . '/editar')) ?>">Editar</a>
                            <?php if ($item['activo']): ?>
                                <form action="<?= $e($url('/admin/permisos/' . $item['id'])) ?>" method="post" data-confirm="¿Desactivar este permiso? Dejará de autorizar operaciones.">
                                    <input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Desactivar</button>
                                </form>
                            <?php else: ?>
                                <form action="<?= $e($url('/admin/permisos/' . $item['id'] . '/activar')) ?>" method="post">
                                    <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-success" type="submit">Activar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <?php $paginationPath = '/admin/permisos'; $paginationFilters = $filters; require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
        <?php if ($result->lastPage() === 1): ?><span class="small text-secondary"><?= $e($result->total) ?> registro(s)</span><?php endif; ?>
    </div>
</div>
