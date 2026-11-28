<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SIGIMO - Sistema Integral de Gestión de Inventario y Movimientos Operativos">
    <title><?= $e($pageTitle ?? $appName) ?> | <?= $e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $e($asset('css/app.css')) ?>">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg bg-dark navbar-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= $e($url('/')) ?>">SIGIMO</a>
        <span class="navbar-text small">Etapa 02 · Arquitectura base</span>
    </div>
</nav>

<main class="container py-4">
    <?= $content ?>
</main>

<footer class="border-top bg-white py-3 mt-5">
    <div class="container small text-secondary d-flex justify-content-between flex-wrap gap-2">
        <span><?= $e($appName) ?> · Proyecto académico</span>
        <span>Entorno: <?= $e($appEnvironment) ?> · <?= $e($currentYear) ?></span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $e($asset('js/app.js')) ?>" defer></script>
</body>
</html>
