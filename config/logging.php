<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'level' => (string) Env::get('LOG_LEVEL', 'debug'),
    'file' => (string) Env::get('LOG_FILE', 'storage/logs/app.log'),
];
