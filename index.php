<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

// Security check - prevent direct access
if (php_sapi_name() === 'cli') {
    die('This script cannot be run from command line.');
}

// Configure error logging to storage/logs
$logDir = __DIR__ . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
$logFile = $logDir . '/php-' . date('Y-m-d') . '.log';
ini_set('log_errors', '1');
ini_set('error_log', $logFile);

// Show errors in development
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

// Define base path
define('BASE_PATH', __DIR__);

// Load Composer autoloader
require BASE_PATH . '/vendor/autoload.php';

// Load global helper functions
require BASE_PATH . '/app/Core/hooks.php';

// Ensure .env exists (copy from .env.example if missing) before Dotenv loads
$envPath = BASE_PATH . '/.env';
$envExample = BASE_PATH . '/.env.example';
if (!file_exists($envPath) && file_exists($envExample)) {
    copy($envExample, $envPath);
}

// Check if application is installed
$installed = file_exists(BASE_PATH . '/.env') && file_exists(BASE_PATH . '/storage/.installed');

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->load();
if (!$installed) {
    $container = require BASE_PATH . '/bootstrap/installer.php';

    App\Database\DB::setContainer($container);

    // Load installer routes
    require BASE_PATH . '/routes/installer.php';
} else {
    $dotenv->required(['APP_KEY', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME']);

    // Boot full container
    $container = require BASE_PATH . '/bootstrap/app.php';
    App\Database\DB::setContainer($container);

    // Start session using Session class
    $session = $container->get(App\Auth\Session::class);
    $session->start();

    // Check maintenance mode
    $request = $container->get(App\Http\Request::class);
    $uri = parse_url($request->uri(), PHP_URL_PATH) ?: '/';
    $allowedDuringMaintenance = ['/login', '/logout', '/forgot-password', '/reset-password'];

    $isAllowedPath = in_array($uri, $allowedDuringMaintenance, true)
        || str_starts_with($uri, '/admin')
        || str_starts_with($uri, '/api');

    if (!$isAllowedPath) {
        try {
            $settingsRepo = $container->get(App\Repository\SettingsRepository::class);
            $maintenanceMode = (int) $settingsRepo->get('maintenance', 'mode');

            if ($maintenanceMode) {
                $auth = $container->get(App\Auth\AuthService::class);
                $isAdmin = $auth->isLoggedIn() && $auth->user()->role === 'admin';

                if (!$isAdmin) {
                    $message = $settingsRepo->get('maintenance', 'message') ?: 'El sitio está en mantenimiento. Vuelve más tarde.';
                    $siteName = $_ENV['APP_NAME'] ?? 'BigBang';
                    $response = $container->get(App\Http\Response::class);
                    $response->html('maintenance', [
                        'maintenance_message' => $message,
                        'site_name' => $siteName,
                    ]);
                    $response->send();
                    exit;
                }
            }
        } catch (\Exception $e) {
            // If settings table doesn't exist yet, skip check
        }
    }
    
    // Load web routes
    require BASE_PATH . '/routes/web.php';
}

// Handle the request
if (!isset($request)) {
    $request = $container->get(App\Http\Request::class);
}
$response = $container->get(App\Http\Response::class);

// Route the request
$router = $container->get(App\Core\Router::class);
try {
    $router->dispatch($request, $response);
} catch (\Throwable $e) {
    $GLOBALS['__last_exception'] = $e;
    error_log((string) $e);
    $errorHandler = $container->get(App\Support\ErrorHandler::class);
    $errorHandler->render($response, 500, $e->getMessage());
    $response->send();
}
