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

use App\Http\Controllers\Admin\PageController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin: Pages routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.superadmin');

// Pages
$router->get('/admin/pages', [PageController::class, 'index']);
$router->middleware('GET', '/admin/pages', $requireSuperAdmin);

$router->get('/admin/pages/install', [PageController::class, 'installForm']);
$router->middleware('GET', '/admin/pages/install', $requireSuperAdmin);

$router->post('/admin/pages/install', [PageController::class, 'install']);
$router->middleware('POST', '/admin/pages/install', $requireSuperAdmin);

$router->post('/admin/pages/uninstall/{slug}', [PageController::class, 'uninstall']);
$router->middleware('POST', '/admin/pages/uninstall/{slug}', $requireSuperAdmin);

$router->post('/admin/pages/activate/{slug}', [PageController::class, 'activate']);
$router->middleware('POST', '/admin/pages/activate/{slug}', $requireSuperAdmin);

$router->post('/admin/pages/deactivate/{slug}', [PageController::class, 'deactivate']);
$router->middleware('POST', '/admin/pages/deactivate/{slug}', $requireSuperAdmin);

$router->get('/admin/pages/edit/{slug}', [PageController::class, 'edit']);
$router->middleware('GET', '/admin/pages/edit/{slug}', $requireSuperAdmin);
