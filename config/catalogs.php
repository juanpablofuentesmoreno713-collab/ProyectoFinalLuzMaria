<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'default_per_page' => Env::int('CATALOG_DEFAULT_PER_PAGE', 10),
    'max_per_page' => Env::int('CATALOG_MAX_PER_PAGE', 100),
    'units' => [
        'pieza' => 'Pieza',
        'caja' => 'Caja',
        'paquete' => 'Paquete',
        'juego' => 'Juego',
        'kilogramo' => 'Kilogramo',
        'gramo' => 'Gramo',
        'litro' => 'Litro',
        'mililitro' => 'Mililitro',
        'metro' => 'Metro',
        'centimetro' => 'Centímetro',
        'unidad' => 'Unidad',
    ],
];
