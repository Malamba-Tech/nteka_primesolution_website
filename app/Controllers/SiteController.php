<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class SiteController extends Controller
{
    public function home(): void
    {
        $this->view('site/home', [
            'title'     => 'Início',
            'bodyClass' => 'index-page',
        ], 'public');
    }
}