<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Helpers\Url;
use App\Services\PasswordService;

final class PasswordController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly PasswordService $passwordService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function showForgot(Request $request): Response
    {
        return $this->render('auth/forgot-password', [
            'pageTitle' => 'Recuperar contraseña',
        ], 'layouts/auth');
    }

    public function requestReset(Request $request): Response
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $this->passwordService->requestRecovery($email, $request);
        $this->session->flash(
            'success',
            'Si la dirección corresponde a una cuenta disponible, recibirás instrucciones para continuar.'
        );

        return $this->redirect('/olvide-password');
    }

    public function showReset(Request $request): Response
    {
        $token = strtolower(trim((string) $request->query()['token'] ?? ''));

        return $this->render('auth/reset-password', [
            'pageTitle' => 'Restablecer contraseña',
            'token' => $token,
            'tokenValid' => $this->passwordService->isTokenValid($token, PasswordService::TYPE_RECOVERY),
        ], 'layouts/auth');
    }

    public function reset(Request $request): Response
    {
        $token = strtolower(trim((string) $request->input('token', '')));

        try {
            $this->passwordService->resetPassword(
                $token,
                (string) $request->input('password', ''),
                (string) $request->input('password_confirmation', ''),
                $request
            );
            $this->session->flash(
                'success',
                'La contraseña se actualizó. Inicia sesión nuevamente con tus nuevas credenciales.'
            );

            return $this->redirect('/login');
        } catch (ValidationException|ConflictException $exception) {
            $this->session->flashErrors($exception->errors());
            $this->session->flash('error', $exception->getMessage());

            return $this->redirect('/restablecer-password?token=' . rawurlencode($token));
        }
    }

    public function showChangeConfirmation(Request $request): Response
    {
        $token = strtolower(trim((string) $request->query()['token'] ?? ''));

        return $this->render('auth/confirm-password-change', [
            'pageTitle' => 'Confirmar cambio de contraseña',
            'token' => $token,
            'tokenValid' => $this->passwordService->isTokenValid(
                $token,
                PasswordService::TYPE_CHANGE_CONFIRMATION
            ),
        ], 'layouts/auth');
    }

    public function confirmChange(Request $request): Response
    {
        $token = strtolower(trim((string) $request->input('token', '')));

        try {
            $this->passwordService->confirmAuthenticatedChange($token, $request);
            $this->session->flash(
                'success',
                'El cambio quedó confirmado. Las sesiones anteriores fueron invalidadas.'
            );

            return $this->redirect('/login');
        } catch (ValidationException|ConflictException $exception) {
            $this->session->flashErrors($exception->errors());
            $this->session->flash('error', $exception->getMessage());

            return $this->redirect('/confirmar-cambio-password?token=' . rawurlencode($token));
        }
    }
}
