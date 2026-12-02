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
use App\Services\AuthService;
use App\Services\PasswordService;
use App\Services\UserService;

final class ProfileController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly AuthService $authService,
        private readonly UserService $userService,
        private readonly PasswordService $passwordService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function show(Request $request): Response
    {
        return $this->render('profile/show', [
            'pageTitle' => 'Mi perfil',
            'user' => $this->authService->currentUser() ?? [],
        ]);
    }

    public function update(Request $request): Response
    {
        try {
            $this->userService->updateOwnProfile(
                $this->actorId(),
                (string) $request->input('nombre', ''),
                $request
            );
            $this->session->flash('success', 'El perfil se actualizó correctamente.');

            return $this->redirect('/perfil');
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, '/perfil', $request->body());
        }
    }

    public function changePassword(Request $request): Response
    {
        try {
            $this->passwordService->requestAuthenticatedChange(
                $this->actorId(),
                (string) $request->input('current_password', ''),
                (string) $request->input('password', ''),
                (string) $request->input('password_confirmation', ''),
                $request
            );
            $this->session->flash('success', 'Se envió un enlace al correo de la cuenta. La contraseña no cambiará hasta confirmar ese enlace.');

            return $this->redirect('/perfil');
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, '/perfil', []);
        }
    }
}
