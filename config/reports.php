<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'default_per_page' => Env::int('REPORT_DEFAULT_PER_PAGE', 25),
    'max_per_page' => Env::int('REPORT_MAX_PER_PAGE', 100),
    'max_export_rows' => Env::int('REPORT_MAX_EXPORT_ROWS', 50000),
    'max_date_range_days' => Env::int('REPORT_MAX_DATE_RANGE_DAYS', 366),
    'dashboard_days' => Env::int('DASHBOARD_DEFAULT_DAYS', 30),
    'dashboard_max_days' => Env::int('DASHBOARD_MAX_DAYS', 366),
    'latest_movements' => Env::int('DASHBOARD_LATEST_MOVEMENTS', 10),
    'warehouse_chart_limit' => Env::int('DASHBOARD_WAREHOUSE_LIMIT', 12),
    'low_stock_limit' => Env::int('DASHBOARD_LOW_STOCK_LIMIT', 8),
    'export_directory' => (string) Env::get('REPORT_EXPORT_PATH', 'storage/exports'),
    'csv_delimiter' => (string) Env::get('REPORT_CSV_DELIMITER', ','),
    'chart_js_url' => (string) Env::get(
        'CHART_JS_URL',
        'https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js'
    ),
];
