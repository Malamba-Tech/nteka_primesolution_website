<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Histórico de operações (RF14, RN08). Nunca guarda credenciais. */
final class ActivityLog extends Model
{
    private const FORBIDDEN_KEYS = ['password', 'password_confirmation', 'passwd', 'token', '_csrf'];

    public function record(?int $actorId, string $action, string $entity, ?int $entityId = null, array $details = []): void
    {
        $details = array_diff_key($details, array_flip(self::FORBIDDEN_KEYS));

        $this->db->prepare(
            'INSERT INTO activity_logs (actor_user_id, action, entity, entity_id, details, ip_address, user_agent)
             VALUES (:actor, :action, :entity, :entity_id, :details, :ip, :ua)'
        )->execute([
            ':actor'     => $actorId,
            ':action'    => $action,
            ':entity'    => $entity,
            ':entity_id' => $entityId,
            ':details'   => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ':ip'        => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua'        => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        ]);
    }

    /** Últimos registos de uma entidade (ex.: 'user', 5), do mais recente para o mais antigo. */
    public function getByEntity(string $entity, int $entityId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.id, l.action, l.entity, l.entity_id, l.details, l.created_at,
                    a.id AS actor_id, a.name AS actor_name
             FROM activity_logs l
             LEFT JOIN users a ON a.id = l.actor_user_id
             WHERE l.entity = :entity AND l.entity_id = :entity_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':entity', $entity);
        $stmt->bindValue(':entity_id', $entityId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
