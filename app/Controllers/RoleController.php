<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use DomainException;
use PDOException;

/**
 * Gestão de perfis e das suas permissões (RF09, RF10, RF11).
 * As permissões aplicam-se de imediato: o Auth lê-as da base de dados em cada pedido.
 */
final class RoleController extends Controller
{
    private const LABELS = ['name' => 'nome', 'description' => 'descrição'];

    private Role $roles;
    private Permission $permissions;
    private User $users;
    private ActivityLog $log;
    private ?array $permissionRows = null;

    public function __construct()
    {
        $this->roles       = new Role();
        $this->permissions = new Permission();
        $this->users       = new User();
        $this->log         = new ActivityLog();
    }

    // ------------------------------------------------------------------ Consulta

    /** GET /admin/roles */
    public function index(): void
    {
        $this->authorize('roles.consultar');

        $this->view('roles/index', [
            'title'            => 'Perfis',
            'roles'            => $this->roles->getAllWithStats(),
            'totalPermissions' => count($this->allPermissions()),
        ]);
    }

    // ------------------------------------------------------------------ Criação

    /** GET /admin/roles/create */
    public function create(): void
    {
        $this->authorize('roles.criar');

        $this->view('roles/create', ['title' => 'Novo perfil'] + $this->matrixData(null, []));
    }

    /** POST /admin/roles */
    public function store(): void
    {
        $this->authorize('roles.criar');

        $input     = $this->roleInput();
        $requested = $this->requestedPermissionIds();

        $errors = $this->validate($input, [
            'name'        => 'required|max:100',
            'description' => 'max:255',
        ], self::LABELS);

        if (!isset($errors['name']) && $this->roles->findByName($input['name'])) {
            $errors['name'] = 'Já existe um perfil com este nome.';
        }

        $permissionIds = $this->normalisePermissions($requested, []);
        if ($error = $this->escalationError($permissionIds, [])) {
            $errors['permissions'] = $error;
        }
        if ($errors) {
            $this->withErrors('/admin/roles/create', $errors, $input + ['permission_ids' => $requested]);
        }

        $codes = $this->codesOf($permissionIds);

        try {
            $id = Database::transaction(function () use ($input, $permissionIds, $codes): int {
                $id = $this->roles->create($input);
                $this->roles->assignPermissions($id, $permissionIds);
                $this->log->record(Auth::id(), 'role.created', 'role', $id, [
                    'name'        => $input['name'],
                    'description' => $input['description'] ?: null,
                    'permissions' => $codes,
                ]);
                return $id;
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->withErrors('/admin/roles/create', ['name' => 'Já existe um perfil com este nome.'], $input + ['permission_ids' => $requested]);
            }
            throw $e;
        }

        $this->redirect("/admin/roles/{$id}/edit", 'success', 'Perfil criado com sucesso.');
    }

    // ------------------------------------------------------------------ Edição

    /** GET /admin/roles/{id}/edit */
    public function edit(int $id): void
    {
        $this->authorize('roles.editar');
        $role = $this->findOrFail($id);
        $this->guardSystemRole($role);

        $current = array_map('intval', array_column($this->roles->getPermissions($id), 'id'));

        $this->view('roles/edit', [
            'title' => 'Editar perfil',
            'role'  => $role,
        ] + $this->matrixData($role, $current));
    }

    /** POST /admin/roles/{id}/update — nome e descrição. */
    public function update(int $id): void
    {
        $this->authorize('roles.editar');
        $role = $this->findOrFail($id);
        $this->guardSystemRole($role);

        $editPath = "/admin/roles/{$id}/edit";
        $input = $this->roleInput();
        if ((int) $role['is_system'] === 1) {
            $input['name'] = $role['name']; // o nome do perfil de sistema não muda
        }

        $errors = $this->validate($input, [
            'name'        => 'required|max:100',
            'description' => 'max:255',
        ], self::LABELS);

        if (!isset($errors['name']) && $this->roles->findByName($input['name'], $id)) {
            $errors['name'] = 'Já existe outro perfil com este nome.';
        }
        if ($errors) {
            $this->withErrors($editPath, $errors, $input);
        }

        $before = ['name' => $role['name'], 'description' => $role['description']];
        $after  = ['name' => $input['name'], 'description' => $input['description'] ?: null];
        $changes = [];
        foreach ($after as $field => $value) {
            if ($before[$field] !== $value) {
                $changes[$field] = ['before' => $before[$field], 'after' => $value];
            }
        }
        if (!$changes) {
            $this->redirect($editPath, 'info', 'Não foi feita nenhuma alteração.');
        }

        try {
            Database::transaction(function () use ($id, $after, $changes): void {
                $this->roles->update($id, $after);
                $this->log->record(Auth::id(), 'role.updated', 'role', $id, ['changes' => $changes]);
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->withErrors($editPath, ['name' => 'Já existe outro perfil com este nome.'], $input);
            }
            throw $e;
        }

        $this->redirect($editPath, 'success', 'Perfil actualizado com sucesso.');
    }

    /** POST /admin/roles/{id}/permissions — atribuir permissões ao perfil (RF11). */
    public function syncPermissions(int $id): void
    {
        $this->authorize('roles.editar');
        $role = $this->findOrFail($id);
        $this->guardSystemRole($role);

        $editPath   = "/admin/roles/{$id}/edit";
        $requested  = $this->requestedPermissionIds();
        $currentIds = array_map('intval', array_column($this->roles->getPermissions($id), 'id'));
        $newIds     = $this->normalisePermissions($requested, $this->lockedIds($role));

        if ($error = $this->escalationError($newIds, $currentIds)) {
            $this->withErrors($editPath, ['permissions' => $error], ['permission_ids' => $requested]);
        }

        $added   = array_diff($newIds, $currentIds);
        $removed = array_diff($currentIds, $newIds);
        if (!$added && !$removed) {
            $this->redirect($editPath, 'info', 'As permissões não foram alteradas.');
        }

        Database::transaction(function () use ($id, $newIds, $added, $removed): void {
            $this->roles->assignPermissions($id, $newIds);
            $this->log->record(Auth::id(), 'role.permissions_synced', 'role', $id, [
                'added'   => $this->codesOf($added),
                'removed' => $this->codesOf($removed),
            ]);
        });

        $this->redirect($editPath, 'success', 'Permissões do perfil actualizadas.');
    }

    // ------------------------------------------------------------------ Estado

    /** POST /admin/roles/{id}/activate */
    public function activate(int $id): void
    {
        $this->authorize('roles.activar');
        $role = $this->findOrFail($id);
        $back = $this->returnPath();

        if ($role['status'] === 'active') {
            $this->redirect($back, 'info', 'O perfil já está activo.');
        }

        Database::transaction(function () use ($id): void {
            $this->roles->updateStatus($id, 'active');
            $this->log->record(Auth::id(), 'role.activated', 'role', $id);
        });

        $this->redirect($back, 'success', "O perfil {$role['name']} foi activado.");
    }

    /** POST /admin/roles/{id}/deactivate — RF10: nenhuma conta activa pode ficar sem perfil válido. */
    public function deactivate(int $id): void
    {
        $this->authorize('roles.desactivar');
        $role = $this->findOrFail($id);
        $back = $this->returnPath();

        if ((int) $role['is_system'] === 1) {
            $this->redirect($back, 'error', 'O perfil Administrador não pode ser desactivado.');
        }
        if ($role['status'] === 'inactive') {
            $this->redirect($back, 'info', 'O perfil já está inactivo.');
        }

        try {
            Database::transaction(function () use ($id): void {
                $affected = $this->roles->getUsersLeftWithoutRole($id, true);
                if ($affected) {
                    $names = array_column(array_slice($affected, 0, 5), 'name');
                    $more  = count($affected) > 5 ? ' e outras ' . (count($affected) - 5) : '';
                    throw new DomainException(sprintf(
                        'Não é possível desactivar este perfil: %d conta(s) activa(s) ficariam sem perfil válido (%s%s). Atribua-lhes outro perfil primeiro.',
                        count($affected),
                        implode(', ', $names),
                        $more
                    ));
                }
                $this->roles->updateStatus($id, 'inactive');
                $this->log->record(Auth::id(), 'role.deactivated', 'role', $id);
            });
        } catch (DomainException $e) {
            $this->redirect($back, 'error', $e->getMessage());
        }

        $this->redirect($back, 'success', "O perfil {$role['name']} foi desactivado.");
    }

    // ------------------------------------------------------------------ Auxiliares

    private function findOrFail(int $id): array
    {
        return $this->roles->findById($id) ?? abort(404, 'Perfil não encontrado.');
    }

    private function roleInput(): array
    {
        return [
            'name'        => (string) $this->input('name', ''),
            'description' => (string) $this->input('description', ''),
        ];
    }

    private function allPermissions(): array
    {
        return $this->permissionRows ??= $this->permissions->getAll();
    }

    private function requestedPermissionIds(): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['permission_ids'] ?? [])),
            static fn (int $v): bool => $v > 0
        )));
    }

    /**
     * Normaliza a selecção: ignora IDs inexistentes, junta as permissões obrigatórias do perfil de sistema
     * e inclui "consultar" em todos os módulos onde haja alguma permissão (sem consultar, as outras não servem).
     */
    private function normalisePermissions(array $ids, array $lockedIds): array
    {
        $byId = [];
        $consultar = [];
        foreach ($this->allPermissions() as $p) {
            $byId[(int) $p['id']] = $p;
            if ($p['operation'] === 'consultar') {
                $consultar[$p['module']] = (int) $p['id'];
            }
        }

        $result = array_values(array_unique(array_merge(array_intersect($ids, array_keys($byId)), $lockedIds)));
        foreach ($result as $id) {
            if (isset($consultar[$byId[$id]['module']])) {
                $result[] = $consultar[$byId[$id]['module']];
            }
        }

        $result = array_values(array_unique($result));
        sort($result);
        return $result;
    }

    /** Permissões obrigatórias: no perfil de sistema, todas as dos módulos protegidos. */
    private function lockedIds(?array $role): array
    {
        if (!$role || (int) $role['is_system'] !== 1) {
            return [];
        }
        return $this->permissions->getIdsByModules((array) config('permissions.protected_modules', []));
    }

    private function actorIsAdministrator(): bool
    {
        return $this->users->isAdministrator((int) Auth::id());
    }

    /** IDs das permissões que o utilizador autenticado NÃO pode conceder (as que ele próprio não tem). */
    private function notGrantableIds(): array
    {
        if ($this->actorIsAdministrator()) {
            return [];
        }
        $mine = Auth::permissions();
        $ids = [];
        foreach ($this->allPermissions() as $p) {
            if (!in_array($p['code'], $mine, true)) {
                $ids[] = (int) $p['id'];
            }
        }
        return $ids;
    }

    /** Impede a escalada de privilégios: só um administrador concede permissões que não possui. */
    private function escalationError(array $newIds, array $currentIds): ?string
    {
        $blocked = array_intersect(array_diff($newIds, $currentIds), $this->notGrantableIds());
        if (!$blocked) {
            return null;
        }
        return 'Não pode conceder permissões que não possui: ' . implode(', ', $this->codesOf($blocked)) . '.';
    }

    /** Só um administrador pode ver ou alterar o perfil de sistema. */
    private function guardSystemRole(array $role): void
    {
        if ((int) $role['is_system'] === 1 && !$this->actorIsAdministrator()) {
            abort(403, 'Apenas um administrador pode alterar o perfil Administrador.');
        }
    }

    private function codesOf(array $permissionIds): array
    {
        $codes = [];
        foreach ($this->allPermissions() as $p) {
            if (in_array((int) $p['id'], array_map('intval', $permissionIds), true)) {
                $codes[] = $p['code'];
            }
        }
        return $codes;
    }

    /** Dados da matriz de permissões para os formulários. */
    private function matrixData(?array $role, array $current): array
    {
        return [
            'matrix'       => $this->permissions->getMatrix(),
            'current'      => $current,
            'locked'       => $this->lockedIds($role),
            'notGrantable' => $this->notGrantableIds(),
        ];
    }

    private function returnPath(): string
    {
        $return = (string) ($_POST['return'] ?? '');
        return preg_match('#^/admin/roles(/\d+/edit)?(\?[A-Za-z0-9_=&%.+\-]*)?$#', $return) ? $return : '/admin/roles';
    }
}
