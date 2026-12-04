<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/**
 * Hien thi trang thong bao cac module thuoc cac giai doan tiep theo (Giai doan 3-7)
 */
class ModulePlaceholderController extends Controller
{
    public function show(string $moduleTitle, string $phaseLabel, string $description): void
    {
        $this->view('errors/coming_soon', [
            'pageTitle' => $moduleTitle,
            'moduleTitle' => $moduleTitle,
            'phaseLabel' => $phaseLabel,
            'description' => $description,
        ]);
    }
}
