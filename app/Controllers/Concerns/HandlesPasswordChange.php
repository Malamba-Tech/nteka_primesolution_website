<?php
declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PasswordPolicy;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Session as SessionModel;
use App\Models\User;

/**
 * Alteração da palavra-passe pelo utilizador autenticado (RF09, RN09, RN12).
 * Usado pelo AuthController. As rotas são protegidas ('auth').
 */
trait HandlesPasswordChange
{
    /** GET /account/change-password */
    public function showChangePassword(): void
    {
        $this->view('auth/change-password', [
            'title'       => 'Alterar palavra-passe',
            'breadcrumbs' => ['Conta' => null, 'Alterar palavra-passe' => null],
            'hint'        => PasswordPolicy::hint(),
        ]);
    }

    /** POST /account/change-password */
    public function changePassword(): void
    {
        $user    = Auth::user();
        $userId  = (int) $user['id'];
        $email   = (string) $user['email'];
        $path    = '/account/change-password';

        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $users    = new User();
        $attempts = new LoginAttempt();
        $audit    = new AuditLog();

        // Quem já está bloqueado por falhas não pode continuar a tentar adivinhar a palavra-passe actual.
        if ($lock = $attempts->lockInfo($email)) {
            $audit->record($userId, AuditLog::PASSWORD_CHANGE_FAILED, 'Alteração recusada: conta com bloqueio temporário', [
                'reason' => 'locked', 'seconds_remaining' => $lock['seconds_remaining'],
            ]);
            $this->redirect($path, 'error', $this->changeLockedMessage((int) ceil($lock['seconds_remaining'] / 60)));
        }

        $errors = [];
        if ($current === '') { $errors['current_password'] = 'Indique a palavra-passe actual.'; }
        if ($new === '')     { $errors['password'] = 'Indique a nova palavra-passe.'; }
        if ($confirm === '') { $errors['password_confirmation'] = 'Confirme a nova palavra-passe.'; }
        if ($errors) {
            $this->withErrors($path, $errors);
        }

        // 1) Confirmar a credencial actual (RF09). Falhas contam para o bloqueio (DV01), como no login.
        $hash = $users->getPasswordHash($userId);
        if ($hash === null || !password_verify($current, $hash)) {
            $state = $attempts->recordFailure($email, $userId);
            $audit->record($userId, AuditLog::PASSWORD_CHANGE_FAILED, 'Palavra-passe actual incorrecta', [
                'reason' => 'wrong_current_password', 'failed_attempts' => $state['failed_attempts'],
            ]);

            if ($state['locked']) {
                $audit->record($userId, AuditLog::ACCOUNT_LOCKED, 'Bloqueio temporário aplicado (alteração de palavra-passe)', [
                    'locked_until' => $state['locked_until'],
                ]);
                Auth::logout();     // sessão terminada: pode estar nas mãos de outra pessoa
                $this->redirect('/login', 'error', $this->changeLockedMessage((int) config('security.login.lockout_minutes', 15)) . ' Por segurança, a sessão foi terminada.');
            }
            $this->withErrors($path, ['current_password' => 'A palavra-passe actual está incorrecta.']);
        }

        // 2) Validar a nova (RN09).
        if ($message = PasswordPolicy::validate($new)) {
            $errors['password'] = $message;
        } elseif ($new !== $confirm) {
            $errors['password_confirmation'] = 'A confirmação não coincide com a nova palavra-passe.';
        } elseif (PasswordPolicy::isReuseOfCurrent($new, $hash)) {
            $errors['password'] = 'A nova palavra-passe tem de ser diferente da actual.';
        }
        if ($errors) {
            $this->withErrors($path, $errors);
        }

        // 3) Guardar, terminar as outras sessões e registar.
        $revokeOthers = (bool) config('security.password_change.revoke_other_sessions', true);
        $revoked = Database::transaction(function () use ($users, $attempts, $audit, $userId, $email, $new, $revokeOthers): int {
            $users->updatePassword($userId, password_hash($new, PASSWORD_DEFAULT));
            $revoked = $revokeOthers
                ? (new SessionModel())->revokeAllForUser($userId, SessionModel::REASON_PASSWORD_CHANGED, Auth::sessionId())
                : 0;
            $attempts->resetFailures($email);
            $audit->record($userId, AuditLog::PASSWORD_CHANGED, 'Palavra-passe alterada pelo utilizador', ['sessions_revoked' => $revoked]);
            return $revoked;
        });

        Session::regenerate();

        $this->redirect('/admin', 'success', 'Palavra-passe alterada com sucesso.'
            . ($revoked > 0 ? " Terminámos {$revoked} outra(s) sessão(ões) aberta(s) com esta conta." : ''));
    }

    private function changeLockedMessage(int $minutes): string
    {
        $minutes = max(1, $minutes);
        return "Demasiadas tentativas falhadas. Tente novamente dentro de {$minutes} " . ($minutes === 1 ? 'minuto' : 'minutos') . '.';
    }
}
