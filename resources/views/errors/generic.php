<section class="text-center py-5">
    <div class="display-1 fw-bold text-secondary"><?= $e($status ?? 'Error') ?></div>
    <h1 class="h3">No fue posible completar la solicitud</h1>
    <p class="text-secondary"><?= $e($message ?? 'La solicitud no pudo procesarse.') ?></p>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
