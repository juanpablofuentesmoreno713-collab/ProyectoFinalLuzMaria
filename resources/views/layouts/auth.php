<!doctype html>
<html lang="es" data-theme-preference="<?= $e($preferences['theme'] ?? 'auto') ?>" data-bs-theme="<?= ($preferences['theme'] ?? 'auto') === 'dark' ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Acceso seguro a SIGIMO">
    <title><?= $e($pageTitle ?? 'Acceso') ?> | <?= $e($appName) ?></title>
    <script src="<?= $e($asset('js/theme.js')) ?>" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $e($asset('css/app.css')) ?>">
</head>
<body class="auth-page <?= ($preferences['density'] ?? 'comfortable') === 'compact' ? 'density-compact' : '' ?>">
<main class="container py-5">
    <div class="row justify-content-center align-items-center min-vh-75">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="text-center mb-4">
                <div class="brand-mark mx-auto mb-3" aria-hidden="true">SI</div>
                <h1 class="h3 mb-1">SIGIMO</h1>
                <p class="text-secondary mb-0">Gestión segura de inventario y operaciones</p>
            </div>
            <?php require dirname(__DIR__) . '/partials/alerts.php'; ?>
            <?= $content ?>
            <p class="text-center small text-secondary mt-4 mb-0">
                Etapa 06 · Correo electrónico y cookies · <?= $e($currentYear) ?>
            </p>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $e($asset('js/app.js')) ?>" defer></script>
</body>
</html>
