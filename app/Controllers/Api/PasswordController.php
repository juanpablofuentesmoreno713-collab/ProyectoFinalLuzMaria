<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\PasswordService;

final class PasswordController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly PasswordService $passwordService
    ) {
        parent::__construct($session, $config);
    }

    public function forgot(Request $request): Response
    {
        $this->passwordService->requestRecovery((string) $request->input('email', ''), $request);

        return $this->success(
            'Si la dirección corresponde a una cuenta disponible, se enviaron instrucciones.',
            []
        );
    }

    public function reset(Request $request): Response
    {
        $this->passwordService->resetPassword(
            (string) $request->input('token', ''),
            (string) $request->input('password', ''),
            (string) $request->input('password_confirmation', ''),
            $request
        );

        return $this->success('La contraseña se actualizó correctamente.');
    }

    public function requestChange(Request $request): Response
    {
        $this->passwordService->requestAuthenticatedChange(
            $this->actorId(),
            (string) $request->input('current_password', ''),
            (string) $request->input('password', ''),
            (string) $request->input('password_confirmation', ''),
            $request
        );

        return $this->success('Se envió el enlace de confirmación al correo de la cuenta.');
    }

    public function confirmChange(Request $request): Response
    {
        $this->passwordService->confirmAuthenticatedChange((string) $request->input('token', ''), $request);

        return $this->success('El cambio de contraseña fue confirmado.');
    }
}
