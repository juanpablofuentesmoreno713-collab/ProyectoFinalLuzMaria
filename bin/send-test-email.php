<?php

declare(strict_types=1);

use App\Core\Application;
use App\Mail\MailMessage;
use App\Services\Mail\MailerInterface;

$basePath = dirname(__DIR__);
if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

$recipient = null;
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--to=')) {
        $recipient = substr($argument, 5);
    }
}
if (!is_string($recipient) || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Uso: php bin/send-test-email.php --to=persona@example.com\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
/** @var MailerInterface $mailer */
$mailer = $application->container()->get(MailerInterface::class);
$timestamp = date(DATE_ATOM);
$mailer->send(new MailMessage(
    $recipient,
    'Destinatario de prueba',
    'Prueba de correo SIGIMO',
    '<h1>Correo de prueba</h1><p>La configuración de correo de SIGIMO respondió correctamente.</p><p>' . htmlspecialchars($timestamp, ENT_QUOTES, 'UTF-8') . '</p>',
    "Correo de prueba SIGIMO. Fecha: {$timestamp}",
    ['X-SIGIMO-Notification' => 'configuration-test']
));
fwrite(STDOUT, "Mensaje entregado al transporte configurado para {$recipient}.\n");
