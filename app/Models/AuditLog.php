<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Eventos de autenticação e segurança (RF12, RN14).
 * Nunca guarda palavras-passe, tokens ou segredos: as chaves sensíveis do contexto são descartadas.
 * (Distinto do ActivityLog do Módulo 01, que regista a gestão de utilizadores, perfis e permissões.)
 */
final class AuditLog extends Model
{
    public const LOGIN_SUCCESS             = 'login_success';
    public const LOGIN_FAILED              = 'login_failed';
    public const LOGIN_BLOCKED             = 'login_blocked';
    public const ACCOUNT_LOCKED            = 'account_locked';
    public const LOGOUT                    = 'logout';
    public const SESSION_EXPIRED           = 'session_expired';
    public const SESSION_REVOKED           = 'session_revoked';
    public const PASSWORD_RESET_REQUESTED  = 'password_reset_requested';
    public const PASSWORD_RESET_COMPLETED  = 'password_reset_completed';
    public const PASSWORD_RESET_FAILED     = 'password_reset_failed';
    public const PASSWORD_CHANGED          = 'password_changed';
    public const PASSWORD_CHANGE_FAILED    = 'password_change_failed';

    private const SENSITIVE_KEY = '/(^|_)(pass|password|passwd|pwd)($|_)|token|secret|hash|authorization|cookie|credential/i';

    public function record(?int $userId, string $event, ?string $description = null, array $context = []): void
    {
        $context = $this->sanitize($context);

        $this->db->prepare(
            'INSERT INTO audit_logs (user_id, event, description, context, ip_address, user_agent)
             VALUES (:user_id, :event, :description, :context, :ip, :ua)'
        )->execute([
            ':user_id'     => $userId,
            ':event'       => mb_substr($event, 0, 50),
            ':description' => $description !== null ? mb_substr($description, 0, 255) : null,
            ':context'     => $context ? json_encode($context, JSON_UNESCAPED_UNICODE) : null,
            ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua'          => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        ]);
    }

    /** Lista paginada. $filters: event, user_id, date_from (Y-m-d), date_to (Y-m-d). */
    public function getAll(array $filters, int $page): array
    {
        $sql = 'SELECT a.id, a.user_id, u.name AS user_name, a.event, a.description, a.context, a.ip_address, a.created_at
                  FROM audit_logs a
                  LEFT JOIN users u ON u.id = a.user_id
                 WHERE 1 = 1';
        $params = [];

        if (!empty($filters['event'])) {
            $sql .= ' AND a.event = :event';
            $params[':event'] = (string) $filters['event'];
        }
        if ((int) ($filters['user_id'] ?? 0) > 0) {
            $sql .= ' AND a.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_from'])) {
            $sql .= ' AND a.created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_to'])) {
            $sql .= ' AND a.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $params[':date_to'] = $filters['date_to'];
        }

        return $this->paginate($sql . ' ORDER BY a.created_at DESC, a.id DESC', $params, $page);
    }

    public function getByUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, event, description, context, ip_address, created_at
               FROM audit_logs WHERE user_id = :user_id
              ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function sanitize(array $context): array
    {
        $clean = [];
        foreach ($context as $key => $value) {
            if (preg_match(self::SENSITIVE_KEY, (string) $key)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }
        return $clean;
    }
}
