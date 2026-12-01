<section
    id="evidence-app"
    data-list-url="<?= $e($url('/api/evidencias')) ?>"
    data-options-url="<?= $e($url('/api/evidencias/opciones')) ?>"
    data-storage-status-url="<?= $e($url('/api/evidencias/estado-almacenamiento')) ?>"
    data-upload-base-url="<?= $e($url('/api/movimientos')) ?>"
    data-detail-base-url="<?= $e($url('/api/evidencias')) ?>"
    data-can-upload="<?= $can('evidencias.crear') ? '1' : '0' ?>"
    data-can-delete="<?= $can('evidencias.eliminar') ? '1' : '0' ?>"
    data-preferred-per-page="<?= $e($preferences['per_page'] ?? 15) ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="<?= $e($url('/movimientos')) ?>">Movimientos</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Evidencias</li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">Evidencias digitales</h1>
            <p class="text-secondary mb-0">Archivos vinculados a movimientos y almacenados fuera del directorio público.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($can('archivos.administrar')): ?>
                <a class="btn btn-outline-secondary" href="<?= $e($url('/archivos')) ?>">Administrador remoto</a>
            <?php endif; ?>
            <?php if ($can('evidencias.crear')): ?>
                <button class="btn btn-primary" id="evidence-open-upload" type="button">Adjuntar evidencia</button>
            <?php endif; ?>
        </div>
    </div>

    <div id="evidence-alert" class="alert d-none" role="alert"></div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="small text-secondary">Almacenamiento</div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <span id="evidence-storage-indicator" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                        <span id="evidence-storage-status" class="fw-semibold">Comprobando…</span>
                    </div>
                    <div id="evidence-storage-detail" class="small text-secondary mt-1"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="small text-secondary">Resultados filtrados</div>
                    <div id="evidence-total" class="fs-4 fw-semibold">—</div>
                    <div class="small text-secondary">Metadatos registrados en MySQL</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="small text-secondary">Integridad</div>
                    <div class="fw-semibold mt-1">SHA-256 + tamaño remoto</div>
                    <div class="small text-secondary">La descarga vuelve a verificar el contenido cuando está habilitado.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form id="evidence-filters" class="row g-3" autocomplete="off">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="evidence-q">Buscar</label>
                    <input class="form-control" id="evidence-q" name="q" type="search" maxlength="180" placeholder="Archivo, folio, usuario o checksum">
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label" for="evidence-movement">Movimiento</label>
                    <select class="form-select" id="evidence-movement" name="movement_id">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="evidence-status">Estado</label>
                    <select class="form-select" id="evidence-status" name="status">
                        <option value="ACTIVA">Activas</option>
                        <option value="ELIMINADA">Eliminadas</option>
                        <option value="ALL">Todas</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="form-label" for="evidence-per-page">Filas</label>
                    <select class="form-select" id="evidence-per-page" name="per_page">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="form-label" for="evidence-date-from">Desde</label>
                    <input class="form-control" id="evidence-date-from" name="date_from" type="date">
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="form-label" for="evidence-date-to">Hasta</label>
                    <input class="form-control" id="evidence-date-to" name="date_to" type="date">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button class="btn btn-outline-secondary" id="evidence-clear" type="button">Limpiar filtros</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Archivos asociados</span>
            <span id="evidence-count" class="small text-secondary">Cargando…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Archivo</th>
                    <th>Movimiento</th>
                    <th>Tipo y tamaño</th>
                    <th>Cargado por</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
                </thead>
                <tbody id="evidence-body">
                    <tr><td colspan="6" class="text-center text-secondary py-5">Cargando evidencias…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span id="evidence-page-label" class="small text-secondary"></span>
            <nav aria-label="Paginación de evidencias">
                <ul id="evidence-pagination" class="pagination pagination-sm mb-0"></ul>
            </nav>
        </div>
    </div>
</section>

<?php if ($can('evidencias.crear')): ?>
<div class="modal fade" id="evidence-upload-modal" tabindex="-1" aria-labelledby="evidence-upload-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="evidence-upload-form" enctype="multipart/form-data" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="evidence-upload-title">Adjuntar evidencia</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small">
                        Los archivos se renombran internamente, se verifican por contenido y se organizan por año, mes y folio.
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="evidence-upload-movement">Movimiento</label>
                        <select class="form-select" id="evidence-upload-movement" name="movement_id" required>
                            <option value="">Selecciona un movimiento</option>
                        </select>
                        <div class="invalid-feedback" data-error-for="movement_id">Selecciona un movimiento.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="evidence-upload-file">Archivo</label>
                        <input class="form-control" id="evidence-upload-file" name="archivo" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        <div class="form-text" id="evidence-upload-help">Formatos y tamaño se cargarán desde la configuración.</div>
                        <div class="invalid-feedback" data-error-for="archivo">Selecciona un archivo válido.</div>
                    </div>
                    <div>
                        <label class="form-label" for="evidence-upload-description">Descripción opcional</label>
                        <textarea class="form-control" id="evidence-upload-description" name="descripcion" rows="3" maxlength="500" placeholder="Ejemplo: factura del proveedor o fotografía de recepción"></textarea>
                        <div class="invalid-feedback" data-error-for="descripcion"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="evidence-upload-submit">Cargar evidencia</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
