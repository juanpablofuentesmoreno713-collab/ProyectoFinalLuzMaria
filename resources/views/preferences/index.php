<div
    id="preferences-app"
    data-api-url="<?= $e($url('/api/preferencias')) ?>"
    data-default-theme="<?= $e($preferences['theme'] ?? 'auto') ?>"
>
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
        <div>
            <h1 class="h2 mb-1">Preferencias</h1>
            <p class="text-secondary mb-0">Personaliza la visualización sin almacenar información sensible.</p>
        </div>
        <button class="btn btn-outline-danger" id="preferences-reset" type="button">Restablecer preferencias</button>
    </div>

    <div id="preferences-alert" class="alert d-none" role="alert"></div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Visualización</h2></div>
                <div class="card-body">
                    <form id="preferences-form" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="preference-theme">Tema</label>
                                <select class="form-select" id="preference-theme" name="theme">
                                    <option value="auto" <?= ($preferences['theme'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Automático</option>
                                    <option value="light" <?= ($preferences['theme'] ?? '') === 'light' ? 'selected' : '' ?>>Claro</option>
                                    <option value="dark" <?= ($preferences['theme'] ?? '') === 'dark' ? 'selected' : '' ?>>Oscuro</option>
                                </select>
                                <div class="form-text">Automático sigue la preferencia del sistema operativo.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="preference-density">Densidad de tablas</label>
                                <select class="form-select" id="preference-density" name="density">
                                    <option value="comfortable" <?= ($preferences['density'] ?? 'comfortable') === 'comfortable' ? 'selected' : '' ?>>Cómoda</option>
                                    <option value="compact" <?= ($preferences['density'] ?? '') === 'compact' ? 'selected' : '' ?>>Compacta</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="preference-per-page">Registros por página</label>
                                <select class="form-select" id="preference-per-page" name="per_page">
                                    <?php foreach ([10, 15, 25, 50, 100] as $size): ?>
                                        <option value="<?= $size ?>" <?= (int) ($preferences['per_page'] ?? 15) === $size ? 'selected' : '' ?>><?= $size ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="preference-last-warehouse">Último almacén seleccionado</label>
                                <input
                                    class="form-control"
                                    id="preference-last-warehouse"
                                    name="last_warehouse_id"
                                    type="number"
                                    min="1"
                                    value="<?= $e($preferences['last_warehouse_id'] ?? '') ?>"
                                    placeholder="Se actualiza desde movimientos"
                                >
                                <div class="form-text">También se guarda automáticamente al seleccionar un almacén en movimientos.</div>
                            </div>
                        </div>

                        <button class="btn btn-primary mt-4" type="submit">Guardar preferencias</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Privacidad</h2></div>
                <div class="card-body small text-secondary">
                    <p>Las preferencias se guardan en una cookie firmada con <code>APP_KEY</code>.</p>
                    <p>No contiene contraseña, correo, roles, permisos, tokens ni credenciales.</p>
                    <p class="mb-0">La firma detecta alteraciones, pero los valores no se consideran secretos.</p>
                </div>
            </div>
        </div>
    </div>
</div>
