<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Admin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Admin\RoleController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin roles routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.admin.roles');

// Roles
$router->get('/admin/roles', [RoleController::class, 'index']);
$router->middleware('GET', '/admin/roles', $requireSuperAdmin);

$router->get('/admin/roles/new', [RoleController::class, 'new']);
$router->middleware('GET', '/admin/roles/new', $requireSuperAdmin);

$router->post('/admin/roles', [RoleController::class, 'store']);
$router->middleware('POST', '/admin/roles', $requireSuperAdmin);

$router->get('/admin/roles/edit/{id}', [RoleController::class, 'edit']);
$router->middleware('GET', '/admin/roles/edit/{id}', $requireSuperAdmin);

$router->post('/admin/roles/{id}', [RoleController::class, 'update']);
$router->middleware('POST', '/admin/roles/{id}', $requireSuperAdmin);

$router->post('/admin/roles/{id}/delete', [RoleController::class, 'delete']);
$router->middleware('POST', '/admin/roles/{id}/delete', $requireSuperAdmin);

$router->get('/admin/roles/assigns', [RoleController::class, 'assigns']);
$router->middleware('GET', '/admin/roles/assigns', $requireSuperAdmin);

$router->post('/admin/roles/user/role', [RoleController::class, 'updateUserRole']);
$router->middleware('POST', '/admin/roles/user/role', $requireSuperAdmin);

$router->get('/admin/roles/permissions', [RoleController::class, 'getPermissions']);
$router->middleware('GET', '/admin/roles/permissions', $requireSuperAdmin);

$router->post('/admin/roles/permissions', [RoleController::class, 'savePermissions']);
$router->middleware('POST', '/admin/roles/permissions', $requireSuperAdmin);
