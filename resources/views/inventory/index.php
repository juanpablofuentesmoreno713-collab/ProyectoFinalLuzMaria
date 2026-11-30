<section
    id="inventory-app"
    data-list-url="<?= $e($url('/api/existencias')) ?>"
    data-options-url="<?= $e($url('/api/existencias/opciones')) ?>"
    data-kardex-url="<?= $e($url('/kardex')) ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Existencias</li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">Existencias actuales</h1>
            <p class="text-secondary mb-0">Inventario por producto y almacén. Las cantidades solo cambian mediante movimientos confirmados.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($can('kardex.ver')): ?>
                <a class="btn btn-outline-primary" href="<?= $e($url('/kardex')) ?>">Consultar Kardex</a>
            <?php endif; ?>
            <?php if ($can('movimientos.crear')): ?>
                <a class="btn btn-success" href="<?= $e($url('/movimientos/nuevo?tipo=ENTRADA')) ?>">Nueva entrada</a>
                <a class="btn btn-danger" href="<?= $e($url('/movimientos/nuevo?tipo=SALIDA')) ?>">Nueva salida</a>
                <a class="btn btn-primary" href="<?= $e($url('/movimientos/nuevo?tipo=TRANSFERENCIA')) ?>">Transferir</a>
            <?php endif; ?>
        </div>
    </div>

    <div id="inventory-alert" class="alert d-none" role="alert"></div>

    <div class="row g-3 mb-4" aria-live="polite">
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Productos</div>
                <div class="fs-4 fw-semibold" id="summary-products">—</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Almacenes</div>
                <div class="fs-4 fw-semibold" id="summary-warehouses">—</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Unidades</div>
                <div class="fs-4 fw-semibold" id="summary-units">—</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Stock bajo</div>
                <div class="fs-4 fw-semibold text-warning-emphasis" id="summary-low">—</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Agotados</div>
                <div class="fs-4 fw-semibold text-danger" id="summary-out">—</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100 shadow-sm border-0"><div class="card-body">
                <div class="small text-secondary">Valor referencial</div>
                <div class="fs-5 fw-semibold" id="summary-value">—</div>
            </div></div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form id="inventory-filters" class="row g-3" autocomplete="off">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="inventory-q">Buscar</label>
                    <input class="form-control" id="inventory-q" name="q" type="search" maxlength="160" placeholder="SKU, producto o almacén">
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="inventory-warehouse">Almacén</label>
                    <select class="form-select" id="inventory-warehouse" name="warehouse_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="inventory-category">Categoría</label>
                    <select class="form-select" id="inventory-category" name="category_id">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="inventory-product">Producto</label>
                    <select class="form-select" id="inventory-product" name="product_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="inventory-status">Estado</label>
                    <select class="form-select" id="inventory-status" name="stock_status">
                        <option value="all">Todos</option>
                        <option value="available">Con existencia</option>
                        <option value="low">Stock bajo</option>
                        <option value="out">Agotados</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="inventory-per-page">Filas</label>
                    <select class="form-select" id="inventory-per-page" name="per_page">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2 d-flex align-items-end">
                    <button class="btn btn-outline-secondary w-100" id="inventory-clear" type="button">Limpiar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-3">
            <span class="fw-semibold">Inventario</span>
            <span id="inventory-count" class="small text-secondary">Cargando…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Almacén</th>
                    <th scope="col" class="text-end">Existencia</th>
                    <th scope="col" class="text-end">Mínimo</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Valor</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
                </thead>
                <tbody id="inventory-body">
                    <tr><td colspan="8" class="text-center text-secondary py-5">Cargando existencias…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span id="inventory-page-label" class="small text-secondary"></span>
            <nav aria-label="Paginación de existencias">
                <ul class="pagination pagination-sm mb-0" id="inventory-pagination"></ul>
            </nav>
        </div>
    </div>
</section>
