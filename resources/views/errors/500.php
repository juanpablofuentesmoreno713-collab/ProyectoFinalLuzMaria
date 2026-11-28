<section class="text-center py-5">
    <div class="display-1 fw-bold text-danger">500</div>
    <h1 class="h3">Error interno</h1>
    <p class="text-secondary mx-auto error-message"><?= $e($message ?? 'Ocurrió un error interno.') ?></p>
    <?php if (!empty($requestId)): ?>
        <p class="small">Identificador de solicitud: <code><?= $e($requestId) ?></code></p>
    <?php endif; ?>
    <?php if (!empty($debug) && isset($exception)): ?>
        <details class="text-start bg-white border rounded p-3 my-4">
            <summary class="fw-semibold">Detalle de desarrollo</summary>
            <pre class="small mt-3 mb-0 text-wrap"><?= $e($exception::class . ': ' . $exception->getMessage()) ?></pre>
        </details>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= $e($url('/')) ?>">Volver al inicio</a>
</section>
