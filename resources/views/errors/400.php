<section class="text-center py-5">
    <div class="display-1 fw-bold text-warning">400</div>
    <h1 class="h3">Solicitud no válida</h1>
    <p class="text-secondary"><?= $e($message ?? 'Revisa los datos enviados.') ?></p>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
