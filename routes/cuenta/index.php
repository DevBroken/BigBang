<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Cuenta
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Account\AccountController;
use App\Http\Middleware\RequireSession;

/**
 * Account routes (require session)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

// ─── Redirects to /settings (301) ────────────────────────
$router->get('/cuenta', function ($request, $response) {
    $response->redirect('/settings', 301);
});
$router->middleware('GET', '/cuenta', $requireSession);

$router->get('/cuenta/perfil', function ($request, $response) {
    $response->redirect('/settings', 301);
});
$router->middleware('GET', '/cuenta/perfil', $requireSession);

$router->get('/cuenta/password', function ($request, $response) {
    $response->redirect('/settings/security', 301);
});
$router->middleware('GET', '/cuenta/password', $requireSession);

$router->get('/cuenta/nick', function ($request, $response) {
    $response->redirect('/settings', 301);
});
$router->middleware('GET', '/cuenta/nick', $requireSession);

$router->get('/cuenta/avatar', function ($request, $response) {
    $response->redirect('/settings/appearance', 301);
});
$router->middleware('GET', '/cuenta/avatar', $requireSession);
