<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\PasswordReset;
use App\Models\Session as SessionModel;
use App\Models\User;

/**
 * Autenticação e autorização (Módulos 01 e 02).
 *
 * A sessão PHP guarda apenas um token aleatório; a sessão "real" vive na tabela `sessions`
 * (só o hash do token). Em cada pedido o Auth confirma que a sessão não foi revogada nem expirou
 * (inactividade e duração máxima) e que a conta continua activa com pelo menos um perfil activo.
 * Por isso desactivar uma conta ou revogar uma sessão tem efeito no pedido seguinte (RN02, RN11, DV08).
 *
 * API usada pelo resto da aplicação (inalterada): attempt, user, check, id, roles, permissions, can, logout.
 */
final class Auth
{
    private const TOKEN_KEY  = 'auth_token';
    private const LEGACY_KEY = 'auth_user_id'; // chave do Módulo 01 (sessão sem tabela); já não dá acesso

    private static bool $loaded = false;
    private static ?array $user = null;
    private static ?int $sessionId = null;
    private static ?array $permissions = null;
    private static ?array $roles = null;

    /**
     * Tenta iniciar sessão. Devolve null em caso de sucesso ou a mensagem de erro a mostrar.
     * As mensagens nunca revelam se o e-mail está registado (RN13).
     */
    public static function attempt(string $email, string $password): ?string
    {
        $identifier = LoginAttempt::normalize($email);
        $users      = new User();
        $attempts   = new LoginAttempt();
        $audit      = new AuditLog();

        $user   = $users->findForAuthentication($identifier);
        $userId = $user ? (int) $user['id'] : null;

        // RN03: conta bloqueada não inicia sessão, nem com a palavra-passe certa.
        if ($lock = $attempts->lockInfo($identifier)) {
            $audit->record($userId, AuditLog::LOGIN_BLOCKED, 'Tentativa de acesso durante o bloqueio temporário', [
                'identifier' => $identifier, 'seconds_remaining' => $lock['seconds_remaining'],
            ]);
            return self::lockedMessage((int) ceil($lock['seconds_remaining'] / 60));
        }

        // Verifica sempre um hash (mesmo sem conta) para não revelar a existência do e-mail pelo tempo de resposta.
        $valid = password_verify($password, $user['password'] ?? self::dummyHash()) && $user !== null;

        if (!$valid) {
            $state = $attempts->recordFailure($identifier, $userId);
            $audit->record($userId, AuditLog::LOGIN_FAILED, 'Credenciais inválidas', [
                'identifier' => $identifier, 'failed_attempts' => $state['failed_attempts'],
            ]);
            if ($state['locked']) {
                $audit->record($userId, AuditLog::ACCOUNT_LOCKED, 'Bloqueio temporário aplicado', [
                    'identifier' => $identifier, 'locked_until' => $state['locked_until'],
                ]);
                return self::lockedMessage((int) config('security.login.lockout_minutes', 15));
            }
            return 'E-mail ou palavra-passe incorrectos.';
        }

        // Credenciais certas: valida o estado da conta (RN02, RN06) antes de criar a sessão.
        if ($user['status'] !== 'active') {
            $audit->record($userId, AuditLog::LOGIN_FAILED, 'Conta inactiva', ['identifier' => $identifier, 'reason' => 'inactive']);
            return 'Esta conta está inactiva. Contacte o administrador.';
        }
        if (!self::hasActiveRole($userId)) {
            $audit->record($userId, AuditLog::LOGIN_FAILED, 'Conta sem perfil activo', ['identifier' => $identifier, 'reason' => 'no_active_role']);
            return 'A conta não tem um perfil activo. Contacte o administrador.';
        }

        $attempts->resetFailures($identifier);

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        }

        $sessions = new SessionModel();
        if (!config('security.session.allow_concurrent', true)) { // DV06
            $sessions->revokeAllForUser($userId, SessionModel::REASON_REPLACED);
        }

        Session::regenerate();      // contra fixação de sessão
        Csrf::refresh();
        Session::forget(self::LEGACY_KEY);
        Session::put(self::TOKEN_KEY, $sessions->create($userId));

        $users->updateLastLogin($userId);
        $audit->record($userId, AuditLog::LOGIN_SUCCESS, 'Início de sessão', ['identifier' => $identifier]);

        self::reset();
        self::housekeeping();
        return null;
    }

    /** Utilizador autenticado (sem password) ou null. Valida a sessão a cada pedido. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        if (Session::get(self::LEGACY_KEY) !== null) {
            Session::forget(self::LEGACY_KEY);
        }

        $token = Session::get(self::TOKEN_KEY);
        if (!is_string($token) || $token === '') {
            return null;
        }

        $sessions = new SessionModel();
        $row = $sessions->findByToken($token);

        if ($row === null) {            // token desconhecido: nunca existiu ou foi apagado
            Session::forget(self::TOKEN_KEY);
            return null;
        }
        if ($row['status'] !== 'valid') { // revogada ou expirada (RN11)
            self::endInvalidSession($sessions, $row);
            return null;
        }

        $user = (new User())->findById((int) $row['user_id']);
        if (!$user || $user['status'] !== 'active' || !self::hasActiveRole((int) $user['id'])) {
            $sessions->revoke((int) $row['id'], SessionModel::REASON_ACCOUNT_DEACTIVATED);
            (new AuditLog())->record((int) $row['user_id'], AuditLog::SESSION_REVOKED, 'Sessão terminada: conta sem acesso ao painel', [
                'reason' => SessionModel::REASON_ACCOUNT_DEACTIVATED,
            ]);
            Session::forget(self::TOKEN_KEY);
            Session::flash('warning', 'A sua sessão foi terminada porque a conta já não tem acesso ao painel.');
            return null;
        }

        $sessions->touch((int) $row['id']); // renova a inactividade (com throttle)
        self::$sessionId = (int) $row['id'];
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

    /** ID da sessão actual na tabela `sessions` (útil para "terminar as outras sessões"). */
    public static function sessionId(): ?int
    {
        self::user();
        return self::$sessionId;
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

    /** Termina a sessão: revoga-a na base de dados (RN07), regista o evento e limpa a sessão PHP. */
    public static function logout(): void
    {
        $userId = self::id();
        $token  = Session::get(self::TOKEN_KEY);

        if (is_string($token)) {
            (new SessionModel())->revokeByToken($token, SessionModel::REASON_LOGOUT);
        }
        if ($userId !== null) {
            (new AuditLog())->record($userId, AuditLog::LOGOUT, 'Sessão terminada pelo utilizador');
        }

        Session::clear();
        Csrf::refresh();
        self::reset();
    }

    // ------------------------------------------------------------------ Internos

    /** Sessão revogada ou expirada: regista o motivo, limpa a sessão PHP e avisa o utilizador. */
    private static function endInvalidSession(SessionModel $sessions, array $row): void
    {
        if (in_array($row['status'], ['expired_idle', 'expired_max'], true)) {
            $sessions->revoke((int) $row['id'], $row['status']);
            (new AuditLog())->record((int) $row['user_id'], AuditLog::SESSION_EXPIRED,
                $row['status'] === 'expired_idle' ? 'Sessão expirada por inactividade' : 'Sessão expirada: duração máxima atingida',
                ['reason' => $row['status']]
            );
            Session::flash('warning', $row['status'] === 'expired_idle'
                ? 'A sua sessão expirou por inactividade. Inicie sessão novamente.'
                : 'A sua sessão expirou. Inicie sessão novamente.');
        } else {
            Session::flash('warning', 'A sua sessão foi terminada. Inicie sessão novamente.');
        }
        Session::forget(self::TOKEN_KEY);
    }

    private static function lockedMessage(int $minutes): string
    {
        $minutes = max(1, $minutes);
        return "Demasiadas tentativas falhadas. Por segurança, o acesso está bloqueado durante {$minutes} "
            . ($minutes === 1 ? 'minuto' : 'minutos') . '. Tente novamente mais tarde.';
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

    /** Limpeza ocasional (≈ 1 em 50 logins) de sessões, pedidos de recuperação e tentativas antigas. */
    private static function housekeeping(): void
    {
        if (random_int(1, 50) !== 1) {
            return;
        }
        try {
            (new SessionModel())->purge(30);
            (new PasswordReset())->deleteExpired(7);
            (new LoginAttempt())->purgeStale(30);
        } catch (\Throwable $e) {
            error_log('Auth::housekeeping falhou: ' . $e->getMessage());
        }
    }

    private static function reset(): void
    {
        self::$loaded = false;
        self::$user = self::$permissions = self::$roles = null;
        self::$sessionId = null;
    }

    private static function dummyHash(): string
    {
        static $hash = null;
        return $hash ??= password_hash('dummy-password', PASSWORD_DEFAULT);
    }
}
