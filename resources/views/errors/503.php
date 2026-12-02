<section class="text-center py-5">
    <div class="display-1 fw-bold text-warning">503</div>
    <h1 class="h3">Mantenimiento programado</h1>
    <p class="text-secondary mx-auto error-message">
        <?= $e($message ?? 'SIGIMO se encuentra temporalmente en mantenimiento.') ?>
    </p>
    <?php if (!empty($startedAt)): ?>
        <p class="small text-secondary">Inicio: <?= $e($startedAt) ?></p>
    <?php endif; ?>
    <p class="small text-secondary">
        Puedes volver a intentarlo en aproximadamente <?= $e((string) max(1, (int) ceil(($retryAfter ?? 300) / 60))) ?> minuto(s).
    </p>
</section>
