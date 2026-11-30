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

use App\Http\Controllers\Admin\MarketController;

/**
 * Admin: catálogo de extensiones
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */
$requireSuperAdmin = $container->get('middleware.superadmin');

$router->get('/admin/market', [MarketController::class, 'index']);
$router->middleware('GET', '/admin/market', $requireSuperAdmin);

$router->post('/admin/market/refresh', [MarketController::class, 'refresh']);
$router->middleware('POST', '/admin/market/refresh', $requireSuperAdmin);

$router->post('/admin/market/install', [MarketController::class, 'install']);
$router->middleware('POST', '/admin/market/install', $requireSuperAdmin);
