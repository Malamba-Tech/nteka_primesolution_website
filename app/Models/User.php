<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Utilizadores. Nenhum método de consulta devolve a palavra-passe ou o hash (RF03),
 * excepto findForAuthentication() e getPasswordHash(), reservados ao Módulo 02 (Autenticação).
 */
final class User extends Model
{
    private const COLUMNS = 'u.id, u.name, u.email, u.phone, u.status, u.is_primary_admin, u.last_login_at, u.created_at, u.updated_at';

    /**
     * Lista paginada com pesquisa e filtros combinados (RF02, RF12, RF13).
     * $filters: q (nome/e-mail/telefone), status, role_id.
     */
    public function getAll(array $filters, int $page): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.phone, u.status, u.is_primary_admin, u.created_at,
                       (SELECT GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ')
                          FROM user_roles ur JOIN roles r ON r.id = ur.role_id
                         WHERE ur.user_id = u.id) AS roles
                  FROM users u
                 WHERE 1 = 1";
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (u.name LIKE :q1 OR u.email LIKE :q2 OR u.phone LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
        }
        if (in_array($filters['status'] ?? '', ['active', 'inactive'], true)) {
            $sql .= ' AND u.status = :status';
            $params[':status'] = $filters['status'];
        }
        if ((int) ($filters['role_id'] ?? 0) > 0) {
            $sql .= ' AND EXISTS (SELECT 1 FROM user_roles x WHERE x.user_id = u.id AND x.role_id = :role_id)';
            $params[':role_id'] = (int) $filters['role_id'];
        }

        return $this->paginate($sql . ' ORDER BY u.created_at DESC, u.id DESC', $params, $page);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM users u WHERE u.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Procura por e-mail, opcionalmente ignorando um utilizador (unicidade na edição). */
    public function findByEmail(string $email, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT u.id, u.name, u.email FROM users u WHERE u.email = :email';
        $params = [':email' => mb_strtolower(trim($email))];
        if ($excludeId !== null) {
            $sql .= ' AND u.id <> :exclude';
            $params[':exclude'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** Cria a conta e devolve o ID. $data: name, email, phone, password (texto simples), status. */
    public function create(array $data): int
    {
        $this->db->prepare(
            'INSERT INTO users (name, email, phone, password, status)
             VALUES (:name, :email, :phone, :password, :status)'
        )->execute([
            ':name'     => $data['name'],
            ':email'    => mb_strtolower($data['email']),
            ':phone'    => $data['phone'] ?: null,
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':status'   => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Actualiza apenas nome, e-mail e telefone. O ID e o estado não mudam por aqui. */
    public function update(int $id, array $data): void
    {
        $this->db->prepare('UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id')
            ->execute([
                ':name'  => $data['name'],
                ':email' => mb_strtolower($data['email']),
                ':phone' => $data['phone'] ?: null,
                ':id'    => $id,
            ]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE users SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $id]);
    }

    /** Perfis atribuídos (activos e inactivos). */
    public function getRoles(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.name, r.description, r.status, r.is_system
               FROM user_roles ur JOIN roles r ON r.id = ur.role_id
              WHERE ur.user_id = :id ORDER BY r.name'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /** Substitui os perfis do utilizador pelos indicados (RF07, RF08). Chamar dentro de uma transacção. */
    public function assignRoles(int $id, array $roleIds, ?int $assignedBy = null): void
    {
        $this->db->prepare('DELETE FROM user_roles WHERE user_id = :id')->execute([':id' => $id]);

        $insert = $this->db->prepare(
            'INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (:user_id, :role_id, :by)'
        );
        foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
            $insert->execute([':user_id' => $id, ':role_id' => $roleId, ':by' => $assignedBy]);
        }

        $this->db->prepare('UPDATE users SET updated_at = NOW() WHERE id = :id')->execute([':id' => $id]);
    }

    /** O utilizador tem o perfil de sistema (Administrador) activo? */
    public function isAdministrator(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id
              WHERE ur.user_id = :id AND r.is_system = 1 AND r.status = 'active' LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Quantos administradores activos existem além de $excludeUserId (RN07).
     * Com $lock = true bloqueia as linhas até ao fim da transacção, evitando que dois pedidos
     * simultâneos retirem o último administrador.
     */
    public function countOtherActiveAdmins(int $excludeUserId, bool $lock = false): int
    {
        $sql = "SELECT u.id FROM users u
                  JOIN user_roles ur ON ur.user_id = u.id
                  JOIN roles r ON r.id = ur.role_id AND r.is_system = 1 AND r.status = 'active'
                 WHERE u.status = 'active' AND u.id <> :exclude";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':exclude' => $excludeUserId]);
        return count(array_unique($stmt->fetchAll(\PDO::FETCH_COLUMN)));
    }

    // ------------------------------------------------------------------ Módulo 02: Autenticação

    /**
     * Conta para validar credenciais no login (inclui o hash). Usar APENAS no processo de autenticação;
     * nunca passar este resultado a Views.
     */
    public function findForAuthentication(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password, status FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    /** Hash actual (para confirmar a palavra-passe actual ao alterá-la). */
    public function getPasswordHash(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }

    /** Guarda um hash JÁ calculado com password_hash() (RN12). */
    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
            ->execute([':password' => $passwordHash, ':id' => $id]);
    }

    public function updateLastLogin(int $id): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $id]);
    }

    /** 'active' | 'inactive' | null (conta inexistente). */
    public function getStatus(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : (string) $status;
    }
}
