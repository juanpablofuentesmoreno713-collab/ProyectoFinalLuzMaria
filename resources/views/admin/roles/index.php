<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Roles</h1>
        <p class="text-secondary mb-0">Agrupa permisos y asígnalos a los usuarios.</p>
    </div>
    <a class="btn btn-primary" href="<?= $e($url('/admin/roles/crear')) ?>">Registrar rol</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= $e($url('/admin/roles')) ?>" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label for="q" class="form-label">Buscar</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= $e($filters['q']) ?>" placeholder="Nombre o descripción">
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
            <thead class="table-light"><tr><th>Rol</th><th>Usuarios</th><th>Permisos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if ($result->items === []): ?><tr><td colspan="5" class="text-center text-secondary py-5">No se encontraron roles.</td></tr><?php endif; ?>
            <?php foreach ($result->items as $item): ?>
                <tr>
                    <td><div class="fw-semibold"><?= $e($item['nombre']) ?></div><div class="small text-secondary"><?= $e($item['descripcion'] ?? '') ?></div></td>
                    <td><?= $e($item['usuarios_count']) ?></td>
                    <td><?= $e($item['permisos_count']) ?></td>
                    <td><span class="badge <?= $item['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $item['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= $e($url('/admin/roles/' . $item['id'] . '/editar')) ?>">Editar</a>
                            <?php if ($item['activo']): ?>
                                <form action="<?= $e($url('/admin/roles/' . $item['id'])) ?>" method="post" data-confirm="¿Desactivar este rol? Los usuarios dejarán de heredar sus permisos.">
                                    <input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Desactivar</button>
                                </form>
                            <?php else: ?>
                                <form action="<?= $e($url('/admin/roles/' . $item['id'] . '/activar')) ?>" method="post">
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
        <?php $paginationPath = '/admin/roles'; $paginationFilters = $filters; require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
        <?php if ($result->lastPage() === 1): ?><span class="small text-secondary"><?= $e($result->total) ?> registro(s)</span><?php endif; ?>
    </div>
</div>
