<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;

final class DashboardController extends Controller
{
    /** Raiz do site: por agora encaminha para o painel (o website institucional vem noutro módulo). */
    public function home(): void
    {
        $this->redirect(Auth::check() ? '/admin' : '/login');
    }

   public function index(): void
{
    $this->view('dashboard/index', [
        'title'       => 'Painel',
        'breadcrumbs' => ['Dashboard' => null],
        'roles'       => Auth::roles(),
        'stats'       => [
            'users_total'    => 0,
            'users_active'   => 0,
            'users_inactive' => 0,
            'roles_total'    => 0,
        ],
    ]);
}
}
