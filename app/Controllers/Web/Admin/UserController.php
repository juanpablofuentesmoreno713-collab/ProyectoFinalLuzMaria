<?php

declare(strict_types=1);

namespace App\Controllers\Web\Admin;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Helpers\Url;
use App\Services\UserService;
use App\Validation\Validator;

final class UserController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly UserService $userService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $roleId = Validator::positiveId($request->input('role_id'));
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => (string) $request->input('status', 'all'),
            'role_id' => $roleId,
        ];
        $page = Validator::page($request->input('page', 1));
        $perPage = Validator::perPage($request->input('per_page', 15));

        return $this->render('admin/users/index', [
            'pageTitle' => 'Usuarios',
            'result' => $this->userService->paginate($filters, $page, $perPage),
            'roles' => $this->userService->activeRoles(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->render('admin/users/form', [
            'pageTitle' => 'Registrar usuario',
            'user' => null,
            'roles' => $this->userService->activeRoles(),
        ]);
    }

    public function store(Request $request): Response
    {
        try {
            $userId = $this->userService->create($request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El usuario se registró correctamente.');

            return $this->redirect("/admin/usuarios/{$userId}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, '/admin/usuarios/crear', $request->body());
        }
    }

    public function edit(Request $request): Response
    {
        $id = $this->routeId($request);

        return $this->render('admin/users/form', [
            'pageTitle' => 'Editar usuario',
            'user' => $this->userService->find($id),
            'roles' => $this->userService->activeRoles(),
        ]);
    }

    public function update(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->userService->update($id, $request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El usuario se actualizó correctamente.');

            return $this->redirect("/admin/usuarios/{$id}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, "/admin/usuarios/{$id}/editar", $request->body());
        }
    }

    public function destroy(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->userService->setActive($id, false, $this->actorId(), $request);
            $this->session->flash('success', 'El usuario fue desactivado.');
        } catch (ConflictException $exception) {
            $this->session->flash('error', $exception->getMessage());
        }

        return $this->redirect('/admin/usuarios');
    }

    public function activate(Request $request): Response
    {
        $id = $this->routeId($request);
        $this->userService->setActive($id, true, $this->actorId(), $request);
        $this->session->flash('success', 'El usuario fue activado.');

        return $this->redirect('/admin/usuarios');
    }

    private function routeId(Request $request): int
    {
        $id = Validator::positiveId($request->route('id'));

        if ($id === null) {
            throw new \App\Exceptions\NotFoundException('El identificador de usuario no es válido.');
        }

        return $id;
    }
}
