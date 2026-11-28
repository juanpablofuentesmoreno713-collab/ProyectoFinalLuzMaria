<?php foreach ($flashMessages as $type => $message): ?>
    <?php
    $bootstrapType = match ($type) {
        'error' => 'danger',
        'warning' => 'warning',
        'success' => 'success',
        default => 'info',
    };
    ?>
    <div class="alert alert-<?= $e($bootstrapType) ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= $e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endforeach; ?>

<?php if ($validationErrors !== []): ?>
    <div class="alert alert-danger shadow-sm" role="alert">
        <div class="fw-semibold mb-1">Revisa la información capturada:</div>
        <ul class="mb-0 ps-3">
            <?php foreach ($validationErrors as $messages): ?>
                <?php foreach ((array) $messages as $message): ?>
                    <li><?= $e($message) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
