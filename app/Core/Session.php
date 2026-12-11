<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sessão e mensagens flash.
 * Flash: gravado num pedido, disponível apenas no pedido seguinte (padrão POST → redirect → GET).
 */
final class Session
{
    private static array $flashNow = [];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name((string) config('app.session_name', 'app_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        self::$flashNow = $_SESSION['_flash'] ?? [];
        $_SESSION['_flash'] = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Guarda para o próximo pedido. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Lê o que foi guardado no pedido anterior. */
    public static function flashed(string $key, mixed $default = null): mixed
    {
        return self::$flashNow[$key] ?? $default;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Limpa a sessão (logout) mantendo as mensagens flash pendentes. */
    public static function clear(): void
    {
        $flash = $_SESSION['_flash'] ?? [];
        $_SESSION = ['_flash' => $flash];
        self::regenerate();
    }
}
