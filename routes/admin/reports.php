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

use App\Http\Controllers\Admin\ReportController;

/**
 * Admin reports routes (bandeja de denuncias, permiso admin.reports).
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireReports = $container->get('middleware.admin.reports');

$router->get('/admin/reports', [ReportController::class, 'index']);
$router->middleware('GET', '/admin/reports', $requireReports);

$router->post('/admin/reports/{id}/estado', [ReportController::class, 'updateStatus']);
$router->middleware('POST', '/admin/reports/{id}/estado', $requireReports);
