<?php
declare(strict_types=1);

namespace App\Core;

/** Política de palavras-passe (DV09, RN09). Valores em config/security.php → 'password'. */
final class PasswordPolicy
{
    /** O bcrypt ignora tudo o que passa de 72 bytes; recusamos em vez de truncar em silêncio. */
    private const MAX_BYTES = 72;

    /** Devolve a mensagem de erro ou null se a palavra-passe cumpre a política. */
    public static function validate(string $password): ?string
    {
        $min = max(1, (int) config('security.password.min_length', 8));

        if (mb_strlen($password) < $min) {
            return "A palavra-passe deve ter pelo menos {$min} caracteres.";
        }
        if (strlen($password) > self::MAX_BYTES) {
            return 'A palavra-passe é demasiado longa (máximo de ' . self::MAX_BYTES . ' caracteres).';
        }
        if (config('security.password.require_letter', true) && !preg_match('/\p{L}/u', $password)) {
            return 'A palavra-passe deve incluir pelo menos uma letra.';
        }
        if (config('security.password.require_digit', true) && !preg_match('/\d/', $password)) {
            return 'A palavra-passe deve incluir pelo menos um algarismo.';
        }
        return null;
    }

    /** Texto de ajuda para os formulários. */
    public static function hint(): string
    {
        $min = max(1, (int) config('security.password.min_length', 8));
        $parts = [];
        if (config('security.password.require_letter', true)) { $parts[] = 'letras'; }
        if (config('security.password.require_digit', true))  { $parts[] = 'números'; }

        return "Mínimo de {$min} caracteres" . ($parts ? ', com ' . implode(' e ', $parts) : '') . '.';
    }

    /** A nova palavra-passe não pode ser igual à actual. */
    public static function isReuseOfCurrent(string $newPassword, ?string $currentHash): bool
    {
        return (bool) config('security.password.forbid_reuse_of_current', true)
            && $currentHash !== null
            && password_verify($newPassword, $currentHash);
    }
}
