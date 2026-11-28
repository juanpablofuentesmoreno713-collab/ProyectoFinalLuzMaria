<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\Url;
use App\Services\AuthService;

final class AuthController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly AuthService $authService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function showLogin(Request $request): Response
    {
        return $this->render('auth/login', [
            'pageTitle' => 'Iniciar sesión',
        ], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            $errors = [];

            if ($email === '') {
                $errors['email'][] = 'El correo electrónico es obligatorio.';
            }

            if ($password === '') {
                $errors['password'][] = 'La contraseña es obligatoria.';
            }

            $this->session->flashErrors($errors);
            $this->session->flashInput(['email' => $email]);
            $this->session->flash('error', 'Completa los campos obligatorios.');

            return $this->redirect('/login');
        }

        $result = $this->authService->attempt($email, $password, $request);

        if (!$result->success) {
            $this->session->flashInput(['email' => $email]);
            $this->session->flash('error', $result->message);

            if ($result->retryAfterSeconds > 0) {
                $minutes = max(1, (int) ceil($result->retryAfterSeconds / 60));
                $this->session->flash('warning', "Podrás volver a intentarlo aproximadamente en {$minutes} minuto(s).");
            }

            return $this->redirect('/login');
        }

        $intended = (string) $this->session->pull('auth.intended', '');
        $destination = $this->url->isSafeInternal($intended) ? $intended : '/dashboard';
        $this->session->flash('success', 'Sesión iniciada correctamente.');

        return Response::redirect($this->url->to($destination));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout($request);
        $this->session->flash('success', 'La sesión se cerró correctamente.');

        return $this->redirect('/login');
    }
}
