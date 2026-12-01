<?php

declare(strict_types=1);

namespace App\DTO;

final class ReportExport
{
    public function __construct(
        public readonly string $content,
        public readonly string $filename,
        public readonly string $contentType
    ) {
    }
}
