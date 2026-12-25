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

use App\Http\Controllers\Admin\PhotoAdminController;

/**
 * Admin photos routes (gestión de fotos, permiso admin.photos).
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requirePhotos = $container->get('middleware.admin.photos');

$router->get('/admin/fotos', [PhotoAdminController::class, 'index']);
$router->middleware('GET', '/admin/fotos', $requirePhotos);

$router->post('/admin/fotos/{id}/eliminar', [PhotoAdminController::class, 'destroy']);
$router->middleware('POST', '/admin/fotos/{id}/eliminar', $requirePhotos);
