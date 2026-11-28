<section class="text-center py-5">
    <div class="display-1 fw-bold text-warning">405</div>
    <h1 class="h3">Método no permitido</h1>
    <p class="text-secondary"><?= $e($message ?? 'El método HTTP no está permitido.') ?></p>
    <?php if (!empty($errors['allowed_methods'])): ?>
        <p>Métodos permitidos: <code><?= $e(implode(', ', $errors['allowed_methods'])) ?></code></p>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
