<section
    id="remote-files-app"
    data-list-url="<?= $e($url('/api/archivos')) ?>"
    data-status-url="<?= $e($url('/api/archivos/estado')) ?>"
    data-download-url="<?= $e($url('/api/archivos/descargar')) ?>"
    data-directory-url="<?= $e($url('/api/archivos/directorios')) ?>"
    data-file-url="<?= $e($url('/api/archivos/archivo')) ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="<?= $e($url('/evidencias')) ?>">Evidencias</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Archivos remotos</li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">Administrador de archivos remotos</h1>
            <p class="text-secondary mb-0">Navegación confinada a la raíz autorizada. Las evidencias activas deben eliminarse desde su módulo.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary" id="remote-refresh" type="button">Actualizar</button>
            <button class="btn btn-primary" id="remote-open-directory" type="button">Nueva carpeta</button>
        </div>
    </div>

    <div id="remote-alert" class="alert d-none" role="alert"></div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-secondary">Ruta autorizada actual</div>
                <div id="remote-current-path" class="font-monospace fw-semibold">/</div>
            </div>
            <div class="text-md-end">
                <div class="small text-secondary">Estado del transporte</div>
                <div><span id="remote-status-badge" class="badge text-bg-secondary">Comprobando</span></div>
                <div id="remote-status-detail" class="small text-secondary mt-1"></div>
            </div>
        </div>
        <div class="card-footer bg-body">
            <nav aria-label="Ruta de archivos remotos">
                <ol id="remote-breadcrumb" class="breadcrumb mb-0"></ol>
            </nav>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Contenido del directorio</span>
            <span id="remote-count" class="small text-secondary">Cargando…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th class="text-end">Tamaño</th>
                    <th>Modificado</th>
                    <th class="text-end">Acciones</th>
                </tr>
                </thead>
                <tbody id="remote-body">
                    <tr><td colspan="5" class="text-center text-secondary py-5">Cargando directorio…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<div class="modal fade" id="remote-directory-modal" tabindex="-1" aria-labelledby="remote-directory-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="remote-directory-form" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="remote-directory-title">Crear carpeta remota</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">Se creará dentro de <span id="remote-directory-parent" class="font-monospace">/</span>.</p>
                    <label class="form-label" for="remote-directory-name">Nombre</label>
                    <input class="form-control" id="remote-directory-name" name="nombre" type="text" maxlength="120" pattern="[^/\\]+" required autocomplete="off">
                    <div class="invalid-feedback" data-error-for="nombre">Escribe un nombre válido sin diagonales.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="remote-directory-submit">Crear carpeta</button>
                </div>
            </form>
        </div>
    </div>
</div>
