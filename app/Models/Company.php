<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

class Company extends Model
{
    public function find(int $id = 1): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM company WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getInstitutionalInfo(int $id = 1): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, phone, presentation, history, mission, vision, values_text,
                    differentiators, status, published_at, updated_by, created_at, updated_at
             FROM company
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getPublicInfo(): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, phone, presentation, history, mission, vision, values_text,
                    differentiators, published_at, updated_at
             FROM company
             WHERE status = 'ativo' AND published_at IS NOT NULL
             ORDER BY id ASC
             LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $status = (string) ($data['status'] ?? 'rascunho');
        $publishedAt = $status === 'ativo' && !empty($data['publish']) ? date('Y-m-d H:i:s') : null;

        $sql = 'INSERT INTO company
                    (name, email, phone, presentation, history, mission, vision, values_text,
                     differentiators, status, published_at, updated_by, created_at, updated_at)
                VALUES
                    (:name, :email, :phone, :presentation, :history, :mission, :vision, :values_text,
                     :differentiators, :status, :published_at, :updated_by, NOW(), NOW())';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':name'            => trim((string) $data['name']),
            ':email'           => !empty($data['email']) ? mb_strtolower(trim((string) $data['email'])) : null,
            ':phone'           => !empty($data['phone']) ? trim((string) $data['phone']) : null,
            ':presentation'    => $this->nullableTrim($data['presentation'] ?? null),
            ':history'         => $this->nullableTrim($data['history'] ?? null),
            ':mission'         => $this->nullableTrim($data['mission'] ?? null),
            ':vision'          => $this->nullableTrim($data['vision'] ?? null),
            ':values_text'     => $this->nullableTrim($data['values_text'] ?? null),
            ':differentiators' => $this->nullableTrim($data['differentiators'] ?? null),
            ':status'          => $status,
            ':published_at'    => $publishedAt,
            ':updated_by'      => isset($data['updated_by']) ? (int) $data['updated_by'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $current = $this->find($id);
        if (!$current) {
            return false;
        }

        $status = (string) ($data['status'] ?? $current['status'] ?? 'rascunho');
        $publishedAt = $current['published_at'];

        if ($status !== 'ativo' || empty($data['publish'])) {
            $publishedAt = null;
        } elseif ($publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $sql = 'UPDATE company
                SET name = :name,
                    email = :email,
                    phone = :phone,
                    presentation = :presentation,
                    history = :history,
                    mission = :mission,
                    vision = :vision,
                    values_text = :values_text,
                    differentiators = :differentiators,
                    status = :status,
                    published_at = :published_at,
                    updated_by = :updated_by,
                    updated_at = NOW()
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id'              => $id,
            ':name'            => trim((string) $data['name']),
            ':email'           => !empty($data['email']) ? mb_strtolower(trim((string) $data['email'])) : null,
            ':phone'           => !empty($data['phone']) ? trim((string) $data['phone']) : null,
            ':presentation'    => $this->nullableTrim($data['presentation'] ?? null),
            ':history'         => $this->nullableTrim($data['history'] ?? null),
            ':mission'         => $this->nullableTrim($data['mission'] ?? null),
            ':vision'          => $this->nullableTrim($data['vision'] ?? null),
            ':values_text'     => $this->nullableTrim($data['values_text'] ?? null),
            ':differentiators' => $this->nullableTrim($data['differentiators'] ?? null),
            ':status'          => $status,
            ':published_at'    => $publishedAt,
            ':updated_by'      => isset($data['updated_by']) ? (int) $data['updated_by'] : ($current['updated_by'] ?? null),
        ]);
    }

    public function publish(int $id, ?int $userId = null): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE company
             SET status = 'ativo',
                 published_at = COALESCE(published_at, NOW()),
                 updated_by = COALESCE(:updated_by, updated_by),
                 updated_at = NOW()
             WHERE id = :id"
        );

        return $stmt->execute([
            ':id'         => $id,
            ':updated_by' => $userId,
        ]);
    }

    public function unpublish(int $id, ?int $userId = null): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE company
             SET published_at = NULL,
                 updated_by = COALESCE(:updated_by, updated_by),
                 updated_at = NOW()
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id'         => $id,
            ':updated_by' => $userId,
        ]);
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