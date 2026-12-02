<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\DAO\ReportDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Validation\ReportValidator;
use DateTimeImmutable;

final class ReportService
{
    /** @var array<string, array<string, mixed>> */
    private const DEFINITIONS = [
        'catalogo-productos' => [
            'title' => 'Catálogo de productos',
            'description' => 'Productos, categoría, precios, mínimos y existencia acumulada.',
            'filters' => ['q', 'category_id', 'product_id', 'status'],
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nombre', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'unidad_medida', 'label' => 'Unidad', 'type' => 'text'],
                ['key' => 'precio_unitario', 'label' => 'Precio unitario', 'type' => 'currency'],
                ['key' => 'stock_minimo', 'label' => 'Stock mínimo', 'type' => 'decimal'],
                ['key' => 'existencia_total', 'label' => 'Existencia total', 'type' => 'decimal'],
                ['key' => 'valor_referencial', 'label' => 'Valor referencial', 'type' => 'currency'],
                ['key' => 'activo', 'label' => 'Estado', 'type' => 'active'],
                ['key' => 'updated_at', 'label' => 'Actualizado', 'type' => 'datetime'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Productos', 'type' => 'integer'],
                ['key' => 'activos', 'label' => 'Activos', 'type' => 'integer'],
                ['key' => 'inactivos', 'label' => 'Inactivos', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
            ],
        ],
        'inventario-general' => [
            'title' => 'Inventario general',
            'description' => 'Existencia consolidada por producto en todos los almacenes activos.',
            'filters' => ['q', 'category_id', 'product_id'],
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nombre', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'unidad_medida', 'label' => 'Unidad', 'type' => 'text'],
                ['key' => 'cantidad_total', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'stock_minimo', 'label' => 'Mínimo', 'type' => 'decimal'],
                ['key' => 'almacenes_con_stock', 'label' => 'Almacenes con stock', 'type' => 'integer'],
                ['key' => 'estado_stock', 'label' => 'Estado', 'type' => 'stock_status'],
                ['key' => 'valor_referencial', 'label' => 'Valor referencial', 'type' => 'currency'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Productos', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
                ['key' => 'stock_bajo', 'label' => 'Stock bajo', 'type' => 'integer'],
                ['key' => 'agotados', 'label' => 'Agotados', 'type' => 'integer'],
            ],
        ],
        'inventario-almacen' => [
            'title' => 'Inventario por almacén',
            'description' => 'Existencias por combinación de producto y almacén activo.',
            'filters' => ['q', 'category_id', 'product_id', 'warehouse_id'],
            'columns' => [
                ['key' => 'almacen_codigo', 'label' => 'Código almacén', 'type' => 'text'],
                ['key' => 'almacen', 'label' => 'Almacén', 'type' => 'text'],
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'stock_minimo', 'label' => 'Mínimo', 'type' => 'decimal'],
                ['key' => 'estado_stock', 'label' => 'Estado', 'type' => 'stock_status'],
                ['key' => 'valor_referencial', 'label' => 'Valor', 'type' => 'currency'],
                ['key' => 'updated_at', 'label' => 'Actualizado', 'type' => 'datetime'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Combinaciones', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
                ['key' => 'stock_bajo', 'label' => 'Stock bajo', 'type' => 'integer'],
                ['key' => 'agotados', 'label' => 'Agotados', 'type' => 'integer'],
            ],
        ],
        'existencias-categoria' => [
            'title' => 'Existencias por categoría',
            'description' => 'Cantidad y valor referencial agrupados por categoría.',
            'filters' => ['q', 'category_id', 'product_id', 'warehouse_id'],
            'columns' => [
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'productos', 'label' => 'Productos', 'type' => 'integer'],
                ['key' => 'almacenes_con_stock', 'label' => 'Almacenes con stock', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'valor_referencial', 'label' => 'Valor', 'type' => 'currency'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Categorías', 'type' => 'integer'],
                ['key' => 'productos', 'label' => 'Productos', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
            ],
        ],
        'stock-bajo' => [
            'title' => 'Productos con stock bajo',
            'description' => 'Combinaciones con existencia positiva igual o inferior al mínimo.',
            'filters' => ['q', 'category_id', 'product_id', 'warehouse_id'],
            'columns' => [
                ['key' => 'almacen_codigo', 'label' => 'Almacén', 'type' => 'text'],
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'unidad_medida', 'label' => 'Unidad', 'type' => 'text'],
                ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'stock_minimo', 'label' => 'Mínimo', 'type' => 'decimal'],
                ['key' => 'valor_referencial', 'label' => 'Valor', 'type' => 'currency'],
                ['key' => 'updated_at', 'label' => 'Actualizado', 'type' => 'datetime'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Alertas', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
            ],
        ],
        'agotados' => [
            'title' => 'Productos agotados',
            'description' => 'Combinaciones activas de producto y almacén sin existencia.',
            'filters' => ['q', 'category_id', 'product_id', 'warehouse_id'],
            'columns' => [
                ['key' => 'almacen_codigo', 'label' => 'Almacén', 'type' => 'text'],
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'unidad_medida', 'label' => 'Unidad', 'type' => 'text'],
                ['key' => 'stock_minimo', 'label' => 'Mínimo', 'type' => 'decimal'],
                ['key' => 'precio_unitario', 'label' => 'Precio', 'type' => 'currency'],
                ['key' => 'updated_at', 'label' => 'Última existencia', 'type' => 'datetime'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Agotados', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor', 'type' => 'currency'],
            ],
        ],
        'entradas' => [
            'title' => 'Historial de entradas',
            'description' => 'Detalle de productos ingresados al inventario.',
            'filters' => ['q', 'date_from', 'date_to', 'product_id', 'category_id', 'warehouse_id', 'user_id', 'movement_status'],
            'columns' => self::MOVEMENT_COLUMNS,
            'summary' => self::MOVEMENT_SUMMARY,
        ],
        'salidas' => [
            'title' => 'Historial de salidas',
            'description' => 'Detalle de productos retirados del inventario.',
            'filters' => ['q', 'date_from', 'date_to', 'product_id', 'category_id', 'warehouse_id', 'user_id', 'movement_status'],
            'columns' => self::MOVEMENT_COLUMNS,
            'summary' => self::MOVEMENT_SUMMARY,
        ],
        'transferencias' => [
            'title' => 'Historial de transferencias',
            'description' => 'Detalle de traslados entre almacenes.',
            'filters' => ['q', 'date_from', 'date_to', 'product_id', 'category_id', 'warehouse_id', 'user_id', 'movement_status'],
            'columns' => self::MOVEMENT_COLUMNS,
            'summary' => self::MOVEMENT_SUMMARY,
        ],
        'kardex' => [
            'title' => 'Kardex por producto',
            'description' => 'Entradas, salidas y transferencias por producto y almacén.',
            'filters' => ['q', 'date_from', 'date_to', 'product_id', 'warehouse_id', 'user_id', 'movement_type', 'movement_status'],
            'columns' => [
                ['key' => 'fecha_movimiento', 'label' => 'Fecha', 'type' => 'datetime'],
                ['key' => 'folio', 'label' => 'Folio', 'type' => 'text'],
                ['key' => 'tipo', 'label' => 'Tipo', 'type' => 'movement_type'],
                ['key' => 'estado', 'label' => 'Estado', 'type' => 'movement_status'],
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'almacen_codigo', 'label' => 'Almacén', 'type' => 'text'],
                ['key' => 'usuario', 'label' => 'Responsable', 'type' => 'text'],
                ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'delta', 'label' => 'Variación', 'type' => 'signed_decimal'],
                ['key' => 'stock_anterior', 'label' => 'Stock anterior', 'type' => 'decimal'],
                ['key' => 'stock_resultante', 'label' => 'Stock resultante', 'type' => 'decimal'],
                ['key' => 'motivo', 'label' => 'Motivo', 'type' => 'text'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Registros', 'type' => 'integer'],
                ['key' => 'entradas', 'label' => 'Entradas', 'type' => 'decimal'],
                ['key' => 'salidas', 'label' => 'Salidas', 'type' => 'decimal'],
                ['key' => 'saldo_neto', 'label' => 'Saldo neto', 'type' => 'signed_decimal'],
            ],
        ],
        'valor-inventario' => [
            'title' => 'Valor referencial del inventario',
            'description' => 'Valuación por producto y almacén según el precio vigente.',
            'filters' => ['q', 'category_id', 'product_id', 'warehouse_id'],
            'columns' => [
                ['key' => 'almacen_codigo', 'label' => 'Código almacén', 'type' => 'text'],
                ['key' => 'almacen', 'label' => 'Almacén', 'type' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
                ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
                ['key' => 'unidad_medida', 'label' => 'Unidad', 'type' => 'text'],
                ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
                ['key' => 'precio_unitario', 'label' => 'Precio unitario', 'type' => 'currency'],
                ['key' => 'valor_referencial', 'label' => 'Valor', 'type' => 'currency'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Partidas', 'type' => 'integer'],
                ['key' => 'cantidad_total', 'label' => 'Unidades', 'type' => 'decimal'],
                ['key' => 'valor_total', 'label' => 'Valor total', 'type' => 'currency'],
            ],
        ],
        'bitacora' => [
            'title' => 'Bitácora de operaciones',
            'description' => 'Eventos de seguridad, administración y operación registrados por SIGIMO.',
            'filters' => ['q', 'date_from', 'date_to', 'user_id', 'module', 'action'],
            'columns' => [
                ['key' => 'created_at', 'label' => 'Fecha', 'type' => 'datetime'],
                ['key' => 'usuario', 'label' => 'Usuario', 'type' => 'text'],
                ['key' => 'usuario_email', 'label' => 'Correo', 'type' => 'text'],
                ['key' => 'modulo', 'label' => 'Módulo', 'type' => 'text'],
                ['key' => 'accion', 'label' => 'Acción', 'type' => 'text'],
                ['key' => 'entidad', 'label' => 'Entidad', 'type' => 'text'],
                ['key' => 'entidad_id', 'label' => 'ID entidad', 'type' => 'text'],
                ['key' => 'descripcion', 'label' => 'Descripción', 'type' => 'text'],
                ['key' => 'ip', 'label' => 'IP', 'type' => 'text'],
            ],
            'summary' => [
                ['key' => 'filas', 'label' => 'Eventos', 'type' => 'integer'],
            ],
        ],
    ];

    private const MOVEMENT_COLUMNS = [
        ['key' => 'fecha_movimiento', 'label' => 'Fecha', 'type' => 'datetime'],
        ['key' => 'folio', 'label' => 'Folio', 'type' => 'text'],
        ['key' => 'estado', 'label' => 'Estado', 'type' => 'movement_status'],
        ['key' => 'usuario', 'label' => 'Responsable', 'type' => 'text'],
        ['key' => 'origen_codigo', 'label' => 'Origen', 'type' => 'text'],
        ['key' => 'destino_codigo', 'label' => 'Destino', 'type' => 'text'],
        ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
        ['key' => 'producto', 'label' => 'Producto', 'type' => 'text'],
        ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'text'],
        ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
        ['key' => 'precio_unitario_referencia', 'label' => 'Precio ref.', 'type' => 'currency'],
        ['key' => 'valor_referencial', 'label' => 'Valor ref.', 'type' => 'currency'],
        ['key' => 'evidencias', 'label' => 'Evidencias', 'type' => 'integer'],
        ['key' => 'motivo', 'label' => 'Motivo', 'type' => 'text'],
    ];

    private const MOVEMENT_SUMMARY = [
        ['key' => 'filas', 'label' => 'Partidas', 'type' => 'integer'],
        ['key' => 'movimientos', 'label' => 'Movimientos', 'type' => 'integer'],
        ['key' => 'cantidad_total', 'label' => 'Cantidad', 'type' => 'decimal'],
        ['key' => 'valor_total', 'label' => 'Valor referencial', 'type' => 'currency'],
    ];

    public function __construct(
        private readonly ReportDAO $reportDAO,
        private readonly ReportValidator $validator,
        private readonly Config $config
    ) {
    }

    /** @return list<string> */
    public function reportIds(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    /** @return array<string, mixed> */
    public function definition(string $report): array
    {
        if (!isset(self::DEFINITIONS[$report])) {
            throw new NotFoundException('El informe solicitado no existe.');
        }

        return ['id' => $report, ...self::DEFINITIONS[$report]];
    }

    /** @return array<string, mixed> */
    public function options(): array
    {
        $reports = [];

        foreach (self::DEFINITIONS as $id => $definition) {
            $reports[] = [
                'id' => $id,
                'title' => $definition['title'],
                'description' => $definition['description'],
                'filters' => $definition['filters'],
            ];
        }

        return [
            'reports' => $reports,
            ...$this->reportDAO->options(),
            'limits' => [
                'default_per_page' => max(1, (int) $this->config->get('reports.default_per_page', 25)),
                'max_per_page' => max(1, (int) $this->config->get('reports.max_per_page', 100)),
                'max_export_rows' => max(1, (int) $this->config->get('reports.max_export_rows', 50000)),
                'max_date_range_days' => max(1, (int) $this->config->get('reports.max_date_range_days', 366)),
            ],
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function paginate(string $report, array $filters, int $page, int $perPage): array
    {
        $this->definition($report);
        $normalized = $this->validator->normalize($report, $filters, $this->reportIds(), $this->config);
        $result = $this->reportDAO->paginate($report, $normalized, $page, $perPage);
        $pagination = new PaginatedResult($result['items'], $result['total'], $page, $perPage);

        return [
            'report' => $this->definition($report),
            'items' => $result['items'],
            'summary' => $result['summary'],
            'meta' => $pagination->meta(),
            'filters' => $normalized,
            'generated_at' => (new DateTimeImmutable())->format(DATE_ATOM),
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function exportDataset(string $report, array $filters): array
    {
        $this->definition($report);
        $normalized = $this->validator->normalize($report, $filters, $this->reportIds(), $this->config);
        $maximum = max(1, (int) $this->config->get('reports.max_export_rows', 50000));
        $result = $this->reportDAO->export($report, $normalized, $maximum);

        if ($result['truncated']) {
            throw new ConflictException(
                "El informe contiene {$result['total']} filas y el límite de exportación es {$maximum}. Aplica filtros más específicos.",
                ['total' => $result['total'], 'maximum' => $maximum]
            );
        }

        $definition = $this->definition($report);

        return [
            'id' => $report,
            'title' => $definition['title'],
            'description' => $definition['description'],
            'columns' => $definition['columns'],
            'summary_definitions' => $definition['summary'],
            'rows' => $result['items'],
            'summary' => $result['summary'],
            'total' => $result['total'],
            'filters' => $normalized,
            'filters_applied' => $this->describeFilters($normalized),
            'generated_at' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ];
    }

    /** @param array<string,mixed> $filters @return list<string> */
    private function describeFilters(array $filters): array
    {
        $labels = [
            'q' => 'Búsqueda',
            'product_id' => 'Producto ID',
            'category_id' => 'Categoría ID',
            'warehouse_id' => 'Almacén ID',
            'user_id' => 'Usuario ID',
            'status' => 'Estado de producto',
            'movement_type' => 'Tipo de movimiento',
            'movement_status' => 'Estado de movimiento',
            'date_from' => 'Fecha inicial',
            'date_to' => 'Fecha final',
            'module' => 'Módulo',
            'action' => 'Acción',
        ];
        $descriptions = [];

        foreach ($filters as $key => $value) {
            if ($value === null || $value === '' || $value === 'all') {
                continue;
            }
            $descriptions[] = ($labels[$key] ?? $key) . ': ' . (string) $value;
        }

        return $descriptions === [] ? ['Sin filtros adicionales'] : $descriptions;
    }
}
