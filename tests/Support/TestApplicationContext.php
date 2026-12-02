<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Config;
use App\Core\Container;
use App\Core\SessionManager;
use App\Security\CsrfTokenManager;

final readonly class TestApplicationContext
{
    public function __construct(
        public Application $application,
        public Container $container,
        public Config $config,
        public SessionManager $session,
        public CsrfTokenManager $csrf
    ) {
    }
}
