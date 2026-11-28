<section class="text-center py-5">
    <div class="display-1 fw-bold text-danger">403</div>
    <h1 class="h3">Acceso denegado</h1>
    <p class="text-secondary"><?= $e($message ?? 'No tienes permiso para acceder a este recurso.') ?></p>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
