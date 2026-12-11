<?php
declare(strict_types=1);

/**
 * Front controller: todos os pedidos passam por aqui.
 */
require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Router;
use App\Core\Session;

Session::start();

$router = new Router();
require BASE_PATH . '/routes/web.php';
require BASE_PATH . '/routes/admin.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log((string) $e);
    if (config('app.debug')) {
        http_response_code(500);
        echo '<pre style="padding:1rem;white-space:pre-wrap">' . e((string) $e) . '</pre>';
        exit;
    }
    abort(500);
}
