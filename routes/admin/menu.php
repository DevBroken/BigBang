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

use App\Http\Controllers\Admin\MenuController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin menu routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.superadmin');

// Menu listing
$router->get('/admin/menu', [MenuController::class, 'index']);
$router->middleware('GET', '/admin/menu', $requireSuperAdmin);

// Create form
$router->get('/admin/menu/new', [MenuController::class, 'createForm']);
$router->middleware('GET', '/admin/menu/new', $requireSuperAdmin);

// Store new item
$router->post('/admin/menu', [MenuController::class, 'store']);
$router->middleware('POST', '/admin/menu', $requireSuperAdmin);

// Edit form
$router->get('/admin/menu/edit/{id}', [MenuController::class, 'editForm']);
$router->middleware('GET', '/admin/menu/edit/{id}', $requireSuperAdmin);

// Update item
$router->post('/admin/menu/edit/{id}', [MenuController::class, 'updateForm']);
$router->middleware('POST', '/admin/menu/edit/{id}', $requireSuperAdmin);

// Toggle active status
$router->post('/admin/menu/{id}/toggle', [MenuController::class, 'toggle']);
$router->middleware('POST', '/admin/menu/{id}/toggle', $requireSuperAdmin);

// Reorder (move up/down)
$router->post('/admin/menu/{id}/up', [MenuController::class, 'moveUp']);
$router->middleware('POST', '/admin/menu/{id}/up', $requireSuperAdmin);

$router->post('/admin/menu/{id}/down', [MenuController::class, 'moveDown']);
$router->middleware('POST', '/admin/menu/{id}/down', $requireSuperAdmin);

// Delete item
$router->post('/admin/menu/{id}/delete', [MenuController::class, 'delete']);
$router->middleware('POST', '/admin/menu/{id}/delete', $requireSuperAdmin);

// JSON API (for AJAX)
$router->get('/admin/menu/get', [MenuController::class, 'get']);
$router->middleware('GET', '/admin/menu/get', $requireSuperAdmin);

$router->post('/admin/menu/reorder', [MenuController::class, 'reorder']);
$router->middleware('POST', '/admin/menu/reorder', $requireSuperAdmin);
