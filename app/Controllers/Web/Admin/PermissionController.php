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
use App\Services\PermissionService;
use App\Validation\Validator;

final class PermissionController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly PermissionService $permissionService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => (string) $request->input('status', 'all'),
            'module' => trim((string) $request->input('module', '')),
        ];
        $page = Validator::page($request->input('page', 1));
        $perPage = Validator::perPage($request->input('per_page', 15));

        return $this->render('admin/permissions/index', [
            'pageTitle' => 'Permisos',
            'result' => $this->permissionService->paginate($filters, $page, $perPage),
            'modules' => $this->permissionService->modules(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->render('admin/permissions/form', [
            'pageTitle' => 'Registrar permiso',
            'permission' => null,
        ]);
    }

    public function store(Request $request): Response
    {
        try {
            $id = $this->permissionService->create($request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El permiso se registró correctamente.');

            return $this->redirect("/admin/permisos/{$id}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, '/admin/permisos/crear', $request->body());
        }
    }

    public function edit(Request $request): Response
    {
        $id = $this->routeId($request);

        return $this->render('admin/permissions/form', [
            'pageTitle' => 'Editar permiso',
            'permission' => $this->permissionService->find($id),
        ]);
    }

    public function update(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->permissionService->update($id, $request->body(), $this->actorId(), $request);
            $this->session->flash('success', 'El permiso se actualizó correctamente.');

            return $this->redirect("/admin/permisos/{$id}/editar");
        } catch (ValidationException|ConflictException $exception) {
            return $this->formFailure($exception, "/admin/permisos/{$id}/editar", $request->body());
        }
    }

    public function destroy(Request $request): Response
    {
        $id = $this->routeId($request);

        try {
            $this->permissionService->setActive($id, false, $this->actorId(), $request);
            $this->session->flash('success', 'El permiso fue desactivado.');
        } catch (ConflictException $exception) {
            $this->session->flash('error', $exception->getMessage());
        }

        return $this->redirect('/admin/permisos');
    }

    public function activate(Request $request): Response
    {
        $id = $this->routeId($request);
        $this->permissionService->setActive($id, true, $this->actorId(), $request);
        $this->session->flash('success', 'El permiso fue activado.');

        return $this->redirect('/admin/permisos');
    }

    private function routeId(Request $request): int
    {
        $id = Validator::positiveId($request->route('id'));

        if ($id === null) {
            throw new \App\Exceptions\NotFoundException('El identificador de permiso no es válido.');
        }

        return $id;
    }
}
