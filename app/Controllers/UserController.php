<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Session as SessionModel;
use App\Models\User;
use DomainException;
use PDOException;

/**
 * Gestão de utilizadores (RF01–RF08, RF12, RF13).
 * O Router já exige a permissão de cada rota; cada método volta a verificá-la (defesa em profundidade).
 */
final class UserController extends Controller
{
    private const LABELS = [
        'name'     => 'nome',
        'email'    => 'e-mail',
        'phone'    => 'telefone',
        'status'   => 'estado',
        'password' => 'palavra-passe',
        'role_ids' => 'perfil',
    ];

    private User $users;
    private Role $roles;
    private ActivityLog $log;

    public function __construct()
    {
        $this->users = new User();
        $this->roles = new Role();
        $this->log   = new ActivityLog();
    }

    // ------------------------------------------------------------------ Consulta

    /** GET /admin/users — listar, pesquisar e filtrar. */
    public function index(): void
    {
        $this->authorize('users.consultar');

        $status = (string) $this->input('status', '');
        $filters = [
            'q'       => (string) $this->input('q', ''),
            'status'  => in_array($status, ['active', 'inactive'], true) ? $status : '',
            'role_id' => (int) $this->input('role_id', 0),
        ];

        $this->view('users/index', [
            'title'         => 'Utilizadores',
            'users'         => $this->users->getAll($filters, $this->page()),
            'filters'       => $filters,
            'roles'         => $this->roles->getAll(),
            'currentUserId' => Auth::id(),
        ]);
    }

    /** GET /admin/users/{id} — detalhes. */
    public function show(int $id): void
    {
        $this->authorize('users.consultar');
        $user = $this->findOrFail($id);

        $this->view('users/show', [
            'title'         => $user['name'],
            'user'          => $user,
            'userRoles'     => $this->users->getRoles($id),
            'history'       => can('activity.consultar') ? $this->log->getByEntity('user', $id, 15) : [],
            'currentUserId' => Auth::id(),
        ]);
    }

    // ------------------------------------------------------------------ Criação

    /** GET /admin/users/create */
    public function create(): void
    {
        $this->authorize('users.criar');

        $this->view('users/create', [
            'title'    => 'Novo utilizador',
            'roles'    => $this->roles->getAll('active'),
            'selected' => [],
        ]);
    }

    /** POST /admin/users — validar e guardar. */
    public function store(): void
    {
        $this->authorize('users.criar');

        $input    = $this->formInput(true);
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirmation'] ?? '');
        $roleIds  = $input['role_ids'];

        $errors = $this->validate($input + ['password' => $password], [
            'name'     => 'required|max:150',
            'email'    => 'required|email|max:190',
            'phone'    => 'phone',
            'status'   => 'required|in:active,inactive',
            'password' => 'required|password',
            'role_ids' => 'required|array',
        ], self::LABELS);

        if (!isset($errors['password']) && $password !== $confirm) {
            $errors['password_confirmation'] = 'A confirmação não coincide com a palavra-passe.';
        }
        if (!isset($errors['role_ids']) && ($roleError = $this->checkRoles($roleIds))) {
            $errors['role_ids'] = $roleError;
        }
        if (!isset($errors['email']) && $this->users->findByEmail($input['email'])) {
            $errors['email'] = 'Já existe um utilizador com este e-mail.';
        }
        if ($errors) {
            $this->withErrors('/admin/users/create', $errors, $input);
        }

        $roleNames = array_column($this->roles->getActiveByIds($roleIds), 'name');

        try {
            $id = Database::transaction(function () use ($input, $password, $roleIds, $roleNames): int {
                $id = $this->users->create($input + ['password' => $password]);
                $this->users->assignRoles($id, $roleIds, Auth::id());
                $this->log->record(Auth::id(), 'user.created', 'user', $id, [
                    'name'   => $input['name'],
                    'email'  => $input['email'],
                    'status' => $input['status'],
                    'roles'  => $roleNames,
                ]);
                return $id;
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // duplicado apanhado pela restrição UNIQUE (pedidos simultâneos)
                $this->withErrors('/admin/users/create', ['email' => 'Já existe um utilizador com este e-mail.'], $input);
            }
            throw $e;
        }

        $this->redirect("/admin/users/{$id}", 'success', 'Utilizador criado com sucesso.');
    }

    // ------------------------------------------------------------------ Edição

    /** GET /admin/users/{id}/edit */
    public function edit(int $id): void
    {
        $this->authorize('users.editar');
        $user = $this->findOrFail($id);
        $assigned = $this->users->getRoles($id);

        $this->view('users/edit', [
            'title'    => 'Editar utilizador',
            'user'     => $user,
            'roles'    => $this->roles->getAll('active'),
            'assigned' => $assigned,
            'selected' => $this->activeIds($assigned),
        ]);
    }

    /** POST /admin/users/{id}/update */
    public function update(int $id): void
    {
        $this->authorize('users.editar');
        $user = $this->findOrFail($id);

        $editPath   = "/admin/users/{$id}/edit";
        $input      = $this->formInput(false);
        $roleIds    = $input['role_ids'];
        $assigned   = $this->users->getRoles($id);
        $currentIds = array_map('intval', array_column($assigned, 'id'));

        $errors = $this->validate($input, [
            'name'     => 'required|max:150',
            'email'    => 'required|email|max:190',
            'phone'    => 'phone',
            'role_ids' => 'required|array',
        ], self::LABELS);

        if (!isset($errors['email']) && $this->users->findByEmail($input['email'], $id)) {
            $errors['email'] = 'Já existe outro utilizador com este e-mail.';
        }
        if (!isset($errors['role_ids']) && ($roleError = $this->checkRoles($roleIds, $currentIds))) {
            $errors['role_ids'] = $roleError;
        }
        if ($errors) {
            $this->withErrors($editPath, $errors, $input);
        }

        // O que mudou
        $before = ['name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone']];
        $after  = ['name' => $input['name'], 'email' => $input['email'], 'phone' => $input['phone'] ?: null];
        $fieldChanges = [];
        foreach ($after as $field => $value) {
            if ($before[$field] !== $value) {
                $fieldChanges[$field] = ['before' => $before[$field], 'after' => $value];
            }
        }
        $sortedNew = $roleIds;
        $sortedOld = $currentIds;
        sort($sortedNew);
        sort($sortedOld);
        $rolesChanged = $sortedNew !== $sortedOld;

        if (!$fieldChanges && !$rolesChanged) {
            $this->redirect("/admin/users/{$id}", 'info', 'Não foi feita nenhuma alteração.');
        }

        $newRoleNames = array_column($this->roles->getActiveByIds($roleIds), 'name');
        $oldRoleNames = array_column($assigned, 'name');

        try {
            Database::transaction(function () use ($id, $user, $after, $roleIds, $currentIds, $rolesChanged, $fieldChanges, $newRoleNames, $oldRoleNames): void {
                if ($rolesChanged) {
                    $this->guardAdminRoleRemoval($user, $currentIds, $roleIds);
                    $this->users->assignRoles($id, $roleIds, Auth::id());
                    $this->log->record(Auth::id(), 'user.roles_changed', 'user', $id, [
                        'before' => $oldRoleNames,
                        'after'  => $newRoleNames,
                    ]);
                }
                if ($fieldChanges) {
                    $this->users->update($id, $after);
                    $this->log->record(Auth::id(), 'user.updated', 'user', $id, ['changes' => $fieldChanges]);
                }
            });
        } catch (DomainException $e) {
            $this->withErrors($editPath, ['form' => $e->getMessage()], $input);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->withErrors($editPath, ['email' => 'Já existe outro utilizador com este e-mail.'], $input);
            }
            throw $e;
        }

        $this->redirect("/admin/users/{$id}", 'success', 'Utilizador actualizado com sucesso.');
    }

    // ------------------------------------------------------------------ Estado

    /** POST /admin/users/{id}/activate */
    public function activate(int $id): void
    {
        $this->authorize('users.activar');
        $user = $this->findOrFail($id);
        $back = $this->returnPath($id);

        if ($user['status'] === 'active') {
            $this->redirect($back, 'info', 'A conta já está activa.');
        }

        $roles = $this->users->getRoles($id);
        if (!$this->activeIds($roles)) {
            $this->redirect($back, 'error', 'Não é possível activar: a conta não tem nenhum perfil activo. Atribua um perfil primeiro.');
        }

        Database::transaction(function () use ($id): void {
            $this->users->updateStatus($id, 'active');
            $this->log->record(Auth::id(), 'user.activated', 'user', $id);
        });

        $this->redirect($back, 'success', "A conta de {$user['name']} foi activada.");
    }

    /** POST /admin/users/{id}/deactivate — suspende o acesso sem apagar dados (RN04, RN05). */
    public function deactivate(int $id): void
    {
        $this->authorize('users.desactivar');
        $user = $this->findOrFail($id);
        $back = $this->returnPath($id);

        if ($user['status'] === 'inactive') {
            $this->redirect($back, 'info', 'A conta já está inactiva.');
        }
        if ((int) $user['is_primary_admin'] === 1) {
            $this->redirect($back, 'error', 'O primeiro administrador não pode ser desactivado.');
        }
        if ($id === Auth::id()) {
            $this->redirect($back, 'error', 'Não pode desactivar a sua própria conta.');
        }

        try {
            Database::transaction(function () use ($id): void {
                if ($this->users->isAdministrator($id) && $this->users->countOtherActiveAdmins($id, true) < 1) {
                    throw new DomainException('Tem de existir pelo menos um administrador activo. Esta conta não pode ser desactivada.');
                }
                $this->users->updateStatus($id, 'inactive');

                // DV08: as sessões activas da conta terminam de imediato.
                $revoked = (new SessionModel())->revokeAllForUser($id, SessionModel::REASON_ACCOUNT_DEACTIVATED);
                $this->log->record(Auth::id(), 'user.deactivated', 'user', $id, ['sessions_revoked' => $revoked]);
                (new AuditLog())->record($id, AuditLog::SESSION_REVOKED, 'Sessões revogadas: conta desactivada', [
                    'reason' => SessionModel::REASON_ACCOUNT_DEACTIVATED, 'sessions_revoked' => $revoked, 'by_user_id' => Auth::id(),
                ]);
            });
        } catch (DomainException $e) {
            $this->redirect($back, 'error', $e->getMessage());
        }

        $this->redirect($back, 'success', "A conta de {$user['name']} foi desactivada.");
    }

    // ------------------------------------------------------------------ Auxiliares

    private function findOrFail(int $id): array
    {
        return $this->users->findById($id) ?? abort(404, 'Utilizador não encontrado.');
    }

    /** Campos do formulário, já normalizados. */
    private function formInput(bool $withStatus): array
    {
        $roleIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['role_ids'] ?? [])),
            static fn (int $v): bool => $v > 0
        )));

        $input = [
            'name'     => (string) $this->input('name', ''),
            'email'    => mb_strtolower((string) $this->input('email', '')),
            'phone'    => (string) $this->input('phone', ''),
            'role_ids' => $roleIds,
        ];
        if ($withStatus) {
            $input['status'] = (string) $this->input('status', '');
        }
        return $input;
    }

    /**
     * Valida os perfis escolhidos: têm de estar activos (RF10) e só um administrador
     * pode atribuir ou retirar o perfil de Administrador (RN02).
     */
    private function checkRoles(array $roleIds, array $currentIds = []): ?string
    {
        if (count($this->roles->getActiveByIds($roleIds)) !== count($roleIds)) {
            return 'Seleccione apenas perfis activos.';
        }

        $system  = $this->roles->getSystemRoleIds();
        $touched = array_merge(
            array_diff(array_intersect($roleIds, $system), $currentIds),
            array_diff(array_intersect($currentIds, $system), $roleIds)
        );
        if ($touched && !$this->users->isAdministrator((int) Auth::id())) {
            return 'Apenas um administrador pode atribuir ou retirar o perfil de Administrador.';
        }
        return null;
    }

    /** RN07: impede retirar o perfil de Administrador ao primeiro administrador ou ao último administrador activo. */
    private function guardAdminRoleRemoval(array $user, array $currentIds, array $newIds): void
    {
        $system = $this->roles->getSystemRoleIds();
        $hadAdmin = (bool) array_intersect($currentIds, $system);
        $keepsAdmin = (bool) array_intersect($newIds, $system);
        if (!$hadAdmin || $keepsAdmin) {
            return;
        }

        if ((int) $user['is_primary_admin'] === 1) {
            throw new DomainException('O primeiro administrador tem de manter o perfil de Administrador.');
        }
        if ($user['status'] === 'active' && $this->users->countOtherActiveAdmins((int) $user['id'], true) < 1) {
            throw new DomainException('Tem de existir pelo menos um administrador activo. Não é possível retirar este perfil.');
        }
    }

    /** IDs dos perfis activos de uma lista de perfis. */
    private function activeIds(array $roles): array
    {
        return array_map('intval', array_column(array_filter($roles, static fn ($r) => $r['status'] === 'active'), 'id'));
    }

    /** Para onde voltar depois de activar/desactivar (mantém pesquisa e página). Aceita só caminhos internos. */
    private function returnPath(int $id): string
    {
        $return = (string) ($_POST['return'] ?? '');
        if (preg_match('#^/admin/users(/\d+)?(\?[A-Za-z0-9_=&%.+\-]*)?$#', $return)) {
            return $return;
        }
        return '/admin/users';
    }
}
