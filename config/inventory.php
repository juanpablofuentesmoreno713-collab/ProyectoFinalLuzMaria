<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'default_per_page' => max(1, (int) Env::get('INVENTORY_DEFAULT_PER_PAGE', 15)),
    'max_per_page' => max(1, (int) Env::get('INVENTORY_MAX_PER_PAGE', 100)),
    'max_movement_items' => max(1, (int) Env::get('MOVEMENT_MAX_ITEMS', 100)),
    'deadlock_retries' => max(1, (int) Env::get('MOVEMENT_DEADLOCK_RETRIES', 3)),
    'folio_prefixes' => [
        'ENTRADA' => 'ENT',
        'SALIDA' => 'SAL',
        'TRANSFERENCIA' => 'TRA',
        'ANULACION' => 'ANU',
    ],
];
