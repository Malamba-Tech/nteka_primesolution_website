<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Router: método HTTP + URI → Controller@método.
 *
 * Terceiro argumento ($access):
 *   null        → rota pública
 *   'guest'     → só para quem NÃO tem sessão (ex.: login)
 *   'auth'      → exige sessão, sem permissão específica
 *   'modulo.op' → exige sessão + permissão (ex.: 'users.editar')
 *
 * Segurança por omissão: qualquer rota /admin exige pelo menos sessão,
 * mesmo que o terceiro argumento seja esquecido.
 * Todos os POST são verificados contra CSRF.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, ?string $access = null): void
    {
        $this->add('GET', $path, $handler, $access);
    }

    public function post(string $path, array $handler, ?string $access = null): void
    {
        $this->add('POST', $path, $handler, $access);
    }

    private function add(string $method, string $path, array $handler, ?string $access): void
    {
        $path = '/' . trim($path, '/');
        // {id} e {algoId} aceitam só dígitos; outros parâmetros aceitam qualquer segmento.
        $regex = preg_replace_callback('#\{(\w+)\}#', static function (array $m): string {
            $pattern = ($m[1] === 'id' || str_ends_with($m[1], 'Id')) ? '\d+' : '[^/]+';
            return "(?P<{$m[1]}>{$pattern})";
        }, $path);

        $this->routes[] = [
            'method'  => $method,
            'path'    => $path,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'access'  => $access,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $path = current_path();
        $methodMismatch = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $methodMismatch = true;
                continue;
            }

            $this->authorize($route, $path, $method);

            if ($method === 'POST' && !Csrf::verify($_POST['_csrf'] ?? null)) {
                abort(419);
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[] = ctype_digit($value) ? (int) $value : $value;
                }
            }

            $this->call($route['handler'], $params);
            return;
        }

        abort($methodMismatch ? 405 : 404);
    }

    private function authorize(array $route, string $path, string $method): void
    {
        $access = $route['access'];
        if ($access === null && str_starts_with($path, '/admin')) {
            $access = 'auth';
        }
        if ($access === null) {
            return;
        }

        if ($access === 'guest') {
            if (Auth::check()) {
                redirect('/admin');
            }
            return;
        }

        if (!Auth::check()) {
            if ($method === 'GET') {
                Session::put('intended', $path);
            }
            Session::flash('info', 'Inicie sessão para continuar.');
            redirect('/login');
        }

        if ($access !== 'auth' && !Auth::can($access)) {
            abort(403);
        }
    }

    private function call(array $handler, array $params): void
    {
        [$class, $method] = $handler;

        if (!class_exists($class)) {
            throw new RuntimeException("Controller {$class} não encontrado.");
        }
        $controller = new $class();
        if (!method_exists($controller, $method)) {
            throw new RuntimeException("Método {$class}::{$method}() não encontrado.");
        }

        $controller->{$method}(...$params);
    }
}
