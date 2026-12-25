<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Fotos
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\PhotoController;
use App\Http\Middleware\RequireSession;

/**
 * Fotos: galería, colección propia y favoritos.
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

// Toda la galería requiere sesión: el menú la marca como "registrados".
$router->get('/fotos', [PhotoController::class, 'index']);
$router->middleware('GET', '/fotos', $requireSession);

$router->get('/fotos/subir', [PhotoController::class, 'uploadForm']);
$router->middleware('GET', '/fotos/subir', $requireSession);

$router->post('/fotos', [PhotoController::class, 'store']);
$router->middleware('POST', '/fotos', $requireSession);

$router->get('/fotos/mias', [PhotoController::class, 'mine']);
$router->middleware('GET', '/fotos/mias', $requireSession);

$router->get('/fotos/favoritos', [PhotoController::class, 'favorites']);
$router->middleware('GET', '/fotos/favoritos', $requireSession);

$router->get('/fotos/{id}', [PhotoController::class, 'show']);
$router->middleware('GET', '/fotos/{id}', $requireSession);

$router->get('/fotos/{id}/imagen', [PhotoController::class, 'image']);
$router->middleware('GET', '/fotos/{id}/imagen', $requireSession);

$router->get('/fotos/{id}/descargar', [PhotoController::class, 'download']);
$router->middleware('GET', '/fotos/{id}/descargar', $requireSession);

$router->post('/fotos/{id}/favorito', [PhotoController::class, 'toggleFavorite']);
$router->middleware('POST', '/fotos/{id}/favorito', $requireSession);

$router->post('/fotos/{id}/votar', [PhotoController::class, 'toggleVote']);
$router->middleware('POST', '/fotos/{id}/votar', $requireSession);

$router->post('/fotos/{id}/comentarios', [PhotoController::class, 'storeComment']);
$router->middleware('POST', '/fotos/{id}/comentarios', $requireSession);

$router->post('/fotos/{id}/denunciar', [PhotoController::class, 'reportPhoto']);
$router->middleware('POST', '/fotos/{id}/denunciar', $requireSession);

$router->get('/fotos/{id}/editar', [PhotoController::class, 'editForm']);
$router->middleware('GET', '/fotos/{id}/editar', $requireSession);

$router->post('/fotos/{id}/editar', [PhotoController::class, 'update']);
$router->middleware('POST', '/fotos/{id}/editar', $requireSession);

$router->post('/fotos/{id}/eliminar', [PhotoController::class, 'destroy']);
$router->middleware('POST', '/fotos/{id}/eliminar', $requireSession);
