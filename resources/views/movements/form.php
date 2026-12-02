<?php
$typeLabels = [
    'ENTRADA' => ['title' => 'Entrada de inventario', 'class' => 'success', 'origin' => false, 'destination' => true],
    'SALIDA' => ['title' => 'Salida de inventario', 'class' => 'danger', 'origin' => true, 'destination' => false],
    'TRANSFERENCIA' => ['title' => 'Transferencia entre almacenes', 'class' => 'primary', 'origin' => true, 'destination' => true],
];
$typeConfig = $typeLabels[$movementType] ?? $typeLabels['ENTRADA'];
$endpoint = match ($movementType) {
    'SALIDA' => '/api/movimientos/salidas',
    'TRANSFERENCIA' => '/api/movimientos/transferencias',
    default => '/api/movimientos/entradas',
};
?>
<section
    id="movement-form-app"
    data-movement-type="<?= $e($movementType) ?>"
    data-submit-url="<?= $e($url($endpoint)) ?>"
    data-options-url="<?= $e($url('/api/movimientos/opciones')) ?>"
    data-availability-url="<?= $e($url('/api/existencias/disponibilidad')) ?>"
    data-history-url="<?= $e($url('/movimientos')) ?>"
    data-preferences-url="<?= $e($url('/api/preferencias')) ?>"
    data-last-warehouse-id="<?= $e($preferences['last_warehouse_id'] ?? '') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= $e($url('/dashboard')) ?>">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="<?= $e($url('/movimientos')) ?>">Movimientos</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $e($typeConfig['title']) ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-1"><?= $e($typeConfig['title']) ?></h1>
            <p class="text-secondary mb-0">La operación se confirmará en una sola transacción y no podrá editarse posteriormente.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= $e($url('/movimientos')) ?>">Cancelar</a>
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">Cambiar tipo</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= $e($url('/movimientos/nuevo?tipo=ENTRADA')) ?>">Entrada</a></li>
                    <li><a class="dropdown-item" href="<?= $e($url('/movimientos/nuevo?tipo=SALIDA')) ?>">Salida</a></li>
                    <li><a class="dropdown-item" href="<?= $e($url('/movimientos/nuevo?tipo=TRANSFERENCIA')) ?>">Transferencia</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div id="movement-form-alert" class="alert d-none" role="alert"></div>

    <form id="movement-form" novalidate>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">Datos generales</div>
            <div class="card-body">
                <div class="row g-3">
                    <?php if ($typeConfig['origin']): ?>
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="movement-origin">Almacén origen <span class="text-danger">*</span></label>
                            <select class="form-select" id="movement-origin" name="almacen_origen_id" required>
                                <option value="">Selecciona un almacén</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="almacen_origen_id"></div>
                        </div>
                    <?php endif; ?>
                    <?php if ($typeConfig['destination']): ?>
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="movement-destination">Almacén destino <span class="text-danger">*</span></label>
                            <select class="form-select" id="movement-destination" name="almacen_destino_id" required>
                                <option value="">Selecciona un almacén</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="almacen_destino_id"></div>
                        </div>
                    <?php endif; ?>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="movement-reason">Motivo <span class="text-danger">*</span></label>
                        <input class="form-control" id="movement-reason" name="motivo" required minlength="3" maxlength="255" placeholder="Ej. Compra a proveedor, consumo interno o reubicación">
                        <div class="invalid-feedback" data-error-for="motivo"></div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="movement-notes">Observaciones</label>
                        <textarea class="form-control" id="movement-notes" name="observaciones" rows="2" maxlength="4000"></textarea>
                        <div class="invalid-feedback" data-error-for="observaciones"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-semibold">Productos y cantidades</div>
                    <div class="small text-secondary">Cada producto puede aparecer una sola vez.</div>
                </div>
                <button class="btn btn-sm btn-outline-primary" id="movement-add-row" type="button">Agregar producto</button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="min-width: 320px;">Producto</th>
                        <?php if ($movementType !== 'ENTRADA'): ?>
                            <th class="text-end" style="min-width: 130px;">Disponible</th>
                        <?php endif; ?>
                        <th class="text-end" style="min-width: 170px;">Cantidad</th>
                        <th style="width: 80px;"></th>
                    </tr>
                    </thead>
                    <tbody id="movement-detail-rows"></tbody>
                </table>
            </div>
            <div class="card-footer bg-white">
                <div id="movement-details-error" class="text-danger small"></div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="<?= $e($url('/movimientos')) ?>">Cancelar</a>
            <button class="btn btn-<?= $e($typeConfig['class']) ?> px-4" id="movement-submit" type="submit">
                Confirmar <?= $e(strtolower($typeConfig['title'])) ?>
            </button>
        </div>
    </form>

    <template id="movement-row-template">
        <tr data-detail-row>
            <td>
                <select class="form-select" data-product required>
                    <option value="">Selecciona un producto</option>
                </select>
                <div class="invalid-feedback" data-product-error></div>
                <div class="form-text" data-product-meta></div>
            </td>
            <?php if ($movementType !== 'ENTRADA'): ?>
                <td class="text-end"><span class="fw-semibold" data-available>—</span></td>
            <?php endif; ?>
            <td>
                <div class="input-group">
                    <input class="form-control text-end" data-quantity type="number" min="0.001" step="0.001" max="999999999999.999" required>
                    <span class="input-group-text" data-unit>u.</span>
                </div>
                <div class="invalid-feedback d-block" data-quantity-error></div>
            </td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-danger" data-remove-row type="button" aria-label="Eliminar producto">×</button>
            </td>
        </tr>
    </template>
</section>
