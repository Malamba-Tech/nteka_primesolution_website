<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Permission;

/** Consulta das permissões existentes (RF11). A atribuição é feita na edição de cada perfil. */
final class PermissionController extends Controller
{
    /** GET /admin/permissions */
    public function index(): void
    {
        $this->authorize('permissions.consultar');

        $permissions = new Permission();
        $this->view('permissions/index', [
            'title'   => 'Permissões',
            'matrix'  => $permissions->getMatrix(),
            'roleMap' => $permissions->getRolesByPermission(),
        ]);
    }
}
