<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Perfis (RF09, RF10). */
final class Role extends Model
{
    /** @param string|null $status 'active' | 'inactive' | null (todos) */
    public function getAll(?string $status = null): array
    {
        $sql = 'SELECT id, name, description, status, is_system FROM roles';
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE status = :status';
            $params[':status'] = $status;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, description, status, is_system FROM roles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Devolve apenas os perfis ACTIVOS com os IDs indicados (perfis inactivos não podem ser atribuídos). */
    public function getActiveByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id, name, is_system FROM roles WHERE status = 'active' AND id IN ({$in})");
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /** IDs dos perfis de sistema (Administrador). */
    public function getSystemRoleIds(): array
    {
        return array_map('intval', $this->db->query('SELECT id FROM roles WHERE is_system = 1')->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Listagem com contagens de utilizadores e de permissões. */
    public function getAllWithStats(): array
    {
        return $this->db->query(
            'SELECT r.id, r.name, r.description, r.status, r.is_system,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS users_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permissions_count
               FROM roles r
              ORDER BY r.is_system DESC, r.name'
        )->fetchAll();
    }

    public function findByName(string $name, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, name FROM roles WHERE name = :name';
        $params = [':name' => trim($name)];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params[':exclude'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** Cria um perfil (activo) e devolve o ID. $data: name, description. */
    public function create(array $data): int
    {
        $this->db->prepare('INSERT INTO roles (name, description, status) VALUES (:name, :description, "active")')
            ->execute([':name' => $data['name'], ':description' => $data['description'] ?: null]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->db->prepare('UPDATE roles SET name = :name, description = :description WHERE id = :id')
            ->execute([':name' => $data['name'], ':description' => $data['description'] ?: null, ':id' => $id]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE roles SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $id]);
    }

    public function getPermissions(int $id): array
    {
        return (new Permission())->getByRole($id);
    }

    public function assignPermissions(int $id, array $permissionIds): void
    {
        (new Permission())->syncRolePermissions($id, $permissionIds);
    }

    /**
     * Contas ACTIVAS que ficariam sem nenhum perfil activo se este perfil fosse desactivado (RF10, RN03).
     * Com $lock = true bloqueia as linhas até ao fim da transacção.
     */
    public function getUsersLeftWithoutRole(int $roleId, bool $lock = false): array
    {
        $sql = "SELECT DISTINCT u.id, u.name
                  FROM users u
                  JOIN user_roles ur ON ur.user_id = u.id AND ur.role_id = :role_id
                 WHERE u.status = 'active'
                   AND NOT EXISTS (
                       SELECT 1 FROM user_roles ur2
                         JOIN roles r2 ON r2.id = ur2.role_id AND r2.status = 'active'
                        WHERE ur2.user_id = u.id AND ur2.role_id <> :other_role_id
                   )
                 ORDER BY u.name";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':role_id' => $roleId, ':other_role_id' => $roleId]);
        return $stmt->fetchAll();
    }
}
