<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\ValidationException;
use App\Services\EvidenceService;
use App\Validation\Validator;

final class EvidenceController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly EvidenceService $evidenceService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->evidencePagination($request);
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => strtoupper(trim((string) $request->input('status', 'ACTIVA'))),
            'movement_id' => $request->input('movement_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];
        $result = $this->evidenceService->paginate($filters, $page, $perPage);

        return $this->success('Evidencias obtenidas correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    public function options(Request $request): Response
    {
        return $this->success('Movimientos disponibles obtenidos correctamente.', [
            'movements' => $this->evidenceService->movementOptions((string) $request->input('q', '')),
            'max_bytes' => (int) $this->config->get('storage.evidence.max_bytes', 10485760),
            'allowed_extensions' => $this->config->get('storage.evidence.allowed_extensions', []),
        ]);
    }

    public function storageStatus(Request $request): Response
    {
        $health = $this->evidenceService->storageHealth();
        $available = ($health['status'] ?? '') === 'available';

        return $this->success(
            $available ? 'El almacenamiento está disponible.' : 'El almacenamiento no está disponible.',
            ['storage' => $health],
            $available ? 200 : 503
        );
    }

    public function show(Request $request): Response
    {
        return $this->success('Evidencia obtenida correctamente.', [
            'item' => $this->evidenceService->find($this->routeId($request, 'evidencia')),
        ]);
    }

    public function store(Request $request): Response
    {
        $file = $request->file('archivo');

        if ($file === null) {
            throw new ValidationException(['archivo' => ['Selecciona una evidencia para cargar.']]);
        }

        $item = $this->evidenceService->upload(
            $this->routeId($request, 'movimiento'),
            $file,
            $request->input('descripcion'),
            $this->actorId(),
            $request
        );

        return $this->success('La evidencia se cargó correctamente.', ['item' => $item], 201);
    }

    public function download(Request $request): Response
    {
        $download = $this->evidenceService->download(
            $this->routeId($request, 'evidencia'),
            $this->actorId(),
            $request
        );
        $item = $download['evidence'];

        return Response::binary(
            $download['content'],
            (string) $item['mime_type'],
            200,
            [
                'Content-Disposition' => $this->contentDisposition((string) $item['nombre_original']),
                'Cache-Control' => 'no-store, private',
                'Pragma' => 'no-cache',
            ]
        );
    }

    public function destroy(Request $request): Response
    {
        $item = $this->evidenceService->delete(
            $this->routeId($request, 'evidencia'),
            $this->actorId(),
            $request
        );

        return $this->success(
            'La evidencia se eliminó del almacenamiento y se conservó su historial.',
            ['item' => $item]
        );
    }

    /** @return array{0:int,1:int} */
    private function evidencePagination(Request $request): array
    {
        $default = max(1, (int) $this->config->get('storage.evidence.default_per_page', 15));
        $maximum = max($default, (int) $this->config->get('storage.evidence.max_per_page', 100));

        return [
            Validator::page($request->input('page', 1)),
            Validator::perPage($request->input('per_page', $default), $default, $maximum),
        ];
    }

    private function contentDisposition(string $filename): string
    {
        $filename = str_replace(["\r", "\n", '"'], ['', '', "'"], $filename);
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: 'evidencia';

        return sprintf(
            "attachment; filename=\"%s\"; filename*=UTF-8''%s",
            substr($ascii, 0, 180),
            rawurlencode($filename)
        );
    }
}
