<?php
/** Rotas gerais e Módulo 03 - Gestão Institucional. */
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\SiteController;
use App\Controllers\InstitutionalController;
use App\Controllers\TeamMemberController;
/** @var \\App\\Core\\Router $router */
$router->get('/', [SiteController::class, 'home'], null);
$router->get('/login', [AuthController::class, 'showLogin'], 'guest');
$router->post('/login', [AuthController::class, 'login'], 'guest');
$router->post('/logout', [AuthController::class, 'logout'], 'auth');
$router->get('/admin', [DashboardController::class, 'index'], 'auth');

// A página Sobre é pública e passa a consumir os dados publicados do M03.
$router->get('/sobre', [InstitutionalController::class, 'show'], null);
$router->get('/sobre/institucional', [InstitutionalController::class, 'show'], null);

$router->get('/admin/institutional', [InstitutionalController::class, 'index'], 'institutional.consultar');
$router->get('/admin/institutional/edit', [InstitutionalController::class, 'edit'], 'institutional.editar');
$router->post('/admin/institutional', [InstitutionalController::class, 'update'], 'institutional.editar');
$router->post('/admin/institutional/publish', [InstitutionalController::class, 'publish'], 'institutional.publicar');
$router->post('/admin/institutional/unpublish', [InstitutionalController::class, 'unpublish'], 'institutional.publicar');

$router->get('/admin/team', [TeamMemberController::class, 'index'], 'team.consultar');
$router->get('/admin/team/create', [TeamMemberController::class, 'create'], 'team.criar');
$router->post('/admin/team', [TeamMemberController::class, 'store'], 'team.criar');
$router->post('/admin/team/reorder', [TeamMemberController::class, 'reorder'], 'team.editar');
$router->get('/admin/team/{id}/edit', [TeamMemberController::class, 'edit'], 'team.editar');
$router->post('/admin/team/{id}/update', [TeamMemberController::class, 'update'], 'team.editar');
$router->post('/admin/team/{id}/status', [TeamMemberController::class, 'changeStatus'], 'team.activar');
