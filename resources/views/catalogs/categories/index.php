<?php
$canCreate = $can('categorias.crear');
$canEdit = $can('categorias.editar');
$canChangeState = $can('categorias.eliminar');
?>
<div
    id="catalog-app"
    class="catalog-app"
    data-catalog="categories"
    data-api-url="<?= $e($url('/api/categorias')) ?>"
    data-can-create="<?= $canCreate ? '1' : '0' ?>"
    data-can-edit="<?= $canEdit ? '1' : '0' ?>"
    data-can-state="<?= $canChangeState ? '1' : '0' ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
>
    <nav aria-label="Migas de pan" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Categorías</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <span class="badge text-bg-primary mb-2">Catálogo</span>
            <h1 class="h2 mb-1">Categorías</h1>
            <p class="text-secondary mb-0">Clasifica los productos y administra su ciclo de vida mediante bajas lógicas.</p>
        </div>
        <?php if ($canCreate): ?>
            <button class="btn btn-primary" type="button" data-action="create">
                Nueva categoría
            </button>
        <?php endif; ?>
    </div>

    <div id="catalog-message" class="alert d-none" role="status" aria-live="polite"></div>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="category-filter-title">
        <div class="card-body">
            <h2 id="category-filter-title" class="visually-hidden">Filtros de categorías</h2>
            <form id="catalog-filters" class="row g-3 align-items-end" novalidate>
                <div class="col-md-6 col-xl-5">
                    <label class="form-label" for="filter-q">Buscar</label>
                    <input class="form-control" id="filter-q" name="q" type="search" maxlength="120" placeholder="Nombre o descripción">
                </div>
                <div class="col-md-3 col-xl-2">
                    <label class="form-label" for="filter-status">Estado</label>
                    <select class="form-select" id="filter-status" name="status">
                        <option value="all">Todos</option>
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                    </select>
                </div>
                <div class="col-md-3 col-xl-2">
                    <label class="form-label" for="filter-per-page">Por página</label>
                    <select class="form-select" id="filter-per-page" name="per_page">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-xl-3 d-flex gap-2">
                    <button class="btn btn-outline-primary flex-grow-1" type="submit">Aplicar</button>
                    <button class="btn btn-outline-secondary" type="button" data-action="clear-filters">Limpiar</button>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="category-table-title">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 id="category-table-title" class="h5 mb-0">Resultados</h2>
            <span id="catalog-summary" class="small text-secondary">Cargando...</span>
        </div>
        <div class="position-relative">
            <div id="catalog-loading" class="catalog-loading d-none" aria-live="polite">
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando</span></div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 catalog-table">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-center">Productos</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Actualización</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody id="catalog-table-body"></tbody>
                </table>
            </div>
            <div id="catalog-empty" class="text-center text-secondary py-5 d-none">
                No hay categorías que coincidan con los filtros.
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span id="catalog-page-info" class="small text-secondary"></span>
            <nav aria-label="Paginación de categorías">
                <ul id="catalog-pagination" class="pagination pagination-sm mb-0"></ul>
            </nav>
        </div>
    </section>

    <div class="modal fade" id="catalog-form-modal" tabindex="-1" aria-labelledby="catalog-form-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="catalog-form" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="catalog-form-title">Nueva categoría</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" value="">
                        <div class="mb-3">
                            <label class="form-label" for="category-name">Nombre <span class="text-danger">*</span></label>
                            <input class="form-control" id="category-name" name="nombre" type="text" minlength="3" maxlength="120" required autocomplete="off">
                            <div class="invalid-feedback" data-error-for="nombre">Escribe un nombre de 3 a 120 caracteres.</div>
                        </div>
                        <div>
                            <label class="form-label" for="category-description">Descripción</label>
                            <textarea class="form-control" id="category-description" name="descripcion" rows="4" maxlength="500"></textarea>
                            <div class="d-flex justify-content-between mt-1">
                                <div class="invalid-feedback d-block visually-hidden" data-error-for="descripcion"></div>
                                <small class="text-secondary">Máximo 500 caracteres.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" data-submit-label="Guardar categoría">
                            Guardar categoría
                        </button>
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
                <div class="modal-body">
                    <p id="catalog-confirm-message" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="catalog-confirm-button">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</div>
