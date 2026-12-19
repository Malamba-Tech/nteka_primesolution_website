<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Sessões autenticadas guardadas na base de dados (RF05, RF06, RF11, RN07, RN11).
 *
 * O cookie/sessão PHP guarda um token aleatório; aqui fica apenas o seu hash SHA-256,
 * por isso uma fuga da tabela não permite reutilizar sessões. Sessões terminadas ou expiradas
 * não são apagadas: ficam com revoked_at e revoked_reason.
 * Toda a contagem de tempo usa o relógio da base de dados (NOW()), para não haver desfasamentos.
 */
final class Session extends Model
{
    public const REASON_LOGOUT              = 'logout';
    public const REASON_EXPIRED_IDLE        = 'expired_idle';
    public const REASON_EXPIRED_MAX         = 'expired_max';
    public const REASON_ACCOUNT_DEACTIVATED = 'account_deactivated';
    public const REASON_PASSWORD_RESET      = 'password_reset';
    public const REASON_PASSWORD_CHANGED    = 'password_changed';
    public const REASON_REPLACED            = 'replaced';

    /** Cria a sessão e devolve o TOKEN em claro (para guardar na sessão PHP). Só o hash fica na BD. */
    public function create(int $userId, array $data = []): string
    {
        $token   = bin2hex(random_bytes(32));
        $minutes = max(1, (int) config('security.session.lifetime_minutes', 480));

        $this->db->prepare(
            "INSERT INTO sessions (user_id, token_hash, ip_address, user_agent, expires_at)
             VALUES (:user_id, :hash, :ip, :ua, DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE))"
        )->execute([
            ':user_id' => $userId,
            ':hash'    => self::hash($token),
            ':ip'      => $data['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? null),
            ':ua'      => isset($data['user_agent']) || isset($_SERVER['HTTP_USER_AGENT'])
                ? mb_substr((string) ($data['user_agent'] ?? $_SERVER['HTTP_USER_AGENT']), 0, 255)
                : null,
        ]);

        return $token;
    }

    /**
     * Sessão com o estado calculado (qualquer estado), ou null se o token não existir.
     * Devolve também 'status': valid | revoked | expired_max | expired_idle.
     */
    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $idle = max(1, (int) config('security.session.idle_timeout_minutes', 30));

        $stmt = $this->db->prepare(
            "SELECT s.id, s.user_id, s.created_at, s.last_activity_at, s.expires_at, s.revoked_at, s.revoked_reason,
                    (s.revoked_at IS NOT NULL)                                          AS is_revoked,
                    (s.expires_at <= NOW())                                             AS is_expired_max,
                    (s.last_activity_at <= DATE_SUB(NOW(), INTERVAL {$idle} MINUTE))    AS is_expired_idle
               FROM sessions s
              WHERE s.token_hash = :hash
              LIMIT 1"
        );
        $stmt->execute([':hash' => self::hash($token)]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $row['status'] = match (true) {
            (bool) $row['is_revoked']      => 'revoked',
            (bool) $row['is_expired_max']  => 'expired_max',
            (bool) $row['is_expired_idle'] => 'expired_idle',
            default                        => 'valid',
        };
        unset($row['is_revoked'], $row['is_expired_max'], $row['is_expired_idle']);
        return $row;
    }

    /** Só devolve a sessão se for válida (não revogada, dentro da duração máxima e da inactividade). */
    public function findValid(string $token): ?array
    {
        $session = $this->findByToken($token);
        return ($session && $session['status'] === 'valid') ? $session : null;
    }

    /** Regista actividade (renova a inactividade). Só escreve se passou $throttleSeconds desde a última vez. */
    public function touch(int $id, int $throttleSeconds = 60): void
    {
        $seconds = max(0, $throttleSeconds);
        $this->db->prepare(
            "UPDATE sessions SET last_activity_at = NOW()
              WHERE id = :id AND revoked_at IS NULL
                AND last_activity_at < DATE_SUB(NOW(), INTERVAL {$seconds} SECOND)"
        )->execute([':id' => $id]);
    }

    /** Revoga uma sessão. Devolve true se estava activa e foi revogada agora. */
    public function revoke(int $id, string $reason = self::REASON_LOGOUT): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE sessions SET revoked_at = NOW(), revoked_reason = :reason WHERE id = :id AND revoked_at IS NULL'
        );
        $stmt->execute([':reason' => $reason, ':id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function revokeByToken(string $token, string $reason = self::REASON_LOGOUT): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE sessions SET revoked_at = NOW(), revoked_reason = :reason WHERE token_hash = :hash AND revoked_at IS NULL'
        );
        $stmt->execute([':reason' => $reason, ':hash' => self::hash($token)]);
        return $stmt->rowCount() === 1;
    }

    /** Revoga todas as sessões activas do utilizador (opcionalmente menos uma). Devolve quantas revogou. */
    public function revokeAllForUser(int $userId, string $reason, ?int $exceptSessionId = null): int
    {
        $sql = 'UPDATE sessions SET revoked_at = NOW(), revoked_reason = :reason WHERE user_id = :user_id AND revoked_at IS NULL';
        $params = [':reason' => $reason, ':user_id' => $userId];
        if ($exceptSessionId !== null) {
            $sql .= ' AND id <> :except';
            $params[':except'] = $exceptSessionId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** A sessão está expirada, revogada ou não existe? */
    public function isExpired(int $id): bool
    {
        $idle = max(1, (int) config('security.session.idle_timeout_minutes', 30));
        $stmt = $this->db->prepare(
            "SELECT (revoked_at IS NULL AND expires_at > NOW() AND last_activity_at > DATE_SUB(NOW(), INTERVAL {$idle} MINUTE))
               FROM sessions WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        $valid = $stmt->fetchColumn();
        return $valid === false || !(bool) $valid;
    }

    /** Remove registos antigos (terminados/expirados há mais de $retainDays dias). Devolve quantos. */
    public function purge(int $retainDays = 30): int
    {
        $days = max(1, $retainDays);
        return (int) $this->db->exec(
            "DELETE FROM sessions
              WHERE (revoked_at IS NOT NULL AND revoked_at < DATE_SUB(NOW(), INTERVAL {$days} DAY))
                 OR expires_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)"
        );
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
