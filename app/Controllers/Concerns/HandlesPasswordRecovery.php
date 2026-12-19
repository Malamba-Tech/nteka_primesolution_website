<?php
declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Core\Database;
use App\Core\Mailer;
use App\Core\PasswordPolicy;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\PasswordReset;
use App\Models\Session as SessionModel;
use App\Models\User;
use DomainException;

/**
 * Recuperação e redefinição de palavra-passe (RF07, RF08). Usado pelo AuthController.
 * O pedido responde sempre o mesmo, exista ou não a conta (RN13), e o trabalho (BD + e-mail)
 * faz-se DEPOIS de responder, para o tempo de resposta também não revelar nada.
 */
trait HandlesPasswordRecovery
{
    /** GET /forgot-password */
    public function showForgotPassword(): void
    {
        $this->view('auth/forgot-password', ['title' => 'Recuperar palavra-passe'], 'layouts/auth');
    }

    /** POST /forgot-password */
    public function sendResetLink(): void
    {
        $email  = mb_strtolower((string) $this->input('email', ''));
        $errors = $this->validate(['email' => $email], ['email' => 'required|email|max:190'], ['email' => 'e-mail']);
        if ($errors) {
            $this->withErrors('/forgot-password', $errors, ['email' => $email]);
        }

        Session::flash('success', 'Se o e-mail estiver registado, enviámos as instruções para definir uma nova palavra-passe. Verifique também a pasta de spam.');
        $this->respondAndContinue('/forgot-password');

        $this->processResetRequest($email);
    }

    /** GET /reset-password/{token} */
    public function showResetPassword(string|int $token): void
    {
        $token = (string) $token;
        // O token está no URL: impedir que vá no Referer para outros sites (CDN) e que fique em cache.
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');

        $row = (new PasswordReset())->findValidToken($token);
        if (!$row || $row['status'] !== 'active') {
            $this->redirect('/forgot-password', 'error', 'Esta ligação é inválida, expirou ou já foi utilizada. Peça uma nova.');
        }

        $this->view('auth/reset-password', [
            'title' => 'Nova palavra-passe',
            'token' => $token,
            'hint'  => PasswordPolicy::hint(),
        ], 'layouts/auth');
    }

    /** POST /reset-password */
    public function resetPassword(): void
    {
        $token    = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirmation'] ?? '');
        $invalid  = 'Esta ligação é inválida, expirou ou já foi utilizada. Peça uma nova.';

        $resets = new PasswordReset();
        $audit  = new AuditLog();
        $users  = new User();

        $row = $resets->findValidToken($token);
        if (!$row || $row['status'] !== 'active') {
            $audit->record(null, AuditLog::PASSWORD_RESET_FAILED, 'Redefinição com ligação inválida, expirada ou já utilizada', ['reason' => 'invalid_token']);
            $this->redirect('/forgot-password', 'error', $invalid);
        }

        $userId = (int) $row['user_id'];
        $back   = "/reset-password/{$token}";

        // Valida a palavra-passe ANTES de gastar o token: um erro de preenchimento não o queima.
        $errors = [];
        if ($message = PasswordPolicy::validate($password)) {
            $errors['password'] = $message;
        } elseif ($password !== $confirm) {
            $errors['password_confirmation'] = 'A confirmação não coincide com a nova palavra-passe.';
        } elseif (PasswordPolicy::isReuseOfCurrent($password, $users->getPasswordHash($userId))) {
            $errors['password'] = 'A nova palavra-passe tem de ser diferente da actual.';
        }
        if ($errors) {
            $this->withErrors($back, $errors);
        }

        try {
            Database::transaction(function () use ($resets, $users, $audit, $token, $userId, $row, $password): void {
                if (!$resets->consume($token)) {           // atómico: só um pedido consegue gastar o token
                    throw new DomainException('token');
                }
                $users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));

                $revoked = config('security.password_reset.revoke_sessions', true)   // DV07
                    ? (new SessionModel())->revokeAllForUser($userId, SessionModel::REASON_PASSWORD_RESET)
                    : 0;
                (new LoginAttempt())->resetFailures((string) $row['email']);          // quem provou ter o e-mail deixa de estar bloqueado

                $audit->record($userId, AuditLog::PASSWORD_RESET_COMPLETED, 'Palavra-passe redefinida por ligação de recuperação', [
                    'sessions_revoked' => $revoked,
                ]);
            });
        } catch (DomainException) {
            $audit->record($userId, AuditLog::PASSWORD_RESET_FAILED, 'Ligação gasta por outro pedido em simultâneo', ['reason' => 'token_already_used']);
            $this->redirect('/forgot-password', 'error', $invalid);
        }

        $this->redirect('/login', 'success', 'Palavra-passe redefinida com sucesso. Já pode iniciar sessão.');
    }

    // ------------------------------------------------------------------ Internos

    /** Fecha a resposta (redirect) já, e deixa o PHP a trabalhar em segundo plano. */
    private function respondAndContinue(string $path): void
    {
        ignore_user_abort(true);
        set_time_limit(60);
        session_write_close();             // guarda a mensagem flash e liberta a sessão

        if (headers_sent()) {
            return;
        }
        http_response_code(302);
        header('Location: ' . url($path));
        header('Content-Length: 0');
        header('Connection: close');

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
            return;
        }
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    private function processResetRequest(string $email): void
    {
        $audit = new AuditLog();
        $context = ['identifier' => $email];

        try {
            $users = new User();
            $user  = $users->findByEmail($email);

            if (!$user) {
                $audit->record(null, AuditLog::PASSWORD_RESET_REQUESTED, 'Pedido de recuperação: e-mail não registado', $context + ['sent' => false]);
                return;
            }

            $userId = (int) $user['id'];
            if ($users->getStatus($userId) !== 'active') {
                $audit->record($userId, AuditLog::PASSWORD_RESET_REQUESTED, 'Pedido de recuperação: conta inactiva', $context + ['sent' => false, 'reason' => 'inactive']);
                return;
            }

            $resets = new PasswordReset();
            if ($resets->countRecent($userId, 60) >= 3) {      // evita encher a caixa de correio da vítima
                $audit->record($userId, AuditLog::PASSWORD_RESET_REQUESTED, 'Pedido de recuperação limitado (demasiados pedidos)', $context + ['sent' => false, 'reason' => 'throttled']);
                return;
            }

            $token   = $resets->createForUser($userId);
            $minutes = (int) config('security.password_reset.token_minutes', 60);
            $data    = ['name' => (string) $user['name'], 'link' => Url::absolute('/reset-password/' . $token), 'minutes' => $minutes];

            $sent = Mailer::send(
                (string) $user['email'],
                (string) $user['name'],
                "Recuperação de palavra-passe — " . config('app.name'),
                View::partial('emails/password_reset', $data),
                View::partial('emails/password_reset_text', $data)
            );

            $audit->record($userId, AuditLog::PASSWORD_RESET_REQUESTED, 'Pedido de recuperação de palavra-passe', $context + ['sent' => $sent]);
        } catch (\Throwable $e) {
            error_log('Recuperação de palavra-passe: ' . $e->getMessage());   // o utilizador já recebeu a resposta genérica
        }
    }
}
