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

use App\Http\Controllers\Admin\ThemeController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin themes routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.admin.themes');

// Themes
$router->get('/admin/temas', [ThemeController::class, 'index']);
$router->middleware('GET', '/admin/temas', $requireSuperAdmin);

$router->get('/admin/temas/new', [ThemeController::class, 'subirForm']);
$router->middleware('GET', '/admin/temas/new', $requireSuperAdmin);

$router->post('/admin/temas/subir', [ThemeController::class, 'subirTema']);
$router->middleware('POST', '/admin/temas/subir', $requireSuperAdmin);

$router->post('/admin/temas/github', [ThemeController::class, 'descargarGithub']);
$router->middleware('POST', '/admin/temas/github', $requireSuperAdmin);

$router->get('/admin/temas/{tema}/detalle', [ThemeController::class, 'details']);
$router->middleware('GET', '/admin/temas/{tema}/detalle', $requireSuperAdmin);

$router->post('/admin/temas/activate', [ThemeController::class, 'activate']);
$router->middleware('POST', '/admin/temas/activate', $requireSuperAdmin);

$router->post('/admin/temas/delete', [ThemeController::class, 'delete']);
$router->middleware('POST', '/admin/temas/delete', $requireSuperAdmin);
