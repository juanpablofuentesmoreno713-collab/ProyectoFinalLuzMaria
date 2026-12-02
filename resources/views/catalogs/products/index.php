<?php
$canCreate = $can('productos.crear');
$canEdit = $can('productos.editar');
$canChangeState = $can('productos.eliminar');
?>
<div
    id="catalog-app"
    class="catalog-app"
    data-catalog="products"
    data-api-url="<?= $e($url('/api/productos')) ?>"
    data-options-url="<?= $e($url('/api/productos/opciones')) ?>"
    data-can-create="<?= $canCreate ? '1' : '0' ?>"
    data-can-edit="<?= $canEdit ? '1' : '0' ?>"
    data-can-state="<?= $canChangeState ? '1' : '0' ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
>
    <nav aria-label="Migas de pan" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Productos</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <span class="badge text-bg-primary mb-2">Catálogo</span>
            <h1 class="h2 mb-1">Productos</h1>
            <p class="text-secondary mb-0">Administra datos maestros. Las existencias solo cambiarán mediante movimientos autorizados.</p>
        </div>
        <?php if ($canCreate): ?>
            <button class="btn btn-primary" type="button" data-action="create">Nuevo producto</button>
        <?php endif; ?>
    </div>

    <div id="catalog-message" class="alert d-none" role="status" aria-live="polite"></div>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="product-filter-title">
        <div class="card-body">
            <h2 id="product-filter-title" class="visually-hidden">Filtros de productos</h2>
            <form id="catalog-filters" class="row g-3 align-items-end" novalidate>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="filter-q">Buscar</label>
                    <input class="form-control" id="filter-q" name="q" type="search" maxlength="160" placeholder="SKU, nombre, descripción o categoría">
                </div>
                <div class="col-md-6 col-xl-3">
                    <label class="form-label" for="filter-category">Categoría</label>
                    <select class="form-select" id="filter-category" name="category_id">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-md-4 col-xl-2">
                    <label class="form-label" for="filter-status">Estado</label>
                    <select class="form-select" id="filter-status" name="status">
                        <option value="all">Todos</option>
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                    </select>
                </div>
                <div class="col-md-4 col-xl-1">
                    <label class="form-label" for="filter-per-page">Filas</label>
                    <select class="form-select" id="filter-per-page" name="per_page">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-4 col-xl-2 d-flex gap-2">
                    <button class="btn btn-outline-primary flex-grow-1" type="submit">Aplicar</button>
                    <button class="btn btn-outline-secondary" type="button" data-action="clear-filters">Limpiar</button>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="product-table-title">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 id="product-table-title" class="h5 mb-0">Resultados</h2>
            <span id="catalog-summary" class="small text-secondary">Cargando...</span>
        </div>
        <div class="position-relative">
            <div id="catalog-loading" class="catalog-loading d-none" aria-live="polite">
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando</span></div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 catalog-table catalog-products-table">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">SKU</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Unidad</th>
                        <th scope="col" class="text-end">Precio</th>
                        <th scope="col" class="text-end">Stock mín.</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody id="catalog-table-body"></tbody>
                </table>
            </div>
            <div id="catalog-empty" class="text-center text-secondary py-5 d-none">
                No hay productos que coincidan con los filtros.
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span id="catalog-page-info" class="small text-secondary"></span>
            <nav aria-label="Paginación de productos"><ul id="catalog-pagination" class="pagination pagination-sm mb-0"></ul></nav>
        </div>
    </section>

    <div class="modal fade" id="catalog-form-modal" tabindex="-1" aria-labelledby="catalog-form-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="catalog-form" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="catalog-form-title">Nuevo producto</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" value="">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="product-sku">SKU <span class="text-danger">*</span></label>
                                <input class="form-control text-uppercase" id="product-sku" name="sku" type="text" minlength="2" maxlength="80" pattern="[A-Za-z0-9][A-Za-z0-9._-]*" required autocomplete="off">
                                <div class="invalid-feedback" data-error-for="sku">Usa de 2 a 80 letras, números, puntos, guiones o guiones bajos.</div>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="product-name">Nombre <span class="text-danger">*</span></label>
                                <input class="form-control" id="product-name" name="nombre" type="text" minlength="3" maxlength="160" required autocomplete="off">
                                <div class="invalid-feedback" data-error-for="nombre">Escribe un nombre de 3 a 160 caracteres.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-category">Categoría <span class="text-danger">*</span></label>
                                <select class="form-select" id="product-category" name="categoria_id" required>
                                    <option value="">Selecciona una categoría</option>
                                </select>
                                <div class="invalid-feedback" data-error-for="categoria_id">Selecciona una categoría activa.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-unit">Unidad de medida <span class="text-danger">*</span></label>
                                <select class="form-select" id="product-unit" name="unidad_medida" required>
                                    <option value="">Selecciona una unidad</option>
                                </select>
                                <div class="invalid-feedback" data-error-for="unidad_medida">Selecciona una unidad de medida.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-price">Precio unitario <span class="text-danger">*</span></label>
                                <input class="form-control" id="product-price" name="precio_unitario" type="number" min="0" max="9999999999999.99" step="0.01" value="0.00" required inputmode="decimal">
                                <div class="invalid-feedback" data-error-for="precio_unitario">Indica un precio mayor o igual a cero con máximo dos decimales.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-minimum">Stock mínimo <span class="text-danger">*</span></label>
                                <input class="form-control" id="product-minimum" name="stock_minimo" type="number" min="0" max="999999999999.999" step="0.001" value="0.000" required inputmode="decimal">
                                <div class="invalid-feedback" data-error-for="stock_minimo">Indica una cantidad mayor o igual a cero con máximo tres decimales.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="product-description">Descripción</label>
                                <textarea class="form-control" id="product-description" name="descripcion" rows="4" maxlength="2000"></textarea>
                                <div class="invalid-feedback" data-error-for="descripcion"></div>
                                <small class="text-secondary">Máximo 2,000 caracteres.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" data-submit-label="Guardar producto">Guardar producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="catalog-confirm-modal" tabindex="-1" aria-labelledby="catalog-confirm-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="catalog-confirm-title">Confirmar operación</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"><p id="catalog-confirm-message" class="mb-0"></p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="catalog-confirm-button">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</div>
