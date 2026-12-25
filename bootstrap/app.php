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
use App\Core\Router;
use App\Core\HookManager;
use App\Core\ThemeLoader;
use App\Database\DatabaseFactory;
use App\Database\DB;
use App\Repository\MemberRepository;
use App\Repository\PostRepository;
use App\Repository\ExtensionRepository;
use App\Repository\NotificationRepository;
use App\Repository\CategoryRepository;
use App\Repository\SettingsRepository;
use App\Repository\RoleRepository;
use App\Repository\RankRepository;
use App\Repository\ThemeRepository;
use App\Repository\MenuRepository;
use App\Auth\AuthService;
use App\Auth\Session;
use App\Auth\Password;
use App\Domain\Services\PostService;
use App\Domain\Services\NotificationService;
use App\Http\Request;
use App\Http\Response;
use App\Http\View;
use App\Http\Controllers\Settings\SettingsController;
use App\Support\Csrf;
use App\Support\IP;
use App\Support\Logger;
use App\Support\NavbarRenderer;

// Set timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// Zona horaria del navegador (cookie bb-tz seteada por JS en el <head>):
// todas las fechas del sitio se formatean en la zona de cada visitante.
$cookieTimezone = $_COOKIE['bb-tz'] ?? '';
if (is_string($cookieTimezone) && in_array($cookieTimezone, timezone_identifiers_list(), true)) {
    date_default_timezone_set($cookieTimezone);
}

// Error reporting based on environment
if ($_ENV['APP_ENV'] === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Derive the Secure cookie flag from the request when not explicitly set.
// Falling back to true on HTTPS is fail-closed; a spoofed forwarded header
// would only make the cookie harder to send, never easier.
$isHttpsRequest = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
$secureSetting = $_ENV['SESSION_SECURE'] ?? null;

// Create the container builder
$builder = new ContainerBuilder();

// Add definitions
$builder->addDefinitions([

    // Application Config
    'config' => [
        'app' => [
            'name' => $_ENV['APP_NAME'] ?? 'BigBang',
            'env' => $_ENV['APP_ENV'] ?? 'production',
            'url' => $_ENV['APP_URL'] ?? 'https://bigbang.test',
            'key' => $_ENV['APP_KEY'] ?? '',
        ],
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
            'secure' => $secureSetting === null
                ? $isHttpsRequest
                : filter_var($secureSetting, FILTER_VALIDATE_BOOLEAN),
            'samesite' => $_ENV['SESSION_SAMESITE'] ?? 'lax',
        ],
    ],

    // Database
    App\Database\DatabaseInterface::class => \DI\factory(function ($container) {
        $config = $container->get('config')['database'];
        return DatabaseFactory::create($config);
    }),

    // Request (new instance each time - prototype is default)
    Request::class => \DI\autowire(Request::class),

    // Response (new instance each time - prototype is default)
    Response::class => \DI\factory(function ($container) {
        $response = new Response();
        $view = $container->get(View::class);
        $response->setView($view);
        return $response;
    }),

    // Theme Loader
    ThemeLoader::class => \DI\factory(function ($container) {
        $themesPath = BASE_PATH . '/extends/themes';
        $activeTheme = $_ENV['ACTIVE_THEME'] ?? 'default';

        // Durante la instalación el .env todavía tiene placeholders y el
        // factory de BD no puede construirse. El tema default basta para
        // renderizar el asistente y para correr los tests sin base de datos.
        try {
            $db = $container->get(App\Database\DatabaseInterface::class);
            $result = $db->fetch(
                "SELECT value FROM @settings WHERE `group` = 'app' AND `key` = 'theme' LIMIT 1"
            );
            if (is_array($result) && isset($result['value']) && $result['value'] !== '') {
                $activeTheme = (string) $result['value'];
            }
        } catch (\Throwable $e) {
            // Sin base de datos configurada se usa el tema por defecto.
        }

        return new ThemeLoader($themesPath, $activeTheme);
    }),

    // Theme Repository
    ThemeRepository::class => \DI\factory(function ($container) {
        $themeLoader = $container->get(ThemeLoader::class);
        $db = $container->get(App\Database\DatabaseInterface::class);
        $logger = $container->get(Logger::class);
        return new ThemeRepository($themeLoader, $db, $logger);
    }),

    // Menu Repository
    MenuRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new MenuRepository($db);
    }),

    // Navbar Renderer
    NavbarRenderer::class => \DI\factory(function ($container) {
        $menuRepo = $container->get(MenuRepository::class);
        $auth = $container->get(AuthService::class);
        return new NavbarRenderer($menuRepo, $auth);
    }),

    // View
    View::class => \DI\factory(function ($container) {
        $themeLoader = $container->get(ThemeLoader::class);
        return new View($themeLoader, $container);
    }),

    // Session
    Session::class => \DI\factory(function ($container) {
        $config = $container->get('config')['session'];
        return new Session($config);
    }),

    // CSRF
    Csrf::class => \DI\factory(function ($container) {
        $session = $container->get(Session::class);
        return new Csrf($session);
    }),

    // Captcha
    \App\Support\Captcha::class => \DI\factory(function ($container) {
        return new \App\Support\Captcha($container->get(SettingsRepository::class));
    }),

    // Extension Scanner (static analysis of extension packages)
    \App\Support\ExtensionScanner::class => \DI\autowire(\App\Support\ExtensionScanner::class),

    // Package Extractor (installs extension packages from ZIP)
    \App\Support\PackageExtractor::class => \DI\autowire(\App\Support\PackageExtractor::class),

    // Password
    Password::class => \DI\autowire(Password::class),

    // IP
    IP::class => \DI\autowire(IP::class),

    App\Support\Html::class => \DI\autowire(App\Support\Html::class),

    // Logger
    Logger::class => \DI\factory(function () {
        $logDir = BASE_PATH . '/storage/logs';
        $logLevel = $_ENV['LOG_LEVEL'] ?? 'debug';
        return new Logger($logDir, 'app', $logLevel);
    }),

    // Router
    Router::class => \DI\autowire(Router::class),

    // Route Loader (modular route discovery)
    \App\Core\RouteLoader::class => \DI\autowire(\App\Core\RouteLoader::class),

    // Widget Registry (orden de los widgets de la barra lateral)
    \App\Core\WidgetRegistry::class => \DI\factory(function ($container) {
        return new \App\Core\WidgetRegistry(
            $container->get(SettingsRepository::class),
            $container->get(ExtensionRepository::class),
            $container->get(ThemeLoader::class),
            HookManager::getInstance(),
            $container->get(Logger::class)
        );
    }),

    // Member Repository
    MemberRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new MemberRepository($db);
    }),

    // Post Repository
    PostRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new PostRepository($db);
    }),

    // Comment Repository
    \App\Repository\CommentRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new \App\Repository\CommentRepository($db);
    }),

    // Profile Activity Repository (feed Todos/Shouts/Posts/Comentarios/Reacciones)
    \App\Repository\ProfileActivityRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new \App\Repository\ProfileActivityRepository($db);
    }),

    // Shout Repository (mensajes cortos del perfil propio)
    \App\Repository\ShoutRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new \App\Repository\ShoutRepository($db);
    }),

    // Post Service
    PostService::class => \DI\factory(function ($container) {
        return new PostService(
            $container->get(PostRepository::class)
        );
    }),

    // Extension Repository
    ExtensionRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new ExtensionRepository($db);
    }),

    // Notification Repository
    NotificationRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new NotificationRepository($db);
    }),

    // Category Repository
    CategoryRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new CategoryRepository($db);
    }),

    // Settings Repository
    SettingsRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new SettingsRepository($db);
    }),

    // Role Repository
    RoleRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new RoleRepository($db);
    }),

    // Rank Repository
    RankRepository::class => \DI\factory(function ($container) {
        $db = $container->get(App\Database\DatabaseInterface::class);
        return new RankRepository($db);
    }),

    // Notification Service
    NotificationService::class => \DI\factory(function ($container) {
        return new NotificationService(
            $container->get(NotificationRepository::class)
        );
    }),

    // Login throttling (uses the existing security.* settings)
    \App\Auth\LoginThrottle::class => \DI\autowire(\App\Auth\LoginThrottle::class),

    // Auth Service
    AuthService::class => \DI\factory(function ($container) {
        return new AuthService(
            $container->get(MemberRepository::class),
            $container->get(RoleRepository::class),
            $container->get(Password::class),
            $container->get(IP::class),
            $container->get(Session::class),
            $container->get(App\Database\DatabaseInterface::class),
            $container->get(SettingsRepository::class),
            $container->get(Logger::class),
            $container->get(\App\Auth\LoginThrottle::class)
        );
    }),

    // Media Service
    \App\Domain\Services\MediaService::class => \DI\factory(function () {
        return new \App\Domain\Services\MediaService(BASE_PATH);
    }),

    // ErrorHandler (shared instance for controllers and middleware)
    \App\Support\ErrorHandler::class => \DI\factory(function ($container) {
        return new \App\Support\ErrorHandler(
            $container->get(\App\Http\View::class),
            $container->get(Logger::class),
            $container->get(AuthService::class)
        );
    }),

    // Two-Factor Authentication
    \App\Auth\TwoFactorAuth::class => \DI\autowire(\App\Auth\TwoFactorAuth::class),

    // Settings Controller
    SettingsController::class => \DI\factory(function ($container) {
        return new SettingsController(
            $container->get(AuthService::class),
            $container->get(MemberRepository::class),
            $container->get(\App\Domain\Services\MediaService::class),
            $container->get(Csrf::class),
            $container->get(\App\Auth\TwoFactorAuth::class)
        );
    }),

    // Fotos: galería, colección y favoritos
    \App\Repository\PhotoRepository::class => \DI\autowire(\App\Repository\PhotoRepository::class),
    \App\Support\PhotoStorage\PhotoStorageFactory::class => \DI\factory(function ($container) {
        return new \App\Support\PhotoStorage\PhotoStorageFactory(
            $container->get(\App\Repository\SettingsRepository::class),
            BASE_PATH
        );
    }),
    \App\Domain\Services\PhotoService::class => \DI\autowire(\App\Domain\Services\PhotoService::class),
    \App\Http\Controllers\PhotoController::class => \DI\autowire(\App\Http\Controllers\PhotoController::class),

    // SEO (robots.txt / sitemap.xml dinámicos)
    \App\Support\SeoService::class => \DI\autowire(\App\Support\SeoService::class),
    \App\Http\Controllers\SeoController::class => \DI\autowire(\App\Http\Controllers\SeoController::class),

    // Constructor de extensiones (panel)
    \App\Support\ExtensionBuilder::class => \DI\factory(fn () => new \App\Support\ExtensionBuilder(BASE_PATH)),
    \App\Http\Controllers\Admin\ExtensionBuilderController::class => \DI\autowire(\App\Http\Controllers\Admin\ExtensionBuilderController::class),

    // Admin Controllers
    \App\Http\Controllers\Admin\PageController::class => \DI\autowire(\App\Http\Controllers\Admin\PageController::class),
    \App\Http\Controllers\Admin\ModController::class => \DI\autowire(\App\Http\Controllers\Admin\ModController::class),

    // RequirePermission middleware (pre-configured for admin)
    \App\Http\Middleware\RequirePermission::class => \DI\factory(function ($container) {
        return new \App\Http\Middleware\RequirePermission(
            $container->get(AuthService::class),
            $container->get(\App\Support\ErrorHandler::class),
            'admin.access'
        );
    }),

    // Sensitive admin areas require the administrator role level (3).
    // Moderators have `admin.access` by design but must not manage users,
    // roles, settings, themes or install extensions.
    'middleware.superadmin' => \DI\factory(function ($container) {
        return new \App\Http\Middleware\RequirePermission(
            $container->get(AuthService::class),
            $container->get(\App\Support\ErrorHandler::class),
            'admin.access',
            3
        );
    }),

]);

// Middleware por permiso granular del panel: cada sección exige su permiso
// (admin.users, admin.posts, ...) en vez del nivel de rol, para que lo
// tildado en Roles sea lo que realmente se puede ver y abrir.
foreach (['admin.users', 'admin.posts', 'admin.photos', 'admin.categories', 'admin.roles', 'admin.ranks', 'admin.settings', 'admin.themes', 'admin.reports'] as $permission) {
    $builder->addDefinitions([
        'middleware.' . $permission => \DI\factory(
            fn ($container) => new \App\Http\Middleware\RequirePermission(
                $container->get(AuthService::class),
                $container->get(\App\Support\ErrorHandler::class),
                $permission
            )
        ),
    ]);
}

// Build the container
$container = $builder->build();
\App\Core\App::setContainer($container);

// Register global error/exception handlers
$logger = $container->get(Logger::class);
$errorHandler = $container->get(\App\Support\ErrorHandler::class);

set_exception_handler(function (\Throwable $e) use ($errorHandler, $logger) {
    $GLOBALS['__last_exception'] = $e;

    $statusCode = 500;

    if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }

    // Log the full detail, but never expose internal exception messages to
    // visitors in production (class names, methods, SQL fragments, paths).
    $logger->error('Unhandled exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    $publicMessage = 'Error interno del servidor';
    $response = new Response();
    $errorHandler->render($response, $statusCode, $publicMessage);
    $response->send();
});

set_error_handler(function ($errno, $errstr, $errfile, $errline) use ($logger) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    $level = match (true) {
        $errno === E_ERROR || $errno === E_USER_ERROR => 'error',
        $errno === E_WARNING || $errno === E_USER_WARNING => 'warning',
        default => 'warning',
    };
    $logger->log($level, "{$errstr}", [
        'file' => $errfile,
        'line' => $errline,
        'errno' => $errno,
    ]);
    return false;
});

// Register the autoloader for installed extensions (mods, plugins, pages)
// so they work without a manual `composer dump-autoload` after every install.
\App\Core\ExtensionAutoloader::register();

// Load active extensions
try {
    $extensionRepo = $container->get(ExtensionRepository::class);
    $hookManager = HookManager::getInstance();
    $extensionManager = new \App\Core\ExtensionManager(
        $extensionRepo,
        $hookManager,
        $container->get(Logger::class),
        $container->get(\App\Support\ExtensionScanner::class)
    );
    $extensionManager->loadActive();
} catch (\Exception $e) {
    error_log('Extension loading failed: ' . $e->getMessage());
}

// Return container for use
return $container;
