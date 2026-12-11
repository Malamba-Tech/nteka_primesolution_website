<?php
declare(strict_types=1);

namespace App\Core;

/** Controller base: Views, redirecionamentos, input e validação. */
abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'layouts/admin'): void
    {
        View::render($view, $data, $layout);
    }

    /** Redirecciona com mensagem opcional (success, error, warning, info). */
    protected function redirect(string $path, ?string $type = null, ?string $message = null): never
    {
        if ($type !== null && $message !== null) {
            Session::flash($type, $message);
        }
        redirect($path);
    }

    /** Volta ao formulário com erros e dados preenchidos (nunca devolve palavras-passe). */
    protected function withErrors(string $path, array $errors, array $input = []): never
    {
        unset($input['password'], $input['password_confirmation'], $input['_csrf']);
        Session::flash('errors', $errors);
        Session::flash('old', $input);
        redirect($path);
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /** Apenas os campos indicados do pedido (evita mass assignment). */
    protected function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $this->input($key);
        }
        return $data;
    }

    protected function validate(array $data, array $rules, array $labels = []): array
    {
        return Validator::make($data, $rules, $labels);
    }

    /** Verificação extra dentro do Controller (o Router já verifica a permissão da rota). */
    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            abort(403);
        }
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }
}
