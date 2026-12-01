<?php

declare(strict_types=1);

namespace App\Controllers\Web\Reports;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;

final class ReportController extends AbstractWebController
{
    public function index(Request $request): Response
    {
        return $this->render('reports/index', [
            'pageTitle' => 'Informes dinámicos',
            'pageScripts' => ['js/inventory-common.js', 'js/reports.js'],
        ]);
    }
}
