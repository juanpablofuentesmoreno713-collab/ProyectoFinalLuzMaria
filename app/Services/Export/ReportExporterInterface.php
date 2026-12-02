<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\DTO\ReportExport;

interface ReportExporterInterface
{
    /** @param array<string, mixed> $dataset */
    public function export(array $dataset): ReportExport;
}
