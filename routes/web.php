<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Core\RouteLoader;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\Installer\InstallerController;
use App\Support\Csrf;
use App\Auth\Session;

/**
 * Web Routes Orchestrator
 *
 * Loads modular route files:
 *   - System modules:  routes/<name>/index.php
 *   - Theme pages:     extends/pages/<name>/route/index.php (auto-discovered)
 */

/** @var \DI\Container $container */
$router = $container->get(\App\Core\Router::class);
$loader = $container->get(RouteLoader::class);

// Check if already installed
$installed = file_exists(BASE_PATH . '/.env') && file_exists(BASE_PATH . '/storage/.installed');

// Installer routes (only if not installed)
if (!$installed) {
    $csrf = $container->get(Csrf::class);
    $session = $container->get(Session::class);
    $installer = new InstallerController($csrf, $session);

    $router->get('/install', [$installer, 'index']);
    $router->post('/install', [$installer, 'process']);
} else {
    // Redirect /install to home if already installed
    $router->get('/install', function ($request, $response) {
        $response->redirect('/');
    });

    // SEO: se generan con el host del request (sin archivos estáticos).
    $router->get('/robots.txt', [SeoController::class, 'robots']);
    $router->get('/sitemap.xml', [SeoController::class, 'sitemap']);

    // DevBroken page (ficha técnica, sin dependencias del proyecto)
    $router->get('/devbroken', function ($request, $response) {
        ob_start();
        require BASE_PATH . '/devbroken.php';
        $html = ob_get_clean();
        $response->html($html);
    });

    // Load modular system routes
    $loader->loadSystemRoutes();

    // Auto-discover page routes from extends/pages/*/route/index.php
    $loader->loadPageRoutes();
}
