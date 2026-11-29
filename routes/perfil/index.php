<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Perfil
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Profile\ProfileController;
use App\Http\Middleware\RequireSession;
use App\Auth\AuthService;

/**
 * Profile routes (public + current user redirect)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$auth = $container->get(AuthService::class);
$requireSession = $container->get(RequireSession::class);

// Public profile pages
$router->get('/perfil/{username}', [ProfileController::class, 'show']);
$router->get('/perfil/{username}/posts', [ProfileController::class, 'posts']);

// Acciones sobre otro perfil (requieren sesión)
$router->post('/perfil/{username}/follow', [ProfileController::class, 'toggleFollow']);
$router->middleware('POST', '/perfil/{username}/follow', $requireSession);
$router->post('/perfil/{username}/message', [ProfileController::class, 'sendMessage']);
$router->middleware('POST', '/perfil/{username}/message', $requireSession);
$router->post('/perfil/{username}/block', [ProfileController::class, 'toggleBlock']);
$router->middleware('POST', '/perfil/{username}/block', $requireSession);
$router->post('/perfil/{username}/report', [ProfileController::class, 'report']);
$router->middleware('POST', '/perfil/{username}/report', $requireSession);

// Alias with @username
$router->get('/profile/@{username}', [ProfileController::class, 'show']);
$router->get('/profile/@{username}/posts', [ProfileController::class, 'posts']);

// Current user's profile redirect
$router->get('/profile', function ($request, $response) use ($auth) {
    if (!$auth->isLoggedIn()) {
        $response->redirect('/login');
        return;
    }
    $user = $auth->user();
    $response->redirect('/perfil/' . $user->username);
});
$router->middleware('GET', '/profile', $requireSession);
