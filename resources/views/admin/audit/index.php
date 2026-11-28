<div class="mb-4">
    <h1 class="h2 mb-1">Bitácora de seguridad</h1>
    <p class="text-secondary mb-0">Consulta eventos de autenticación, autorización y administración.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= $e($url('/admin/bitacora')) ?>" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label">Buscar</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= $e($filters['q']) ?>" placeholder="Descripción, entidad o usuario">
            </div>
            <div class="col-md-2">
                <label for="module" class="form-label">Módulo</label>
                <select class="form-select" id="module" name="module"><option value="">Todos</option><?php foreach ($modules as $module): ?><option value="<?= $e($module) ?>" <?= $filters['module'] === $module ? 'selected' : '' ?>><?= $e($module) ?></option><?php endforeach; ?></select>
            </div>
            <div class="col-md-2">
                <label for="action" class="form-label">Acción</label>
                <select class="form-select" id="action" name="action"><option value="">Todas</option><?php foreach ($actions as $action): ?><option value="<?= $e($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= $e($action) ?></option><?php endforeach; ?></select>
            </div>
            <div class="col-md-4">
                <label for="user_id" class="form-label">Usuario</label>
                <select class="form-select" id="user_id" name="user_id"><option value="">Todos</option><?php foreach ($users as $userItem): ?><option value="<?= $e($userItem['id']) ?>" <?= (int) ($filters['user_id'] ?? 0) === (int) $userItem['id'] ? 'selected' : '' ?>><?= $e($userItem['nombre'] . ' · ' . $userItem['email']) ?></option><?php endforeach; ?></select>
            </div>
            <div class="col-md-3">
                <label for="date_from" class="form-label">Desde</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="<?= $e($filters['date_from']) ?>">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">Hasta</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="<?= $e($filters['date_to']) ?>">
            </div>
            <div class="col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Aplicar filtros</button></div>
            <div class="col-md-3 d-grid"><a class="btn btn-outline-secondary" href="<?= $e($url('/admin/bitacora')) ?>">Limpiar</a></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 audit-table">
            <thead class="table-light"><tr><th>Fecha</th><th>Usuario</th><th>Evento</th><th>Descripción</th><th>Origen</th><th>Detalles</th></tr></thead>
            <tbody>
            <?php if ($result->items === []): ?><tr><td colspan="6" class="text-center text-secondary py-5">No existen eventos para los filtros indicados.</td></tr><?php endif; ?>
            <?php foreach ($result->items as $item): ?>
                <tr>
                    <td class="small text-nowrap"><?= $e($item['created_at']) ?></td>
                    <td><div class="fw-semibold"><?= $e($item['usuario_nombre'] ?? 'Sistema/Anónimo') ?></div><div class="small text-secondary"><?= $e($item['usuario_email'] ?? '') ?></div></td>
                    <td><span class="badge text-bg-light border mb-1"><?= $e($item['modulo']) ?></span><div><code><?= $e($item['accion']) ?></code></div></td>
                    <td><?= $e($item['descripcion']) ?><div class="small text-secondary"><?= $e(trim(($item['entidad'] ?? '') . ' #' . ($item['entidad_id'] ?? ''), ' #')) ?></div></td>
                    <td class="small"><div><?= $e($item['ip'] ?? 'N/D') ?></div><div class="text-secondary user-agent" title="<?= $e($item['user_agent'] ?? '') ?>"><?= $e($item['user_agent'] ?? '') ?></div></td>
                    <td>
                        <?php if ($item['metadata'] !== []): ?>
                            <details><summary class="small text-primary">Ver</summary><pre class="audit-metadata mt-2 mb-0"><?= $e(json_encode($item['metadata'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></details>
                        <?php else: ?><span class="text-secondary">—</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <?php $paginationPath = '/admin/bitacora'; $paginationFilters = $filters; require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
        <?php if ($result->lastPage() === 1): ?><span class="small text-secondary"><?= $e($result->total) ?> evento(s)</span><?php endif; ?>
    </div>
</div>
