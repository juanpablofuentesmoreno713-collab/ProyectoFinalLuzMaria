<!doctype html>
<html lang="es" data-theme-preference="<?= $e($preferences['theme'] ?? 'auto') ?>" data-bs-theme="<?= ($preferences['theme'] ?? 'auto') === 'dark' ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SIGIMO - Sistema Integral de Gestión de Inventario y Movimientos Operativos">
    <meta name="csrf-token" content="<?= $e($csrfToken) ?>">
    <title><?= $e($pageTitle ?? $appName) ?> | <?= $e($appName) ?></title>
    <script src="<?= $e($asset('js/theme.js')) ?>" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $e($asset('css/app.css')) ?>">
</head>
<body class="bg-body-tertiary <?= ($preferences['density'] ?? 'comfortable') === 'compact' ? 'density-compact' : '' ?>">
<nav class="navbar navbar-expand-lg bg-dark navbar-dark shadow-sm sticky-top">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand fw-semibold" href="<?= $e($url($can('dashboard.ver') ? '/dashboard' : '/')) ?>">SIGIMO</a>
        <span class="navbar-text d-none d-md-inline small">Etapa 08 · Dashboard e informes</span>
        <?php if ($isAuthenticated): ?>
            <div class="dropdown ms-auto">
                <button class="btn btn-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?= $e($currentUser['nombre'] ?? 'Usuario') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><a class="dropdown-item" href="<?= $e($url('/perfil')) ?>">Mi perfil</a></li>
                    <li><a class="dropdown-item" href="<?= $e($url('/preferencias')) ?>">Preferencias</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= $e($url('/logout')) ?>" method="post" class="px-2">
                            <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
                            <button class="dropdown-item text-danger" type="submit">Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php if ($isAuthenticated): ?>
            <aside class="col-lg-2 col-xl-2 sidebar bg-body border-end p-3">
                <nav aria-label="Navegación principal">
                    <div class="small text-uppercase text-secondary fw-semibold mb-2">Principal</div>
                    <?php if ($can('dashboard.ver')): ?>
                        <a class="sidebar-link" href="<?= $e($url('/dashboard')) ?>">Dashboard</a>
                    <?php endif; ?>
                    <a class="sidebar-link" href="<?= $e($url('/perfil')) ?>">Mi perfil</a>
                    <a class="sidebar-link" href="<?= $e($url('/preferencias')) ?>">Preferencias</a>

                    <?php if ($can('categorias.ver') || $can('productos.ver') || $can('almacenes.ver')): ?>
                        <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Catálogos</div>
                        <?php if ($can('categorias.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/categorias')) ?>">Categorías</a>
                        <?php endif; ?>
                        <?php if ($can('productos.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/productos')) ?>">Productos</a>
                        <?php endif; ?>
                        <?php if ($can('almacenes.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/almacenes')) ?>">Almacenes</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($can('existencias.ver') || $can('movimientos.ver') || $can('movimientos.crear') || $can('kardex.ver')): ?>
                        <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Inventario</div>
                        <?php if ($can('existencias.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/existencias')) ?>">Existencias</a>
                        <?php endif; ?>
                        <?php if ($can('movimientos.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/movimientos')) ?>">Historial de movimientos</a>
                        <?php endif; ?>
                        <?php if ($can('movimientos.crear')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/movimientos/nuevo?tipo=ENTRADA')) ?>">Nueva entrada</a>
                            <a class="sidebar-link" href="<?= $e($url('/movimientos/nuevo?tipo=SALIDA')) ?>">Nueva salida</a>
                            <a class="sidebar-link" href="<?= $e($url('/movimientos/nuevo?tipo=TRANSFERENCIA')) ?>">Nueva transferencia</a>
                        <?php endif; ?>
                        <?php if ($can('kardex.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/kardex')) ?>">Kardex</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($can('evidencias.ver')): ?>
                        <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Evidencias</div>
                        <a class="sidebar-link" href="<?= $e($url('/evidencias')) ?>">Evidencias digitales</a>
                    <?php endif; ?>

                    <?php if ($can('reportes.ver')): ?>
                        <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Análisis</div>
                        <a class="sidebar-link" href="<?= $e($url('/reportes')) ?>">Informes dinámicos</a>
                    <?php endif; ?>

                    <?php if ($can('usuarios.administrar') || $can('roles.administrar') || $can('permisos.administrar') || $can('bitacora.ver')): ?>
                        <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Administración</div>
                        <?php if ($can('usuarios.administrar')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/admin/usuarios')) ?>">Usuarios</a>
                        <?php endif; ?>
                        <?php if ($can('roles.administrar')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/admin/roles')) ?>">Roles</a>
                        <?php endif; ?>
                        <?php if ($can('permisos.administrar')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/admin/permisos')) ?>">Permisos</a>
                        <?php endif; ?>
                        <?php if ($can('bitacora.ver')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/admin/bitacora')) ?>">Bitácora</a>
                        <?php endif; ?>
                        <?php if ($can('archivos.administrar')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/archivos')) ?>">Archivos remotos</a>
                        <?php endif; ?>
                        <?php if ($can('usuarios.administrar')): ?>
                            <a class="sidebar-link" href="<?= $e($url('/diagnostico')) ?>">Diagnóstico</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="small text-uppercase text-secondary fw-semibold mt-4 mb-2">Próxima etapa</div>
                    <span class="sidebar-link disabled">Pruebas e integración continua</span>
                </nav>
            </aside>
        <?php endif; ?>

        <main class="<?= $isAuthenticated ? 'col-lg-10 col-xl-10' : 'col-12' ?> px-3 px-lg-4 py-4 min-vh-100">
            <?php require dirname(__DIR__) . '/partials/alerts.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<footer class="border-top bg-body py-3">
    <div class="container-fluid px-lg-4 small text-secondary d-flex justify-content-between flex-wrap gap-2">
        <span><?= $e($appName) ?> <?= $e($appVersion) ?> · Proyecto académico</span>
        <span>Entorno: <?= $e($appEnvironment) ?> · <?= $e($currentYear) ?></span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $e($asset('js/app.js')) ?>" defer></script>
<?php foreach (($pageExternalScripts ?? []) as $externalScript): ?>
    <script src="<?= $e((string) $externalScript) ?>" defer></script>
<?php endforeach; ?>
<?php foreach (($pageScripts ?? []) as $pageScript): ?>
    <script src="<?= $e($asset((string) $pageScript)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
