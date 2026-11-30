<section
    id="kardex-app"
    data-kardex-url="<?= $e($url('/api/kardex')) ?>"
    data-options-url="<?= $e($url('/api/existencias/opciones')) ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
    data-last-warehouse-id="<?= $e($preferences['last_warehouse_id'] ?? '') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="<?= $e($url('/existencias')) ?>">Existencias</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Kardex</li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">Kardex de inventario</h1>
            <p class="text-secondary mb-0">Historial auditable de entradas y salidas de un producto en un almacén.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= $e($url('/existencias')) ?>">Volver a existencias</a>
    </div>

    <div id="kardex-alert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form id="kardex-filters" class="row g-3" autocomplete="off">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="kardex-product">Producto <span class="text-danger">*</span></label>
                    <select class="form-select" id="kardex-product" name="product_id" required>
                        <option value="">Selecciona un producto</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="kardex-warehouse">Almacén <span class="text-danger">*</span></label>
                    <select class="form-select" id="kardex-warehouse" name="warehouse_id" required>
                        <option value="">Selecciona un almacén</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-2">
                    <label class="form-label" for="kardex-type">Tipo</label>
                    <select class="form-select" id="kardex-type" name="type">
                        <option value="all">Todos</option>
                        <option value="ENTRADA">Entrada</option>
                        <option value="SALIDA">Salida</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label class="form-label" for="kardex-from">Desde</label>
                    <input class="form-control" id="kardex-from" name="date_from" type="date">
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label class="form-label" for="kardex-to">Hasta</label>
                    <input class="form-control" id="kardex-to" name="date_to" type="date">
                </div>
                <div class="col-12 col-lg-1 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">Consultar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Movimientos del producto</span>
            <span id="kardex-count" class="small text-secondary">Selecciona producto y almacén.</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Folio</th>
                    <th>Tipo</th>
                    <th>Concepto</th>
                    <th class="text-end">Movimiento</th>
                    <th class="text-end">Anterior</th>
                    <th class="text-end">Resultante</th>
                    <th>Usuario</th>
                </tr>
                </thead>
                <tbody id="kardex-body">
                    <tr><td colspan="8" class="text-center text-secondary py-5">Selecciona los filtros obligatorios.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span id="kardex-page-label" class="small text-secondary"></span>
            <nav aria-label="Paginación del Kardex">
                <ul class="pagination pagination-sm mb-0" id="kardex-pagination"></ul>
            </nav>
        </div>
    </div>
</section>
