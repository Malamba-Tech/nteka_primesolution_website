<?php
/**
 * Rotas gerais: autenticação e painel.
 * As rotas do Módulo 01 estão em routes/admin.php.
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\SiteController;

/** @var \App\Core\Router $router */


$router->get('/', [SiteController::class, 'home'], null);   // null = pública
$router->get('/login',   [AuthController::class, 'showLogin'], 'guest');
$router->post('/login',  [AuthController::class, 'login'],     'guest');
$router->post('/logout', [AuthController::class, 'logout'],    'auth');
$router->get('/admin',   [DashboardController::class, 'index'], 'auth');
$router->get('/forgot-password',          [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password',         [AuthController::class, 'sendResetLink']);
$router->get('/reset-password/{token}',   [AuthController::class, 'showResetPassword']);
$router->post('/reset-password',          [AuthController::class, 'resetPassword']);
$router->get('/account/change-password',  [AuthController::class, 'showChangePassword'], 'auth');
$router->post('/account/change-password', [AuthController::class, 'changePassword'],     'auth');