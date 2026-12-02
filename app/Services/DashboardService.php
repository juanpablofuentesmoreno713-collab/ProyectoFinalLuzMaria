<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\DAO\DashboardDAO;
use App\Exceptions\ValidationException;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

final class DashboardService
{
    public function __construct(
        private readonly DashboardDAO $dashboardDAO,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function data(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $fromSql = $from->format('Y-m-d 00:00:00');
        $toSql = $to->format('Y-m-d 23:59:59');
        $rawSeries = $this->dashboardDAO->movementSeries($fromSql, $toSql);
        $seriesByDate = [];

        foreach ($rawSeries as $row) {
            $seriesByDate[$row['fecha']] = $row;
        }

        $series = [];
        $period = new DatePeriod($from, new DateInterval('P1D'), $to->modify('+1 day'));

        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $row = $seriesByDate[$key] ?? null;
            $series[] = [
                'fecha' => $key,
                'etiqueta' => $date->format('d/m'),
                'entradas' => (float) ($row['entradas'] ?? 0),
                'salidas' => (float) ($row['salidas'] ?? 0),
                'transferencias' => (float) ($row['transferencias'] ?? 0),
            ];
        }

        return [
            'filters' => [
                'date_from' => $from->format('Y-m-d'),
                'date_to' => $to->format('Y-m-d'),
            ],
            'metrics' => $this->dashboardDAO->metrics($fromSql, $toSql),
            'movement_series' => $series,
            'warehouse_distribution' => $this->dashboardDAO->warehouseDistribution(
                max(1, (int) $this->config->get('reports.warehouse_chart_limit', 12))
            ),
            'latest_movements' => $this->dashboardDAO->latestMovements(
                max(1, (int) $this->config->get('reports.latest_movements', 10))
            ),
            'low_stock_products' => $this->dashboardDAO->lowStockProducts(
                max(1, (int) $this->config->get('reports.low_stock_limit', 8))
            ),
            'generated_at' => (new DateTimeImmutable())->format(DATE_ATOM),
        ];
    }

    /** @param array<string, mixed> $filters @return array{0:DateTimeImmutable,1:DateTimeImmutable} */
    private function range(array $filters): array
    {
        $defaultDays = max(1, (int) $this->config->get('reports.dashboard_days', 30));
        $maximumDays = max($defaultDays, (int) $this->config->get('reports.dashboard_max_days', 366));
        $today = new DateTimeImmutable('today');
        $fromText = trim((string) ($filters['date_from'] ?? ''));
        $toText = trim((string) ($filters['date_to'] ?? ''));
        $from = $fromText !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $fromText) : $today->modify('-' . ($defaultDays - 1) . ' days');
        $to = $toText !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $toText) : $today;
        $errors = [];

        if (!$from instanceof DateTimeImmutable || ($fromText !== '' && $from->format('Y-m-d') !== $fromText)) {
            $errors['date_from'][] = 'La fecha inicial no es válida.';
        }

        if (!$to instanceof DateTimeImmutable || ($toText !== '' && $to->format('Y-m-d') !== $toText)) {
            $errors['date_to'][] = 'La fecha final no es válida.';
        }

        if ($errors === [] && $from > $to) {
            $errors['date_to'][] = 'La fecha final debe ser igual o posterior a la fecha inicial.';
        }

        if ($errors === [] && (int) $from->diff($to)->format('%a') > $maximumDays) {
            $errors['date_to'][] = "El Dashboard admite como máximo {$maximumDays} días.";
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [$from, $to];
    }
}
