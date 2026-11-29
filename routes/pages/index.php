<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Pages
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$router->get('/privacy', function ($request, $response) use ($container) {
    $view = $container->get(\App\Http\View::class);
    $html = $view->render('pages/privacy', ['title' => 'Política de Privacidad']);
    $response->html($html, []);
});

$router->get('/cookies', function ($request, $response) use ($container) {
    $view = $container->get(\App\Http\View::class);
    $html = $view->render('pages/cookies', ['title' => 'Política de Cookies']);
    $response->html($html, []);
});

$router->get('/terms', function ($request, $response) use ($container) {
    $view = $container->get(\App\Http\View::class);
    $html = $view->render('pages/terms', ['title' => 'Términos de Uso']);
    $response->html($html, []);
});
