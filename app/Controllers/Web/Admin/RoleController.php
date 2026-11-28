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
use App\Services\RoleService;
use App\Validation\Validator;

final class RoleController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly RoleService $roleService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => (string) $request->input('status', 'all'),
        ];
        $page = Validator::page($request->input('page', 1));
        $perPage = Validator::perPage($request->input('per_page', 15));

        return $this->render('admin/roles/index', [
            'pageTitle' => 'Roles',
            'result' => $this->roleService->paginate($filters, $page, $perPage),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->render('admin/roles/form', [
            'pageTitle' => 'Registrar rol',
            'role' => null,
            'permissions' => $this->roleService->activePermissions(),
        ]);
    }

    public function store(Request $request): Response
    {
        try {
            $id = $this->roleService->create($request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El rol se registró correctamente.');

            return $this->redirect("/admin/roles/{$id}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, '/admin/roles/crear', $request->body());
        }
    }

    public function edit(Request $request): Response
    {
        $id = $this->routeId($request);

        return $this->render('admin/roles/form', [
            'pageTitle' => 'Editar rol',
            'role' => $this->roleService->find($id),
            'permissions' => $this->roleService->activePermissions(),
        ]);
    }

    public function update(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->roleService->update($id, $request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El rol se actualizó correctamente.');

            return $this->redirect("/admin/roles/{$id}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, "/admin/roles/{$id}/editar", $request->body());
        }
    }

    public function destroy(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->roleService->setActive($id, false, $this->actorId(), $request);
            $this->session->flash('success', 'El rol fue desactivado.');
        } catch (ConflictException $exception) {
            $this->session->flash('error', $exception->getMessage());
        }

        return $this->redirect('/admin/roles');
    }

    public function activate(Request $request): Response
    {
        $id = $this->routeId($request);
        $this->roleService->setActive($id, true, $this->actorId(), $request);
        $this->session->flash('success', 'El rol fue activado.');

        return $this->redirect('/admin/roles');
    }

    private function routeId(Request $request): int
    {
        $id = Validator::positiveId($request->route('id'));

        if ($id === null) {
            throw new \App\Exceptions\NotFoundException('El identificador de rol no es válido.');
        }

        return $id;
    }
}
