<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Mail\MailMessage;

interface MailerInterface
{
    public function send(MailMessage $message): void;
}
