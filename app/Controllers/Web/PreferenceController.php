<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\Url;
use App\Services\PreferenceService;

final class PreferenceController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly PreferenceService $preferences
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        return $this->render('preferences/index', [
            'pageTitle' => 'Preferencias',
            'preferences' => $this->preferences->current($request),
            'pageScripts' => ['js/inventory-common.js', 'js/preferences.js'],
        ]);
    }
}
