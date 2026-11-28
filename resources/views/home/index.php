<section class="mb-4">
    <div class="p-4 p-md-5 bg-white border rounded-4 shadow-sm">
        <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
            <div>
                <span class="badge text-bg-primary mb-3">Base funcional</span>
                <h1 class="display-6 fw-bold mb-3">SIGIMO está enrutando solicitudes</h1>
                <p class="lead text-secondary mb-0">
                    Front Controller, Router, vistas, configuración, PDO, DAO, servicios,
                    middleware y respuestas JSON ya están conectados.
                </p>
            </div>
            <div class="text-md-end small text-secondary">
                <div>Aplicación <?= $e($appVersion) ?></div>
                <div>PHP <?= $e($phpVersion) ?></div>
                <?php if ($requestId !== ''): ?>
                    <div>ID: <code><?= $e($requestId) ?></code></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="row g-3 mb-4">
    <?php
    $components = [
        ['Front Controller', 'public/index.php concentra la entrada de la aplicación.'],
        ['Router propio', 'Resuelve rutas, parámetros, métodos HTTP y middleware.'],
        ['PDO + DAO', 'La persistencia usa consultas preparadas y conexión perezosa.'],
        ['Configuración', '.env alimenta archivos tipados sin exponer secretos.'],
    ];
    ?>
    <?php foreach ($components as [$title, $description]): ?>
        <div class="col-12 col-md-6 col-xl-3">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><?= $e($title) ?></h2>
                    <p class="text-secondary mb-0"><?= $e($description) ?></p>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</section>

<section class="card border-0 shadow-sm mb-4" id="health-panel" data-health-url="<?= $e($url('/api/health')) ?>">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <div>
                <h2 class="h4 mb-1">Diagnóstico de instalación</h2>
                <p class="text-secondary mb-0">Comprueba PHP, aplicación y conexión con MySQL/MariaDB.</p>
            </div>
            <button class="btn btn-primary" type="button" id="health-button">Ejecutar diagnóstico</button>
        </div>
        <div class="alert alert-secondary mt-3 mb-0" id="health-result" role="status">
            El diagnóstico todavía no se ha ejecutado.
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h4 mb-0">Rutas registradas</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Método</th>
                <th scope="col">Ruta</th>
                <th scope="col">Tipo</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($routes as $route): ?>
                <tr>
                    <td><code><?= $e(implode('|', $route['methods'])) ?></code></td>
                    <td><code><?= $e($route['uri']) ?></code></td>
                    <td><?= str_starts_with($route['uri'], '/api/') ? 'JSON' : 'Vista HTML' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
