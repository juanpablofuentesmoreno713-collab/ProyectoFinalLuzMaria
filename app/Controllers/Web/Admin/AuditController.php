<?php

declare(strict_types=1);

namespace App\Controllers\Web\Admin;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\Url;
use App\Services\AuditService;
use App\Services\UserService;
use App\Validation\Validator;

final class AuditController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly AuditService $auditService,
        private readonly UserService $userService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'module' => trim((string) $request->input('module', '')),
            'action' => trim((string) $request->input('action', '')),
            'user_id' => Validator::positiveId($request->input('user_id')),
            'date_from' => trim((string) $request->input('date_from', '')),
            'date_to' => trim((string) $request->input('date_to', '')),
        ];
        $page = Validator::page($request->input('page', 1));
        $perPage = Validator::perPage($request->input('per_page', 20));

        return $this->render('admin/audit/index', [
            'pageTitle' => 'Bitácora de seguridad',
            'result' => $this->auditService->paginate($filters, $page, $perPage),
            'modules' => $this->auditService->modules(),
            'actions' => $this->auditService->actions(),
            'users' => $this->userService->usersForFilters(),
            'filters' => $filters,
        ]);
    }
}
