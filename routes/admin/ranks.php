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

use App\Http\Controllers\Admin\RankController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin ranks routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSuperAdmin = $container->get('middleware.admin.ranks');

// Ranks
$router->get('/admin/ranks', [RankController::class, 'index']);
$router->middleware('GET', '/admin/ranks', $requireSuperAdmin);

$router->get('/admin/ranks/new', [RankController::class, 'new']);
$router->middleware('GET', '/admin/ranks/new', $requireSuperAdmin);

$router->post('/admin/ranks', [RankController::class, 'store']);
$router->middleware('POST', '/admin/ranks', $requireSuperAdmin);

$router->get('/admin/ranks/edit/{id}', [RankController::class, 'edit']);
$router->middleware('GET', '/admin/ranks/edit/{id}', $requireSuperAdmin);

$router->post('/admin/ranks/{id}', [RankController::class, 'update']);
$router->middleware('POST', '/admin/ranks/{id}', $requireSuperAdmin);

$router->post('/admin/ranks/{id}/delete', [RankController::class, 'delete']);
$router->middleware('POST', '/admin/ranks/{id}/delete', $requireSuperAdmin);

$router->get('/admin/ranks/assigns', [RankController::class, 'assigns']);
$router->middleware('GET', '/admin/ranks/assigns', $requireSuperAdmin);

$router->post('/admin/ranks/promote', [RankController::class, 'promote']);
$router->middleware('POST', '/admin/ranks/promote', $requireSuperAdmin);
