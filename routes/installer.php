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

use App\Core\Router;
use App\Http\Controllers\Installer\InstallerController;

/**
 * Installer Routes
 * Only loaded when application is not installed
 */

/**
 * Este archivo se incluye desde index.php dentro del scope donde `$container`
 * ya fue creado por bootstrap/installer.php. La anotación se la damos a PHPStan.
 *
 * @var \DI\Container $container
 */
$router = $container->get(Router::class);

$csrf = $container->get(\App\Support\Csrf::class);
$session = $container->get(\App\Auth\Session::class);

// Register installer controller as singleton in container
$container->set(InstallerController::class, new InstallerController($csrf, $session));

$router->get('/install', [InstallerController::class, 'index']);
$router->post('/install', [InstallerController::class, 'process']);

// Redirect root to install
$router->get('/', function ($request, $response) {
    $response->redirect('/install');
});