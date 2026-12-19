<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Controllers\Concerns\HandlesPasswordRecovery;
use App\Controllers\Concerns\HandlesPasswordChange;

final class AuthController extends Controller
{
    // Incorporação dos Traits
    use HandlesPasswordRecovery;
    use HandlesPasswordChange;

    public function showLogin(): void
    {
        $this->view(
            'auth/login',
            ['title' => 'Iniciar sessão'],
            'layouts/auth'
        );
    }

    public function login(): void
    {
        $data = [
            'email'    => mb_strtolower((string) $this->input('email', '')),
            'password' => (string) ($_POST['password'] ?? ''),
        ];

        $errors = $this->validate($data, [
            'email'    => 'required|email|max:190',
            'password' => 'required',
        ], [
            'email'    => 'e-mail',
            'password' => 'palavra-passe',
        ]);

        if ($errors) {
            $this->withErrors('/login', $errors, $data);
        }

        $error = Auth::attempt($data['email'], $data['password']);

        if ($error !== null) {
            $this->withErrors('/login', ['login' => $error], $data);
        }

        $intended = (string) Session::pull('intended', '/admin');

        if (!str_starts_with($intended, '/') || str_starts_with($intended, '//')) {
            $intended = '/admin';
        }

        $this->redirect($intended);
    }

    public function logout(): void
    {
        Auth::logout();

        $this->redirect('/login', 'success', 'Sessão terminada.');
    }
}
