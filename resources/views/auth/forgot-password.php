<div class="card border-0 shadow-lg rounded-4">
    <div class="card-body p-4 p-md-5">
        <h2 class="h4 mb-1">Recuperar contraseña</h2>
        <p class="text-secondary mb-4">
            Escribe tu correo. Por seguridad, la respuesta será la misma exista o no una cuenta asociada.
        </p>

        <form action="<?= $e($url('/olvide-password')) ?>" method="post" novalidate>
            <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
            <div class="mb-4">
                <label for="email" class="form-label">Correo electrónico</label>
                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    maxlength="190"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">Enviar instrucciones</button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= $e($url('/login')) ?>">Volver al inicio de sesión</a>
        </div>
    </div>
</div>
