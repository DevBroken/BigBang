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

use App\Http\Controllers\Admin\PluginController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin: Plugins routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */
$requireSuperAdmin = $container->get('middleware.superadmin');

$router->get('/admin/plugins', [PluginController::class, 'index']);
$router->middleware('GET', '/admin/plugins', $requireSuperAdmin);

$router->post('/admin/plugins/install', [PluginController::class, 'install']);
$router->middleware('POST', '/admin/plugins/install', $requireSuperAdmin);

$router->post('/admin/plugins/activate/{slug}', [PluginController::class, 'activate']);
$router->middleware('POST', '/admin/plugins/activate/{slug}', $requireSuperAdmin);

$router->post('/admin/plugins/deactivate/{slug}', [PluginController::class, 'deactivate']);
$router->middleware('POST', '/admin/plugins/deactivate/{slug}', $requireSuperAdmin);

$router->post('/admin/plugins/uninstall/{slug}', [PluginController::class, 'uninstall']);
$router->middleware('POST', '/admin/plugins/uninstall/{slug}', $requireSuperAdmin);
