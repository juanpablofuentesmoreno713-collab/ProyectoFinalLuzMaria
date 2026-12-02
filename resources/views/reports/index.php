<div id="reports-app"
     data-options-url="<?= $e($url('/api/reportes/opciones')) ?>"
     data-report-base-url="<?= $e($url('/api/reportes')) ?>"
     data-can-export="<?= $can('reportes.exportar') ? '1' : '0' ?>"
     data-preferred-per-page="<?= $e($preferences['per_page'] ?? 25) ?>">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <span class="badge text-bg-primary mb-2">Etapa 08</span>
            <h1 class="h2 mb-1">Informes dinámicos</h1>
            <p class="text-secondary mb-0">Consulta datos reales y exporta exactamente los filtros aplicados.</p>
        </div>
        <?php if ($can('dashboard.ver')): ?>
            <a class="btn btn-outline-primary" href="<?= $e($url('/dashboard')) ?>">Volver al Dashboard</a>
        <?php endif; ?>
    </div>

    <div id="reports-alert" class="alert d-none" role="alert"></div>

    <form id="reports-filters" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-5" data-filter="report">
                    <label for="report-select" class="form-label">Informe</label>
                    <select id="report-select" class="form-select" required></select>
                    <div id="report-description" class="form-text"></div>
                </div>
                <div class="col-lg-4" data-filter="q">
                    <label for="report-q" class="form-label">Buscar</label>
                    <input id="report-q" type="search" class="form-control" maxlength="160" placeholder="SKU, folio, producto, usuario…">
                </div>
                <div class="col-lg-3" data-filter="status">
                    <label for="report-status" class="form-label">Estado del producto</label>
                    <select id="report-status" class="form-select">
                        <option value="all">Todos</option>
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3" data-filter="date_from">
                    <label for="report-date-from" class="form-label">Fecha inicial</label>
                    <input id="report-date-from" type="date" class="form-control">
                </div>
                <div class="col-sm-6 col-lg-3" data-filter="date_to">
                    <label for="report-date-to" class="form-label">Fecha final</label>
                    <input id="report-date-to" type="date" class="form-control">
                </div>
                <div class="col-md-6 col-lg-3" data-filter="product_id">
                    <label for="report-product" class="form-label">Producto</label>
                    <select id="report-product" class="form-select"><option value="">Todos</option></select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="category_id">
                    <label for="report-category" class="form-label">Categoría</label>
                    <select id="report-category" class="form-select"><option value="">Todas</option></select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="warehouse_id">
                    <label for="report-warehouse" class="form-label">Almacén</label>
                    <select id="report-warehouse" class="form-select"><option value="">Todos</option></select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="user_id">
                    <label for="report-user" class="form-label">Responsable</label>
                    <select id="report-user" class="form-select"><option value="">Todos</option></select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="movement_type">
                    <label for="report-movement-type" class="form-label">Tipo de movimiento</label>
                    <select id="report-movement-type" class="form-select">
                        <option value="all">Todos</option>
                        <option value="ENTRADA">Entrada</option>
                        <option value="SALIDA">Salida</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                    </select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="movement_status">
                    <label for="report-movement-status" class="form-label">Estado del movimiento</label>
                    <select id="report-movement-status" class="form-select">
                        <option value="all">Todos</option>
                        <option value="CONFIRMADO">Confirmado</option>
                        <option value="ANULADO">Anulado</option>
                        <option value="BORRADOR">Borrador</option>
                    </select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="module">
                    <label for="report-module" class="form-label">Módulo</label>
                    <select id="report-module" class="form-select"><option value="">Todos</option></select>
                </div>
                <div class="col-md-6 col-lg-3" data-filter="action">
                    <label for="report-action" class="form-label">Acción</label>
                    <select id="report-action" class="form-select"><option value="">Todas</option></select>
                </div>
                <div class="col-md-4 col-lg-2" data-filter="per_page">
                    <label for="report-per-page" class="form-label">Por página</label>
                    <select id="report-per-page" class="form-select">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-8 col-lg-4 d-flex align-items-end gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">Aplicar filtros</button>
                    <button id="report-clear" class="btn btn-outline-secondary" type="button">Limpiar</button>
                </div>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h2 id="report-title" class="h4 mb-1">Informe</h2>
            <div id="report-generated" class="small text-secondary"></div>
        </div>
        <?php if ($can('reportes.exportar')): ?>
            <div class="btn-group" role="group" aria-label="Exportar informe">
                <button class="btn btn-outline-success" type="button" data-export-format="xlsx">Excel</button>
                <button class="btn btn-outline-danger" type="button" data-export-format="pdf">PDF</button>
                <button class="btn btn-outline-secondary" type="button" data-export-format="csv">CSV</button>
            </div>
        <?php endif; ?>
    </div>

    <div id="report-summary" class="row g-3 mb-4"></div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span id="report-count" class="fw-semibold">0 registros</span>
            <span id="report-page-label" class="small text-secondary">Página 1 de 1</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 report-table">
                <thead><tr id="report-head"></tr></thead>
                <tbody id="report-body">
                    <tr><td class="text-center text-secondary py-5">Selecciona un informe.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-body d-flex justify-content-end">
            <nav aria-label="Paginación de informes"><ul id="report-pagination" class="pagination pagination-sm mb-0"></ul></nav>
        </div>
    </div>
</div>
