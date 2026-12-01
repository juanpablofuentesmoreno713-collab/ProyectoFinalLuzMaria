<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\ForbiddenException;
use App\Services\ReportExportService;
use App\Services\ReportService;
use App\Validation\Validator;

final class ReportController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly ReportService $reportService,
        private readonly ReportExportService $exportService
    ) {
        parent::__construct($session, $config);
    }

    public function options(Request $request): Response
    {
        $data = $this->reportService->options();

        if (!$this->hasPermission('bitacora.ver')) {
            $data['reports'] = array_values(array_filter(
                $data['reports'] ?? [],
                static fn (array $report): bool => ($report['id'] ?? null) !== 'bitacora'
            ));
            $data['modules'] = [];
            $data['actions'] = [];
        }

        return $this->success('Opciones de informes obtenidas correctamente.', $data);
    }

    public function show(Request $request): Response
    {
        [$page, $perPage] = $this->reportPagination($request);
        $report = $this->reportId($request);
        $this->guardReport($report);

        return $this->success(
            'Informe generado correctamente.',
            $this->reportService->paginate($report, $this->filters($request), $page, $perPage)
        );
    }

    public function export(Request $request): Response
    {
        $report = $this->reportId($request);
        $this->guardReport($report);
        $export = $this->exportService->export(
            $report,
            (string) $request->input('format', ''),
            $this->filters($request),
            $this->actorId(),
            $request
        );

        return Response::binary(
            $export->content,
            $export->contentType,
            200,
            [
                'Content-Disposition' => $this->contentDisposition($export->filename),
                'Cache-Control' => 'no-store, private',
                'Pragma' => 'no-cache',
            ]
        );
    }

    /** @return array{0:int,1:int} */
    private function reportPagination(Request $request): array
    {
        $default = max(1, (int) $this->config->get('reports.default_per_page', 25));
        $maximum = max($default, (int) $this->config->get('reports.max_per_page', 100));

        return [
            Validator::page($request->input('page', 1)),
            Validator::perPage($request->input('per_page', $default), $default, $maximum),
        ];
    }

    /** @return array<string,mixed> */
    private function filters(Request $request): array
    {
        return [
            'q' => $request->input('q'),
            'product_id' => $request->input('product_id'),
            'category_id' => $request->input('category_id'),
            'warehouse_id' => $request->input('warehouse_id'),
            'user_id' => $request->input('user_id'),
            'status' => $request->input('status', 'all'),
            'movement_type' => $request->input('movement_type', 'all'),
            'movement_status' => $request->input('movement_status', 'all'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'module' => $request->input('module'),
            'action' => $request->input('action'),
        ];
    }

    private function reportId(Request $request): string
    {
        $report = strtolower(trim((string) $request->route('report', '')));

        return preg_match('/^[a-z0-9-]{3,80}$/', $report) === 1 ? $report : 'invalid';
    }


    private function guardReport(string $report): void
    {
        if ($report === 'bitacora' && !$this->hasPermission('bitacora.ver')) {
            throw new ForbiddenException('No tienes permiso para consultar la bitácora de operaciones.');
        }
    }

    private function hasPermission(string $permission): bool
    {
        $user = $this->session->user();
        $permissions = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];

        return in_array($permission, $permissions, true);
    }

    private function contentDisposition(string $filename): string
    {
        $filename = str_replace(["\r", "\n", '"'], ['', '', "'"], $filename);
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: 'informe';

        return sprintf(
            "attachment; filename=\"%s\"; filename*=UTF-8''%s",
            substr($ascii, 0, 180),
            rawurlencode($filename)
        );
    }
}
