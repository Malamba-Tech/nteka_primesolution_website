<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

/**
 * Lê configuração: config('app.name'), config('database'), e chaves aninhadas
 * como config('security.login.max_attempts'). Devolve $default se a chave não existir.
 */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];

    $segments = explode('.', $key);
    $file = array_shift($segments);

    if (!array_key_exists($file, $cache)) {
        $path = BASE_PATH . "/config/{$file}.php";
        $cache[$file] = is_file($path) ? require $path : [];
    }

    $value = $cache[$file];
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value ?? $default;
}

/** Escapa texto para HTML (usar sempre nas Views). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interna respeitando a subpasta configurada. */
function url(string $path = '/'): string
{
    return rtrim((string) config('app.base_path', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Caminho do pedido actual, sem subpasta nem query string. Ex.: /admin/users */
function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim((string) config('app.base_path', ''), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim(rawurldecode($path), '/');
}


/** Classe "active" para o menu. */
function active(string $prefix, bool $exact = false): string
{
    $path = current_path();
    $match = $exact ? $path === $prefix : ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/'));
    return $match ? 'active' : '';
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function abort(int $code, string $message = ''): never
{
    $defaults = [
        403 => 'Não tem permissão para aceder a esta página.',
        404 => 'A página pedida não existe.',
        405 => 'Este endereço não aceita o método utilizado.',
        419 => 'A sessão expirou. Actualize a página e tente novamente.',
        500 => 'Ocorreu um erro interno. Tente novamente mais tarde.',
    ];
    http_response_code($code);
    echo View::partial('errors/error', [
        'code'    => $code,
        'message' => $message !== '' ? $message : ($defaults[$code] ?? 'Ocorreu um erro.'),
    ]);
    exit;
}

function csrf_field(): string
{
    return Csrf::field();
}

/** Valor anterior de um campo após erro de validação. */
function old(string $key, mixed $default = ''): mixed
{
    $old = Session::flashed('old', []);
    return $old[$key] ?? $default;
}

/** Mensagem de erro de validação de um campo (ou null). */
function error(string $field): ?string
{
    $errors = Session::flashed('errors', []);
    return $errors[$field] ?? null;
}

/** Classe Bootstrap para campo inválido. */
function invalid(string $field): string
{
    return error($field) !== null ? 'is-invalid' : '';
}

function auth_user(): ?array
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}
if (!function_exists('is_active')) {
    /**
     * Verifica se o URL actual corresponde ao caminho dado.
     *
     * @param string $path    Caminho, ex.: '/admin/users'
     * @param bool   $prefix  true  = activo também em subrotas (/admin/users/5/edit)
     *                        false = só quando o caminho for exactamente igual
     */
    function is_active(string $path, bool $prefix = true): bool
    {
        $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        // Se a app estiver numa subpasta (ex.: /nteka-prime/public), remove-a
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        if ($base !== '' && str_starts_with($current, $base)) {
            $current = substr($current, strlen($base)) ?: '/';
        }

        $current = rtrim($current, '/') ?: '/';
        $path    = rtrim($path, '/') ?: '/';

        if (!$prefix) {
            return $current === $path;
        }

        return $current === $path || str_starts_with($current, $path . '/');
    }
}

/** Formata datas da base de dados para dd/mm/aaaa hh:mm */
function format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
{
    return $value ? date($format, strtotime($value)) : '—';
}
