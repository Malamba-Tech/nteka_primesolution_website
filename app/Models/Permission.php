<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Permissões (módulo + operação) e a sua associação aos perfis (RF11). */
final class Permission extends Model
{
    private const ORDER = "ORDER BY p.module, FIELD(p.operation, 'consultar','criar','editar','publicar','activar','desactivar'), p.id";

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT p.id, p.code, p.name, p.description, p.module, p.operation FROM permissions p ' . self::ORDER
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, code, name, description, module, operation FROM permissions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getByRole(int $roleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.code, p.name, p.description, p.module, p.operation
               FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
              WHERE rp.role_id = :role_id ' . self::ORDER
        );
        $stmt->execute([':role_id' => $roleId]);
        return $stmt->fetchAll();
    }

    /** Substitui as permissões do perfil pelas indicadas. Chamar dentro de uma transacção. */
    public function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->prepare('DELETE FROM role_permissions WHERE role_id = :id')->execute([':id' => $roleId]);

        $insert = $this->db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)');
        foreach (array_unique(array_map('intval', $permissionIds)) as $permissionId) {
            $insert->execute([':role_id' => $roleId, ':permission_id' => $permissionId]);
        }

        $this->db->prepare('UPDATE roles SET updated_at = NOW() WHERE id = :id')->execute([':id' => $roleId]);
    }

    /** IDs de todas as permissões dos módulos indicados. */
    public function getIdsByModules(array $modules): array
    {
        if (!$modules) {
            return [];
        }
        $in = implode(',', array_fill(0, count($modules), '?'));
        $stmt = $this->db->prepare("SELECT id FROM permissions WHERE module IN ({$in})");
        $stmt->execute(array_values($modules));
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Matriz módulo × operação para os formulários.
     * Devolve: operations (só as que existem, por ordem) e modules [módulo => [operação => permissão]].
     */
    public function getMatrix(): array
    {
        $modules = [];
        $present = [];
        foreach ($this->getAll() as $permission) {
            $modules[$permission['module']][$permission['operation']] = $permission;
            $present[$permission['operation']] = true;
        }

        $operations = array_values(array_filter(
            array_keys((array) config('permissions.operations', [])),
            static fn (string $op): bool => isset($present[$op])
        ));
        $operations = array_values(array_unique(array_merge($operations, array_keys($present))));

        $order = array_keys((array) config('permissions.modules', []));
        uksort($modules, static function (string $a, string $b) use ($order): int {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);
            return [$ia === false ? PHP_INT_MAX : $ia, $a] <=> [$ib === false ? PHP_INT_MAX : $ib, $b];
        });

        return ['operations' => $operations, 'modules' => $modules];
    }

    /** [permission_id => [nomes dos perfis que a têm]] */
    public function getRolesByPermission(): array
    {
        $map = [];
        $rows = $this->db->query(
            'SELECT rp.permission_id, r.name, r.status
               FROM role_permissions rp JOIN roles r ON r.id = rp.role_id
              ORDER BY r.name'
        )->fetchAll();
        foreach ($rows as $row) {
            $map[(int) $row['permission_id']][] = ['name' => $row['name'], 'status' => $row['status']];
        }
        return $map;
    }
}
