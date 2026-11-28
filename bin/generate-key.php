<?php

declare(strict_types=1);

$key = 'base64:' . base64_encode(random_bytes(32));

fwrite(STDOUT, "APP_KEY={$key}" . PHP_EOL);
fwrite(STDOUT, "Copia la línea anterior en tu archivo .env. No la publiques en Git." . PHP_EOL);
