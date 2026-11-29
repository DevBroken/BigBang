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

use App\Http\Controllers\Admin\ModController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin: Mods/Widgets routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */
$requireSuperAdmin = $container->get('middleware.superadmin');

$router->get('/admin/mods', [ModController::class, 'index']);
$router->middleware('GET', '/admin/mods', $requireSuperAdmin);

$router->get('/admin/mods/install', [ModController::class, 'installForm']);
$router->middleware('GET', '/admin/mods/install', $requireSuperAdmin);

$router->post('/admin/mods/install', [ModController::class, 'install']);
$router->middleware('POST', '/admin/mods/install', $requireSuperAdmin);

$router->get('/admin/mods/widgets', [ModController::class, 'widgets']);
$router->middleware('GET', '/admin/mods/widgets', $requireSuperAdmin);

$router->post('/admin/mods/activate/{slug}', [ModController::class, 'activate']);
$router->middleware('POST', '/admin/mods/activate/{slug}', $requireSuperAdmin);

$router->post('/admin/mods/deactivate/{slug}', [ModController::class, 'deactivate']);
$router->middleware('POST', '/admin/mods/deactivate/{slug}', $requireSuperAdmin);

$router->post('/admin/mods/uninstall/{slug}', [ModController::class, 'uninstall']);
$router->middleware('POST', '/admin/mods/uninstall/{slug}', $requireSuperAdmin);

$router->post('/admin/mods/widgets/move', [ModController::class, 'moveWidget']);
$router->middleware('POST', '/admin/mods/widgets/move', $requireSuperAdmin);

$router->post('/admin/mods/widgets/toggle', [ModController::class, 'toggleWidget']);
$router->middleware('POST', '/admin/mods/widgets/toggle', $requireSuperAdmin);