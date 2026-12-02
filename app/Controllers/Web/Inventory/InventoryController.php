<?php

declare(strict_types=1);

namespace App\Controllers\Web\Inventory;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;

final class InventoryController extends AbstractWebController
{
    public function inventory(Request $request): Response
    {
        return $this->render('inventory/index', [
            'pageTitle' => 'Existencias',
            'pageScripts' => ['js/inventory-common.js', 'js/inventory.js'],
        ]);
    }

    public function movements(Request $request): Response
    {
        return $this->render('movements/index', [
            'pageTitle' => 'Movimientos de inventario',
            'pageScripts' => ['js/inventory-common.js', 'js/movements.js'],
        ]);
    }

    public function createMovement(Request $request): Response
    {
        $type = strtoupper(trim((string) $request->input('tipo', 'ENTRADA')));

        if (!in_array($type, ['ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $type = 'ENTRADA';
        }

        return $this->render('movements/form', [
            'pageTitle' => match ($type) {
                'SALIDA' => 'Registrar salida',
                'TRANSFERENCIA' => 'Registrar transferencia',
                default => 'Registrar entrada',
            },
            'movementType' => $type,
            'pageScripts' => ['js/inventory-common.js', 'js/movement-form.js'],
        ]);
    }

    public function kardex(Request $request): Response
    {
        return $this->render('inventory/kardex', [
            'pageTitle' => 'Kardex',
            'pageScripts' => ['js/inventory-common.js', 'js/kardex.js'],
        ]);
    }
}
