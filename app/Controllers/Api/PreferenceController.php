<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\PreferenceService;

final class PreferenceController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly PreferenceService $preferences
    ) {
        parent::__construct($session, $config);
    }

    public function show(Request $request): Response
    {
        return $this->success('Preferencias disponibles.', [
            'preferences' => $this->preferences->current($request),
        ]);
    }

    public function update(Request $request): Response
    {
        $current = $this->preferences->current($request);
        $updated = $this->preferences->validate($request->body(), $current);
        $response = $this->success('Las preferencias se actualizaron.', [
            'preferences' => $updated,
        ]);

        return $this->preferences->attach($response, $updated);
    }

    public function destroy(Request $request): Response
    {
        $response = $this->success('Las preferencias se restablecieron.', [
            'preferences' => $this->preferences->defaults(),
        ]);

        return $this->preferences->clear($response);
    }
}
