<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Helpers\Url;
use App\Exceptions\UnauthorizedException;

abstract class AbstractWebController
{
    public function __construct(
        protected readonly View $view,
        protected readonly SessionManager $session,
        protected readonly Url $url
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main'): Response
    {
        return Response::html($this->view->render($view, $data, $layout));
    }

    protected function redirect(string $path, int $status = 302): Response
    {
        return Response::redirect($this->url->to($path), $status);
    }

    /** @param array<string, mixed> $input */
    protected function formFailure(
        ValidationException|ConflictException $exception,
        string $path,
        array $input
    ): Response {
        if ($exception instanceof ValidationException) {
            $this->session->flashErrors($exception->errors());
        }

        $this->session->flashInput($input);
        $this->session->flash('error', $exception->getMessage());

        return $this->redirect($path);
    }

    protected function actorId(): int
    {
        $userId = $this->session->userId();

        if ($userId === null) {
            throw new UnauthorizedException();
        }

        return $userId;
    }
}
