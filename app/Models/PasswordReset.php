<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Recuperação de palavra-passe (RF07, RF08, RN08).
 * O token enviado por e-mail nunca é guardado: só o hash SHA-256. Validade limitada e uso único.
 *
 * Para redefinir, o Controller junta consume() + User::updatePassword() (+ revogar sessões)
 * dentro de uma só Database::transaction().
 */
final class PasswordReset extends Model
{
    /**
     * Cria um pedido para o utilizador e devolve o TOKEN em claro (para o e-mail).
     * Os pedidos anteriores ainda pendentes ficam inválidos: só a ligação mais recente funciona.
     */
    public function createForUser(int $userId, ?string $ip = null): string
    {
        $token   = bin2hex(random_bytes(32));
        $minutes = max(1, (int) config('security.password_reset.token_minutes', 60));

        $this->db->prepare(
            'UPDATE password_resets SET expires_at = NOW() WHERE user_id = :user_id AND used_at IS NULL AND expires_at > NOW()'
        )->execute([':user_id' => $userId]);

        $this->db->prepare(
            "INSERT INTO password_resets (user_id, token_hash, expires_at, ip_address)
             VALUES (:user_id, :hash, DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE), :ip)"
        )->execute([
            ':user_id' => $userId,
            ':hash'    => self::hash($token),
            ':ip'      => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? null),
        ]);

        return $token;
    }

    /** Pedidos criados nos últimos $minutes (para limitar o envio de e-mails por conta). */
    public function countRecent(int $userId, int $minutes): int
    {
        $minutes = max(1, $minutes);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM password_resets WHERE user_id = :user_id AND created_at > DATE_SUB(NOW(), INTERVAL {$minutes} MINUTE)"
        );
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Token válido (existe, não usado, não expirado) com os dados da conta.
     * Devolve: id, user_id, expires_at, email, name, status. Ou null.
     */
    public function findValidToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT pr.id, pr.user_id, pr.expires_at, u.email, u.name, u.status
               FROM password_resets pr
               JOIN users u ON u.id = pr.user_id
              WHERE pr.token_hash = :hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
              LIMIT 1'
        );
        $stmt->execute([':hash' => self::hash($token)]);
        return $stmt->fetch() ?: null;
    }

    /** Marca como usado. Atómico: só devolve true para UM pedido, mesmo com pedidos simultâneos. */
    public function markAsUsed(int $tokenId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE password_resets SET used_at = NOW() WHERE id = :id AND used_at IS NULL AND expires_at > NOW()'
        );
        $stmt->execute([':id' => $tokenId]);
        return $stmt->rowCount() === 1;
    }

    /** Valida e gasta o token de uma só vez. Devolve os dados do pedido ou null (inválido, expirado ou já usado). */
    public function consume(string $token): ?array
    {
        $row = $this->findValidToken($token);
        return ($row && $this->markAsUsed((int) $row['id'])) ? $row : null;
    }

    /** Remove pedidos expirados ou usados há mais de $retainDays dias. Devolve quantos. */
    public function deleteExpired(int $retainDays = 7): int
    {
        $days = max(1, $retainDays);
        return (int) $this->db->exec(
            "DELETE FROM password_resets
              WHERE expires_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)
                 OR used_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)"
        );
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
