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

use App\Http\Controllers\Admin\ExtensionBuilderController;

/**
 * Admin: creación y empaquetado de extensiones.
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.superadmin');

$router->get('/admin/extensions/create', [ExtensionBuilderController::class, 'createForm']);
$router->middleware('GET', '/admin/extensions/create', $requireSuperAdmin);

$router->post('/admin/extensions/create', [ExtensionBuilderController::class, 'store']);
$router->middleware('POST', '/admin/extensions/create', $requireSuperAdmin);

$router->post('/admin/extensions/package/{type}/{slug}', [ExtensionBuilderController::class, 'package']);
$router->middleware('POST', '/admin/extensions/package/{type}/{slug}', $requireSuperAdmin);

$router->get('/admin/extensions/download/{slug}', [ExtensionBuilderController::class, 'download']);
$router->middleware('GET', '/admin/extensions/download/{slug}', $requireSuperAdmin);
