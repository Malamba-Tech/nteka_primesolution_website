<?php
/**
 * N'TEKA PRIME SOLUTION — Módulo 01: Gestão de Utilizadores
 * Rotas administrativas (secção 8 do SRS).
 *
 * - GET apenas para apresentar páginas/dados; POST para tudo o que altera dados.
 * - O 3.º argumento é a permissão exigida. O Router deve verificar
 *   autenticação + conta activa + permissão ANTES de chamar o Controller
 *   (critério de aceitação 5: acesso directo às rotas).
 * - Rotas estáticas (/create) são declaradas antes das dinâmicas ({id})
 *   para não serem capturadas por /{id}.
 */

use App\Controllers\UserController;
use App\Controllers\RoleController;
use App\Controllers\PermissionController;
use App\Controllers\ActivityLogController;

/** @var \App\Core\Router $router */

// ---------------- Utilizadores ----------------
$router->get('/admin/users',                  [UserController::class, 'index'],      'users.consultar');
$router->get('/admin/users/create',           [UserController::class, 'create'],     'users.criar');
$router->post('/admin/users',                 [UserController::class, 'store'],      'users.criar');
$router->get('/admin/users/{id}',             [UserController::class, 'show'],       'users.consultar');
$router->get('/admin/users/{id}/edit',        [UserController::class, 'edit'],       'users.editar');
$router->post('/admin/users/{id}/update',     [UserController::class, 'update'],     'users.editar');
$router->post('/admin/users/{id}/activate',   [UserController::class, 'activate'],   'users.activar');
$router->post('/admin/users/{id}/deactivate', [UserController::class, 'deactivate'], 'users.desactivar');

// ---------------- Perfis ----------------
$router->get('/admin/roles',                   [RoleController::class, 'index'],           'roles.consultar');
$router->get('/admin/roles/create',            [RoleController::class, 'create'],          'roles.criar');
$router->post('/admin/roles',                  [RoleController::class, 'store'],           'roles.criar');
$router->get('/admin/roles/{id}/edit',         [RoleController::class, 'edit'],            'roles.editar');
$router->post('/admin/roles/{id}/update',      [RoleController::class, 'update'],          'roles.editar');
$router->post('/admin/roles/{id}/activate',    [RoleController::class, 'activate'],        'roles.activar');   // extra: reactivar perfil
$router->post('/admin/roles/{id}/deactivate',  [RoleController::class, 'deactivate'],      'roles.desactivar');
$router->post('/admin/roles/{id}/permissions', [RoleController::class, 'syncPermissions'], 'roles.editar');

// ---------------- Permissões ----------------
$router->get('/admin/permissions', [PermissionController::class, 'index'], 'permissions.consultar');

// ---------------- Histórico ----------------
$router->get('/admin/activity', [ActivityLogController::class, 'index'], 'activity.consultar');
