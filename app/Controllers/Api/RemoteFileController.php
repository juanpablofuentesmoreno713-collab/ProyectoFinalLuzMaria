<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\RemoteFileService;

final class RemoteFileController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly RemoteFileService $remoteFileService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        return $this->success(
            'Directorio remoto obtenido correctamente.',
            $this->remoteFileService->list((string) $request->input('path', ''))
        );
    }

    public function status(Request $request): Response
    {
        $health = $this->remoteFileService->health();
        $available = ($health['status'] ?? '') === 'available';

        return $this->success(
            $available ? 'El almacenamiento remoto está disponible.' : 'El almacenamiento remoto no está disponible.',
            ['storage' => $health],
            $available ? 200 : 503
        );
    }

    public function createDirectory(Request $request): Response
    {
        $directory = $this->remoteFileService->createDirectory(
            (string) $request->input('parent', ''),
            (string) $request->input('nombre', ''),
            $this->actorId(),
            $request
        );

        return $this->success('El directorio remoto se creó correctamente.', ['item' => $directory], 201);
    }

    public function deleteDirectory(Request $request): Response
    {
        $this->remoteFileService->deleteDirectory(
            (string) $request->input('path', ''),
            $this->actorId(),
            $request
        );

        return $this->success('El directorio remoto vacío se eliminó correctamente.');
    }

    public function deleteFile(Request $request): Response
    {
        $this->remoteFileService->deleteFile(
            (string) $request->input('path', ''),
            $this->actorId(),
            $request
        );

        return $this->success('El archivo remoto huérfano se eliminó correctamente.');
    }

    public function download(Request $request): Response
    {
        $download = $this->remoteFileService->download(
            (string) $request->input('path', ''),
            $this->actorId(),
            $request
        );
        $filename = str_replace(["\r", "\n", '"'], ['', '', "'"], $download['name']);
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: 'archivo-remoto';

        return Response::binary(
            $download['content'],
            $download['mime_type'],
            200,
            [
                'Content-Disposition' => sprintf(
                    "attachment; filename=\"%s\"; filename*=UTF-8''%s",
                    substr($ascii, 0, 180),
                    rawurlencode($filename)
                ),
                'Cache-Control' => 'no-store, private',
                'Pragma' => 'no-cache',
            ]
        );
    }
}
