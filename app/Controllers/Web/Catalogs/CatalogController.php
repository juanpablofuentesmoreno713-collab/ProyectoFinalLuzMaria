<?php

declare(strict_types=1);

namespace App\Controllers\Web\Catalogs;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;

final class CatalogController extends AbstractWebController
{
    public function categories(Request $request): Response
    {
        return $this->render('catalogs/categories/index', [
            'pageTitle' => 'Categorías',
        ]);
    }

    public function products(Request $request): Response
    {
        return $this->render('catalogs/products/index', [
            'pageTitle' => 'Productos',
        ]);
    }

    public function warehouses(Request $request): Response
    {
        return $this->render('catalogs/warehouses/index', [
            'pageTitle' => 'Almacenes',
        ]);
    }
}
