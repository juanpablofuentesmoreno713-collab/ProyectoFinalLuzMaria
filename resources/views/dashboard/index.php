<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <span class="badge text-bg-success mb-2">Sesión autenticada</span>
        <h1 class="h2 mb-1">Panel de acceso</h1>
        <p class="text-secondary mb-0">Bienvenido, <?= $e($user['nombre'] ?? 'usuario') ?>.</p>
    </div>
    <a class="btn btn-outline-primary" href="<?= $e($url('/perfil')) ?>">Administrar mi perfil</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="text-secondary small">Correo</div>
                <div class="fw-semibold text-break"><?= $e($user['email'] ?? '') ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="text-secondary small">Roles activos</div>
                <div class="fw-semibold"><?= $e(implode(', ', $user['roles'] ?? [])) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="text-secondary small">Permisos efectivos</div>
                <div class="display-6 fw-semibold"><?= $e(count($user['permissions'] ?? [])) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Módulos habilitados por RBAC</h2></div>
    <div class="card-body">
        <div class="row g-3">
            <?php
            $modules = [
                ['categorias.ver', 'Categorías', '/categorias'],
                ['productos.ver', 'Productos', '/productos'],
                ['almacenes.ver', 'Almacenes', '/almacenes'],
                ['existencias.ver', 'Existencias', '/existencias'],
                ['movimientos.ver', 'Movimientos', '/movimientos'],
                ['movimientos.crear', 'Registrar movimiento', '/movimientos/nuevo?tipo=ENTRADA'],
                ['kardex.ver', 'Kardex', '/kardex'],
                ['usuarios.administrar', 'Usuarios', '/admin/usuarios'],
                ['roles.administrar', 'Roles', '/admin/roles'],
                ['permisos.administrar', 'Permisos', '/admin/permisos'],
                ['bitacora.ver', 'Bitácora', '/admin/bitacora'],
            ];
            ?>
            <?php foreach ($modules as [$permission, $label, $path]): ?>
                <?php if ($can($permission)): ?>
                    <div class="col-sm-6 col-xl-3">
                        <a class="module-card" href="<?= $e($url($path)) ?>">
                            <span class="fw-semibold"><?= $e($label) ?></span>
                            <small class="text-secondary"><?= $e($permission) ?></small>
                        </a>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <p class="text-secondary small mt-4 mb-0">
            Los catálogos y movimientos utilizan Fetch API, tokens CSRF y permisos comprobados nuevamente en el servidor. Las existencias solo cambian mediante operaciones transaccionales; las métricas avanzadas se incorporarán en la etapa 08.
        </p>
    </div>
</div>
