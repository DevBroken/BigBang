<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Bootstrap
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use DI\ContainerBuilder;
use App\Auth\Session;
use App\Support\Csrf;
use App\Support\Logger;
use App\Http\Request;
use App\Http\Response;
use App\Http\View;
use App\Core\Router;
use App\Core\ThemeLoader;

$builder = new ContainerBuilder();
$builder->useAutowiring(true);
$builder->useAttributes(false);

$container = $builder->build();

// Config
$container->set('config', [
    'database' => [
        'driver' => $_ENV['DB_DRIVER'] ?? 'mysql',
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? 'bigbang',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
        'prefix' => $_ENV['DB_TABLE_PREFIX'] ?? 'bb_',
    ],
    'session' => [
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 120),
        'secure' => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'samesite' => $_ENV['SESSION_SAMESITE'] ?? 'lax',
        'httponly' => true,
        'path' => '/',
        'domain' => '',
    ],
]);

// Session
$container->set(Session::class, \DI\factory(function ($container) {
    $config = $container->get('config')['session'];
    $session = new Session($config);
    $session->start();
    return $session;
}));

// CSRF
$container->set(Csrf::class, \DI\factory(function ($container) {
    $session = $container->get(Session::class);
    return new Csrf($session);
}));

// Request (new instance each time)
$container->set(Request::class, \DI\autowire(Request::class));

// Response (new instance each time)
$container->set(Response::class, \DI\factory(function ($container) {
    $response = new Response();
    $view = $container->get(View::class);
    $response->setView($view);
    return $response;
}));

// Theme Loader
$container->set(ThemeLoader::class, \DI\factory(function () {
    $themesPath = BASE_PATH . '/extends/themes';
    $activeTheme = $_ENV['ACTIVE_THEME'] ?? 'default';
    return new ThemeLoader($themesPath, $activeTheme);
}));

// Logger
$container->set(Logger::class, \DI\factory(function () {
    return new Logger(BASE_PATH . '/storage/logs', 'installer', 'debug');
}));

// View
$container->set(View::class, \DI\factory(function ($container) {
    $themeLoader = $container->get(ThemeLoader::class);
    return new View($themeLoader, $container);
}));

// Router
$container->set(Router::class, \DI\autowire(Router::class));

return $container;