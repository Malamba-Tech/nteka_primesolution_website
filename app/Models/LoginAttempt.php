<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Contagem de falhas e bloqueio temporário (RF03, RF04, RN03–RN05).
 * O identificador é o e-mail normalizado e é controlado MESMO que a conta não exista, para que o
 * comportamento do bloqueio seja igual para e-mails registados e desconhecidos (RN13).
 * Limite e duração vêm de config/security.php (DV01, DV02).
 */
final class LoginAttempt extends Model
{
    /**
     * Regista uma falha. Atinge o limite → bloqueia. Se o bloqueio anterior já terminou, a contagem recomeça.
     * Se já estiver bloqueado não incrementa. Devolve: failed_attempts, remaining, locked, locked_until.
     */
    public function recordFailure(string $identifier, ?int $userId = null, ?string $ip = null): array
    {
        $identifier = self::normalize($identifier);
        $max     = max(1, (int) config('security.login.max_attempts', 3));
        $minutes = max(1, (int) config('security.login.lockout_minutes', 15));

        return Database::transaction(function () use ($identifier, $userId, $ip, $max, $minutes): array {
            $this->db->prepare('INSERT IGNORE INTO login_attempts (identifier, user_id) VALUES (:identifier, :user_id)')
                ->execute([':identifier' => $identifier, ':user_id' => $userId]);

            $stmt = $this->db->prepare(
                'SELECT id, failed_attempts, locked_until,
                        (locked_until IS NOT NULL AND locked_until > NOW())  AS is_locked,
                        (locked_until IS NOT NULL AND locked_until <= NOW()) AS lock_expired
                   FROM login_attempts WHERE identifier = :identifier FOR UPDATE'
            );
            $stmt->execute([':identifier' => $identifier]);
            $row = $stmt->fetch();

            if ((bool) $row['is_locked']) {
                return $this->state((int) $row['failed_attempts'], $max, $row['locked_until']);
            }

            $failed = ((bool) $row['lock_expired'] ? 0 : (int) $row['failed_attempts']) + 1;
            $lockSql = $failed >= $max ? "DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE)" : 'NULL';

            $this->db->prepare(
                "UPDATE login_attempts
                    SET failed_attempts = :failed, last_failed_at = NOW(), locked_until = {$lockSql},
                        user_id = COALESCE(:user_id, user_id), ip_address = :ip
                  WHERE id = :id"
            )->execute([':failed' => $failed, ':user_id' => $userId, ':ip' => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? null), ':id' => $row['id']]);

            $lockedUntil = $this->db->prepare('SELECT locked_until FROM login_attempts WHERE id = :id');
            $lockedUntil->execute([':id' => $row['id']]);

            return $this->state($failed, $max, $lockedUntil->fetchColumn() ?: null);
        });
    }

    /** Falhas consecutivas actuais (0 se não há registo ou se o bloqueio anterior já terminou). */
    public function getFailures(string $identifier): int
    {
        $stmt = $this->db->prepare(
            'SELECT IF(locked_until IS NOT NULL AND locked_until <= NOW(), 0, failed_attempts)
               FROM login_attempts WHERE identifier = :identifier'
        );
        $stmt->execute([':identifier' => self::normalize($identifier)]);
        return (int) $stmt->fetchColumn();
    }

    /** Autenticação bem-sucedida: zera a contagem e remove o bloqueio. */
    public function resetFailures(string $identifier): void
    {
        $this->db->prepare(
            'UPDATE login_attempts SET failed_attempts = 0, locked_until = NULL, last_failed_at = NULL WHERE identifier = :identifier'
        )->execute([':identifier' => self::normalize($identifier)]);
    }

    /** Bloqueia o identificador até à data indicada (formato Y-m-d H:i:s). */
    public function lockUntil(string $identifier, string $dateTime): void
    {
        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTime);
        if (!$date || $date->format('Y-m-d H:i:s') !== $dateTime) {
            throw new \InvalidArgumentException('Data inválida: use o formato Y-m-d H:i:s.');
        }

        $identifier = self::normalize($identifier);
        $this->db->prepare('INSERT IGNORE INTO login_attempts (identifier) VALUES (:identifier)')
            ->execute([':identifier' => $identifier]);
        $this->db->prepare('UPDATE login_attempts SET locked_until = :until WHERE identifier = :identifier')
            ->execute([':until' => $dateTime, ':identifier' => $identifier]);
    }

    public function isLocked(string $identifier): bool
    {
        return $this->lockInfo($identifier) !== null;
    }

    /** Dados do bloqueio em curso (locked_until, seconds_remaining) ou null se não está bloqueado. */
    public function lockInfo(string $identifier): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS seconds_remaining
               FROM login_attempts WHERE identifier = :identifier AND locked_until IS NOT NULL AND locked_until > NOW()'
        );
        $stmt->execute([':identifier' => self::normalize($identifier)]);
        $row = $stmt->fetch();
        return $row ? ['locked_until' => $row['locked_until'], 'seconds_remaining' => (int) $row['seconds_remaining']] : null;
    }

    /** Limpa registos antigos sem bloqueio em curso (inclui identificadores desconhecidos). Devolve quantos. */
    public function purgeStale(int $days = 30): int
    {
        $days = max(1, $days);
        return (int) $this->db->exec(
            "DELETE FROM login_attempts
              WHERE updated_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)
                AND (locked_until IS NULL OR locked_until < NOW())"
        );
    }

    /** E-mail normalizado: sem espaços, minúsculas, máx. 190 caracteres. */
    public static function normalize(string $identifier): string
    {
        return mb_substr(mb_strtolower(trim($identifier)), 0, 190);
    }

    private function state(int $failed, int $max, ?string $lockedUntil): array
    {
        return [
            'failed_attempts' => $failed,
            'remaining'       => max(0, $max - $failed),
            'locked'          => $lockedUntil !== null,
            'locked_until'    => $lockedUntil,
        ];
    }
}
