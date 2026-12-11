<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

/** Lê configuração: config('app.name'), config('database') */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    [$file, $item] = array_pad(explode('.', $key, 2), 2, null);
    if (!array_key_exists($file, $cache)) {
        $path = BASE_PATH . "/config/{$file}.php";
        $cache[$file] = is_file($path) ? require $path : [];
    }
    return $item === null ? $cache[$file] : ($cache[$file][$item] ?? $default);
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
    /** Verdadeiro se o URL actual coincide com $path (exacto) ou começa por ele. */
    function is_active(string $path, bool $prefix = true): bool
    {
        $current = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
        $target  = rtrim(parse_url(url($path), PHP_URL_PATH), '/') ?: '/';
        return $prefix ? str_starts_with($current, $target) : $current === $target;
    }
}
/** Formata datas da base de dados para dd/mm/aaaa hh:mm */
function format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
{
    return $value ? date($format, strtotime($value)) : '—';
}
