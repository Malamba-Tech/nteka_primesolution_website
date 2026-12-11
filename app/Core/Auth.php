<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticação e autorização.
 * O utilizador é relido da base de dados em cada pedido: se a conta for desactivada
 * ou perder todos os perfis activos, a sessão deixa de ser válida no pedido seguinte
 * (RN05 e invalidação de sessões do RF06).
 */
final class Auth
{
    private const SESSION_KEY = 'auth_user_id';

    private static bool $loaded = false;
    private static ?array $user = null;
    private static ?array $permissions = null;
    private static ?array $roles = null;

    /** Tenta iniciar sessão. Devolve null em caso de sucesso ou a mensagem de erro. */
    public static function attempt(string $email, string $password): ?string
    {
        $db = Database::connection();
        $stmt = $db->prepare('SELECT id, password, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch();

        // Verifica sempre um hash para não revelar, pelo tempo de resposta, se o e-mail existe.
        $hash = $user['password'] ?? self::dummyHash();
        if (!password_verify($password, $hash) || !$user) {
            return 'E-mail ou palavra-passe incorrectos.';
        }
        if ($user['status'] !== 'active') {
            return 'Esta conta está inactiva. Contacte o administrador.';
        }
        if (!self::hasActiveRole((int) $user['id'])) {
            return 'A conta não tem um perfil activo. Contacte o administrador.';
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $db->prepare('UPDATE users SET password = :p WHERE id = :id')
               ->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
        }

        Session::regenerate();
        Csrf::refresh();
        Session::put(self::SESSION_KEY, (int) $user['id']);
        $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);

        self::reset();
        return null;
    }

    /** Utilizador autenticado (sem password) ou null. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = Session::get(self::SESSION_KEY);
        if (!$id) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, phone, status, is_primary_admin, last_login_at, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch() ?: null;

        if (!$user || $user['status'] !== 'active' || !self::hasActiveRole((int) $user['id'])) {
            Session::forget(self::SESSION_KEY);
            Session::flash('warning', 'A sua sessão foi terminada porque a conta já não tem acesso ao painel.');
            return null;
        }

        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    /** Nomes dos perfis activos do utilizador autenticado. */
    public static function roles(): array
    {
        if (self::$roles === null) {
            self::$roles = [];
            if ($id = self::id()) {
                $stmt = Database::connection()->prepare(
                    "SELECT r.name FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id AND r.status = 'active'
                     WHERE ur.user_id = :id ORDER BY r.name"
                );
                $stmt->execute([':id' => $id]);
                self::$roles = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            }
        }
        return self::$roles;
    }

    /** Códigos de permissão (ex.: users.editar) concedidos pelos perfis activos. */
    public static function permissions(): array
    {
        if (self::$permissions === null) {
            self::$permissions = [];
            if ($id = self::id()) {
                $stmt = Database::connection()->prepare(
                    "SELECT DISTINCT p.code FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id AND r.status = 'active'
                     JOIN role_permissions rp ON rp.role_id = r.id
                     JOIN permissions p ON p.id = rp.permission_id
                     WHERE ur.user_id = :id"
                );
                $stmt->execute([':id' => $id]);
                self::$permissions = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            }
        }
        return self::$permissions;
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, self::permissions(), true);
    }

    public static function logout(): void
    {
        Session::clear();
        Csrf::refresh();
        self::reset();
    }

    private static function hasActiveRole(int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id AND r.status = 'active'
             WHERE ur.user_id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    private static function reset(): void
    {
        self::$loaded = false;
        self::$user = self::$permissions = self::$roles = null;
    }

    private static function dummyHash(): string
    {
        static $hash = null;
        return $hash ??= password_hash('dummy-password', PASSWORD_DEFAULT);
    }
}
