<section class="text-center py-5">
    <div class="display-1 fw-bold text-primary">404</div>
    <h1 class="h3">Recurso no encontrado</h1>
    <p class="text-secondary"><?= $e($message ?? 'La ruta solicitada no existe.') ?></p>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
