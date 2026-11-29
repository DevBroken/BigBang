<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Posts
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Post\PostController;
use App\Http\Middleware\RequireSession;

/**
 * Posts routes (CRUD)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

// Public list / show
$router->get('/posts', [PostController::class, 'index']);
$router->get('/posts/tag/{tag}', [PostController::class, 'byTag']);
$router->get('/posts/{slug}', [PostController::class, 'show']);

// Create / edit (require session)
$router->get('/posts/create', [PostController::class, 'create']);
$router->middleware('GET', '/posts/create', $requireSession);

$router->post('/posts', [PostController::class, 'store']);
$router->middleware('POST', '/posts', $requireSession);

$router->get('/posts/{id}/edit', [PostController::class, 'edit']);
$router->middleware('GET', '/posts/{id}/edit', $requireSession);

$router->put('/posts/{id}', [PostController::class, 'update']);
$router->middleware('PUT', '/posts/{id}', $requireSession);

$router->delete('/posts/{id}', [PostController::class, 'delete']);
$router->middleware('DELETE', '/posts/{id}', $requireSession);

// Load more comments (AJAX, no require session)
$router->get('/posts/load-comments', [PostController::class, 'loadComments']);

// Comments
$router->post('/posts/{id}/comments', [PostController::class, 'storeComment']);
$router->middleware('POST', '/posts/{id}/comments', $requireSession);

$router->post('/posts/comments/{id}/vote', [PostController::class, 'voteComment']);
$router->middleware('POST', '/posts/comments/{id}/vote', $requireSession);

$router->post('/posts/{id}/favorite', [PostController::class, 'toggleFavorite']);
$router->middleware('POST', '/posts/{id}/favorite', $requireSession);

$router->post('/posts/{id}/vote', [PostController::class, 'votePost']);
$router->middleware('POST', '/posts/{id}/vote', $requireSession);
