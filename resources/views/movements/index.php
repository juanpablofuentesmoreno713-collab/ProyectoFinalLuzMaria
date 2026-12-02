<section
    id="movements-app"
    data-list-url="<?= $e($url('/api/movimientos')) ?>"
    data-options-url="<?= $e($url('/api/movimientos/opciones')) ?>"
    data-detail-base-url="<?= $e($url('/api/movimientos')) ?>"
    data-evidence-url="<?= $e($url('/evidencias')) ?>"
    data-can-view-evidence="<?= $can('evidencias.ver') ? '1' : '0' ?>"
    data-can-cancel="<?= $can('movimientos.anular') ? '1' : '0' ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Movimientos</li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">Movimientos de inventario</h1>
            <p class="text-secondary mb-0">Historial inmutable de entradas, salidas, transferencias y compensaciones.</p>
        </div>
        <?php if ($can('movimientos.crear')): ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-success" href="<?= $e($url('/movimientos/nuevo?tipo=ENTRADA')) ?>">Nueva entrada</a>
                <a class="btn btn-danger" href="<?= $e($url('/movimientos/nuevo?tipo=SALIDA')) ?>">Nueva salida</a>
                <a class="btn btn-primary" href="<?= $e($url('/movimientos/nuevo?tipo=TRANSFERENCIA')) ?>">Nueva transferencia</a>
            </div>
        <?php endif; ?>
    </div>

    <div id="movements-alert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form id="movements-filters" class="row g-3" autocomplete="off">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="movement-q">Buscar</label>
                    <input class="form-control" id="movement-q" name="q" type="search" maxlength="160" placeholder="Folio, motivo, producto o usuario">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="movement-type">Tipo</label>
                    <select class="form-select" id="movement-type" name="type">
                        <option value="all">Todos</option>
                        <option value="ENTRADA">Entrada</option>
                        <option value="SALIDA">Salida</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="movement-state">Estado</label>
                    <select class="form-select" id="movement-state" name="state">
                        <option value="all">Todos</option>
                        <option value="CONFIRMADO">Confirmados</option>
                        <option value="ANULADO">Anulados</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="movement-warehouse">Almacén</label>
                    <select class="form-select" id="movement-warehouse" name="warehouse_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="movement-product">Producto</label>
                    <select class="form-select" id="movement-product" name="product_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label" for="movement-user">Usuario</label>
                    <select class="form-select" id="movement-user" name="user_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="movement-from">Desde</label>
                    <input class="form-control" id="movement-from" name="date_from" type="date">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="movement-to">Hasta</label>
                    <input class="form-control" id="movement-to" name="date_to" type="date">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="movement-per-page">Filas</label>
                    <select class="form-select" id="movement-per-page" name="per_page">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2 d-flex align-items-end">
                    <button class="btn btn-outline-secondary w-100" id="movements-clear" type="button">Limpiar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-3">
            <span class="fw-semibold">Historial</span>
            <span id="movements-count" class="small text-secondary">Cargando…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Origen / destino</th>
                    <th>Responsable</th>
                    <th class="text-end">Productos</th>
                    <th class="text-end">Cantidad</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
                </thead>
                <tbody id="movements-body">
                    <tr><td colspan="9" class="text-center text-secondary py-5">Cargando movimientos…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span id="movements-page-label" class="small text-secondary"></span>
            <nav aria-label="Paginación de movimientos">
                <ul class="pagination pagination-sm mb-0" id="movements-pagination"></ul>
            </nav>
        </div>
    </div>

    <div class="modal fade" id="movement-detail-modal" tabindex="-1" aria-labelledby="movement-detail-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="movement-detail-title">Detalle del movimiento</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="movement-detail-body">
                    <div class="text-center text-secondary py-5">Cargando…</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <?php if ($can('movimientos.anular')): ?>
        <div class="modal fade" id="movement-cancel-modal" tabindex="-1" aria-labelledby="movement-cancel-title" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="movement-cancel-form">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="movement-cancel-title">Anular movimiento</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                El movimiento original no se eliminará. Se generará una operación compensatoria que revierta sus existencias.
                            </div>
                            <input type="hidden" id="movement-cancel-id">
                            <div class="mb-3">
                                <label class="form-label" for="movement-cancel-reason">Motivo de anulación <span class="text-danger">*</span></label>
                                <input class="form-control" id="movement-cancel-reason" name="motivo" required minlength="3" maxlength="255">
                                <div class="invalid-feedback" data-error-for="motivo"></div>
                            </div>
                            <div>
                                <label class="form-label" for="movement-cancel-notes">Observaciones</label>
                                <textarea class="form-control" id="movement-cancel-notes" name="observaciones" rows="3" maxlength="4000"></textarea>
                                <div class="invalid-feedback" data-error-for="observaciones"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger" id="movement-cancel-submit">Generar compensación</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
