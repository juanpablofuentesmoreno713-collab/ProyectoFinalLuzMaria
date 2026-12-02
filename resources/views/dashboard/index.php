<div id="dashboard-app"
     data-api-url="<?= $e($url('/api/dashboard')) ?>"
     data-movements-url="<?= $e($url('/movimientos')) ?>"
     data-reports-url="<?= $e($url('/reportes')) ?>"
     data-kardex-url="<?= $e($url('/kardex')) ?>"
     data-can-view-movements="<?= $can('movimientos.ver') ? '1' : '0' ?>"
     data-can-view-kardex="<?= $can('kardex.ver') ? '1' : '0' ?>">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <span class="badge text-bg-primary mb-2">Datos actuales de la base de datos</span>
            <h1 class="h2 mb-1">Dashboard operativo</h1>
            <p class="text-secondary mb-0">Bienvenido, <?= $e($user['nombre'] ?? 'usuario') ?>. Los indicadores se calculan desde la base de datos.</p>
        </div>
        <?php if ($can('reportes.ver')): ?>
            <a class="btn btn-primary" href="<?= $e($url('/reportes')) ?>">Abrir informes</a>
        <?php endif; ?>
    </div>

    <div id="dashboard-alert" class="alert d-none" role="alert"></div>

    <form id="dashboard-filters" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label for="dashboard-date-from" class="form-label">Fecha inicial</label>
                    <input id="dashboard-date-from" name="date_from" type="date" class="form-control">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="dashboard-date-to" class="form-label">Fecha final</label>
                    <input id="dashboard-date-to" name="date_to" type="date" class="form-control">
                </div>
                <div class="col-lg-3 d-grid">
                    <button class="btn btn-outline-primary" type="submit">Actualizar periodo</button>
                </div>
                <div class="col-lg-3 text-lg-end">
                    <div class="small text-secondary">Última actualización</div>
                    <div id="dashboard-generated-at" class="fw-semibold">Pendiente</div>
                </div>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4" aria-live="polite">
        <?php
        $cards = [
            ['products', 'Productos activos', '0'],
            ['inventory-value', 'Valor del inventario', '$0.00'],
            ['low-stock', 'Productos con stock bajo', '0'],
            ['out-of-stock', 'Productos agotados', '0'],
            ['warehouses', 'Almacenes activos', '0'],
            ['categories', 'Categorías activas', '0'],
            ['users', 'Usuarios activos', '0'],
            ['evidences', 'Evidencias activas', '0'],
        ];
        ?>
        <?php foreach ($cards as [$id, $label, $default]): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card dashboard-metric h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-secondary small mb-2"><?= $e($label) ?></div>
                        <div id="metric-<?= $e($id) ?>" class="h3 fw-bold mb-0"><?= $e($default) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-body py-3">
                    <h2 class="h5 mb-1">Entradas, salidas y transferencias</h2>
                    <div class="small text-secondary">Suma diaria de cantidades en movimientos confirmados.</div>
                </div>
                <div class="card-body dashboard-chart-wrap">
                    <canvas id="movement-chart" aria-label="Gráfica de movimientos por día" role="img"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-body py-3">
                    <h2 class="h5 mb-1">Distribución por almacén</h2>
                    <div class="small text-secondary">Valor referencial actual por almacén activo.</div>
                </div>
                <div class="card-body dashboard-chart-wrap">
                    <canvas id="warehouse-chart" aria-label="Gráfica de valor por almacén" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Últimos movimientos</h2>
                        <div class="small text-secondary">Incluye usuario responsable y evidencias activas.</div>
                    </div>
                    <?php if ($can('movimientos.ver')): ?>
                        <a class="btn btn-sm btn-outline-primary" href="<?= $e($url('/movimientos')) ?>">Ver historial</a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 dashboard-table">
                        <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Folio</th>
                            <th>Tipo</th>
                            <th>Ruta</th>
                            <th class="text-end">Cantidad</th>
                            <th>Responsable</th>
                            <th class="text-center">Evidencias</th>
                        </tr>
                        </thead>
                        <tbody id="dashboard-movements-body">
                        <tr><td colspan="7" class="text-center text-secondary py-5">Cargando movimientos…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Alertas de abastecimiento</h2>
                        <div class="small text-secondary">Productos agotados o por debajo del mínimo global.</div>
                    </div>
                    <?php if ($can('reportes.ver')): ?>
                        <a class="btn btn-sm btn-outline-warning" href="<?= $e($url('/reportes?report=stock-bajo')) ?>">Informe</a>
                    <?php endif; ?>
                </div>
                <div class="list-group list-group-flush" id="dashboard-low-stock">
                    <div class="list-group-item text-center text-secondary py-5">Cargando alertas…</div>
                </div>
            </div>
        </div>
    </div>
</div>
