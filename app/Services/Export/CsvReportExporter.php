<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Core\Config;
use App\DTO\ReportExport;
use App\Helpers\SpreadsheetSanitizer;
use RuntimeException;

final class CsvReportExporter implements ReportExporterInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly ReportValueFormatter $formatter
    ) {
    }

    public function export(array $dataset): ReportExport
    {
        $stream = fopen('php://temp/maxmemory:5242880', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('No fue posible crear el archivo CSV temporal.');
        }

        $delimiter = (string) $this->config->get('reports.csv_delimiter', ',');
        $delimiter = in_array($delimiter, [',', ';', "\t", '|'], true) ? $delimiter : ',';
        fwrite($stream, "\xEF\xBB\xBF");
        $this->row($stream, ['SIGIMO', SpreadsheetSanitizer::text($dataset['title'] ?? 'Informe')], $delimiter);
        $this->row($stream, ['Generado', SpreadsheetSanitizer::text($dataset['generated_at'] ?? '')], $delimiter);
        $this->row($stream, ['Registros', (string) ($dataset['total'] ?? 0)], $delimiter);

        foreach (($dataset['filters_applied'] ?? []) as $filter) {
            $this->row($stream, ['Filtro', SpreadsheetSanitizer::text($filter)], $delimiter);
        }

        $this->row($stream, [], $delimiter);
        $columns = is_array($dataset['columns'] ?? null) ? $dataset['columns'] : [];
        $this->row($stream, array_map(
            static fn (array $column): string => SpreadsheetSanitizer::text($column['label'] ?? ''),
            $columns
        ), $delimiter);

        foreach (($dataset['rows'] ?? []) as $item) {
            $row = [];

            foreach ($columns as $column) {
                $key = (string) ($column['key'] ?? '');
                $type = (string) ($column['type'] ?? 'text');
                $value = is_array($item) ? ($item[$key] ?? null) : null;
                $row[] = $this->formatter->isNumeric($type) && is_numeric($value)
                    ? (string) $value
                    : SpreadsheetSanitizer::text($this->formatter->display($value, $type));
            }

            $this->row($stream, $row, $delimiter);
        }

        $this->row($stream, [], $delimiter);
        $this->row($stream, ['RESUMEN'], $delimiter);

        foreach (($dataset['summary_definitions'] ?? []) as $definition) {
            $key = (string) ($definition['key'] ?? '');
            $type = (string) ($definition['type'] ?? 'text');
            $value = is_array($dataset['summary'] ?? null) ? ($dataset['summary'][$key] ?? null) : null;
            $this->row($stream, [
                SpreadsheetSanitizer::text($definition['label'] ?? $key),
                $this->formatter->isNumeric($type) && is_numeric($value)
                    ? (string) $value
                    : SpreadsheetSanitizer::text($this->formatter->display($value, $type)),
            ], $delimiter);
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        if ($content === false) {
            throw new RuntimeException('No fue posible finalizar el archivo CSV.');
        }

        $filename = SpreadsheetSanitizer::filename((string) ($dataset['id'] ?? 'informe'))
            . '-' . date('Ymd-His') . '.csv';

        return new ReportExport($content, $filename, 'text/csv; charset=UTF-8');
    }

    /** @param resource $stream @param list<string> $values */
    private function row($stream, array $values, string $delimiter): void
    {
        if (fputcsv($stream, $values, $delimiter, '"', '') === false) {
            throw new RuntimeException('No fue posible escribir una fila del archivo CSV.');
        }
    }
}
