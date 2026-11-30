<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'preference_name' => (string) Env::get('COOKIE_PREFERENCES_NAME', 'sigimo_preferences'),
    'preference_days' => Env::int('COOKIE_PREFERENCES_DAYS', 365),
    'same_site' => (string) Env::get('COOKIE_PREFERENCES_SAME_SITE', 'Lax'),
];
