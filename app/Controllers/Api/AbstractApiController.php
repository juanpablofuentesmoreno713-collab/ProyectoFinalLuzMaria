<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Validation\Validator;

abstract class AbstractApiController
{
    public function __construct(
        protected readonly SessionManager $session,
        protected readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function success(string $message, array $data = [], int $status = 200, array $headers = []): Response
    {
        return Response::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => [],
        ], $status, $headers);
    }

    protected function routeId(Request $request, string $entityLabel): int
    {
        $id = Validator::positiveId($request->route('id'));

        if ($id === null) {
            throw new NotFoundException("El identificador de {$entityLabel} no es válido.");
        }

        return $id;
    }

    protected function actorId(): int
    {
        $userId = $this->session->userId();

        if ($userId === null) {
            throw new UnauthorizedException();
        }

        return $userId;
    }

    /** @return array{0: int, 1: int} */
    protected function pagination(Request $request): array
    {
        $default = max(1, (int) $this->config->get('catalogs.default_per_page', 10));
        $maximum = max($default, (int) $this->config->get('catalogs.max_per_page', 100));

        return [
            Validator::page($request->input('page', 1)),
            Validator::perPage($request->input('per_page', $default), $default, $maximum),
        ];
    }

    protected function statusFilter(Request $request): string
    {
        $status = (string) $request->input('status', 'all');

        return in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
    }
}
