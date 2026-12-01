<?php

declare(strict_types=1);

namespace App\Controllers\Web\Files;

use App\Controllers\Web\AbstractWebController;
use App\Core\Request;
use App\Core\Response;

final class FileController extends AbstractWebController
{
    public function evidences(Request $request): Response
    {
        return $this->render('evidence/index', [
            'pageTitle' => 'Evidencias digitales',
            'pageScripts' => ['js/inventory-common.js', 'js/evidences.js'],
        ]);
    }

    public function remoteFiles(Request $request): Response
    {
        return $this->render('files/index', [
            'pageTitle' => 'Administrador de archivos remotos',
            'pageScripts' => ['js/inventory-common.js', 'js/remote-files.js'],
        ]);
    }
}
