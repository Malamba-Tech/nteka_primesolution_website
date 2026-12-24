<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

class TeamMember extends Model
{
    public function all(?array $filters = null): array
    {
        $sql = 'SELECT * FROM team_members WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params[':status'] = (string) $filters['status'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (name LIKE :search OR position LIKE :search)';
            $params[':search'] = '%' . trim((string) $filters['search']) . '%';
        }

        $sql .= ' ORDER BY display_order ASC, id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM team_members WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $status = (string) ($data['status'] ?? 'inativo');
        $publishedAt = $status === 'ativo' ? date('Y-m-d H:i:s') : null;

        $sql = 'INSERT INTO team_members
                    (company_id, name, position, biography, media_id, photo, display_order, status, published_at, created_at, updated_at)
                VALUES
                    (:company_id, :name, :position, :biography, :media_id, :photo, :display_order, :status, :published_at, NOW(), NOW())';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':company_id'    => isset($data['company_id']) ? (int) $data['company_id'] : 1,
            ':name'          => trim((string) $data['name']),
            ':position'      => trim((string) $data['position']),
            ':biography'     => $this->nullableTrim($data['biography'] ?? null),
            ':media_id'      => !empty($data['media_id']) ? (int) $data['media_id'] : null,
            ':photo'         => $this->nullableTrim($data['photo'] ?? null),
            ':display_order' => (int) ($data['display_order'] ?? 0),
            ':status'        => $status,
            ':published_at'  => $publishedAt,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $current = $this->find($id);
        if (!$current) {
            return false;
        }

        $status = (string) ($data['status'] ?? $current['status'] ?? 'inativo');
        $publishedAt = $status === 'ativo'
            ? ($current['published_at'] ?? date('Y-m-d H:i:s'))
            : null;

        $sql = 'UPDATE team_members
                SET name = :name,
                    position = :position,
                    biography = :biography,
                    media_id = :media_id,
                    photo = :photo,
                    display_order = :display_order,
                    status = :status,
                    published_at = :published_at,
                    updated_at = NOW()
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id'            => $id,
            ':name'          => trim((string) $data['name']),
            ':position'      => trim((string) $data['position']),
            ':biography'     => $this->nullableTrim($data['biography'] ?? null),
            ':media_id'      => !empty($data['media_id']) ? (int) $data['media_id'] : null,
            ':photo'         => $this->nullableTrim($data['photo'] ?? null),
            ':display_order' => (int) ($data['display_order'] ?? 0),
            ':status'        => $status,
            ':published_at'  => $publishedAt,
        ]);
    }

    public function activate(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE team_members
             SET status = 'ativo',
                 published_at = COALESCE(published_at, NOW()),
                 updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function deactivate(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE team_members
             SET status = 'inativo',
                 published_at = NULL,
                 updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function reorder(array $orderedIds): bool
    {
        if ($orderedIds === []) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'UPDATE team_members SET display_order = :display_order, updated_at = NOW() WHERE id = :id'
            );

            foreach (array_values($orderedIds) as $index => $id) {
                $stmt->execute([
                    ':display_order' => $index + 1,
                    ':id'            => (int) $id,
                ]);
            }

            return $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['ativo', 'inativo'], true)) return false;
        $stmt = $this->db->prepare("UPDATE team_members SET status=:status, published_at=CASE WHEN :status2='ativo' THEN COALESCE(published_at,NOW()) ELSE NULL END, updated_at=NOW() WHERE id=:id");
        $stmt->execute([':status'=>$status, ':status2'=>$status, ':id'=>$id]);
        return $stmt->rowCount() > 0 || $this->find($id) !== null;
    }

    public function getPublished(?int $companyId = null): array
    {
        $sql = "SELECT * FROM team_members WHERE status = 'ativo' AND published_at IS NOT NULL";
        $params = [];
        if ($companyId !== null) { $sql .= ' AND (company_id = :company_id OR company_id IS NULL)'; $params[':company_id'] = $companyId; }
        $sql .= ' ORDER BY display_order ASC, id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : null;
    }
}