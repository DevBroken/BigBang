<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Settings
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Settings\SettingsController;
use App\Http\Middleware\RequireSession;

/**
 * Settings routes (require session)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

// Profile
$router->get('/settings', [SettingsController::class, 'showProfile']);
$router->middleware('GET', '/settings', $requireSession);

$router->post('/settings', [SettingsController::class, 'updateProfile']);
$router->middleware('POST', '/settings', $requireSession);

$router->post('/settings/email', [SettingsController::class, 'updateEmail']);
$router->middleware('POST', '/settings/email', $requireSession);

$router->post('/settings/username', [SettingsController::class, 'updateUsername']);
$router->middleware('POST', '/settings/username', $requireSession);

// Security
$router->get('/settings/security', [SettingsController::class, 'showSecurity']);
$router->middleware('GET', '/settings/security', $requireSession);

$router->post('/settings/password', [SettingsController::class, 'updatePassword']);
$router->middleware('POST', '/settings/password', $requireSession);

$router->post('/settings/2fa/enable', [SettingsController::class, 'enable2FA']);
$router->middleware('POST', '/settings/2fa/enable', $requireSession);

$router->post('/settings/2fa/verify', [SettingsController::class, 'verify2FA']);
$router->middleware('POST', '/settings/2fa/verify', $requireSession);

$router->post('/settings/2fa/disable', [SettingsController::class, 'disable2FA']);
$router->middleware('POST', '/settings/2fa/disable', $requireSession);

// Privacy
$router->get('/settings/privacy', [SettingsController::class, 'showPrivacy']);
$router->middleware('GET', '/settings/privacy', $requireSession);

$router->post('/settings/privacy', [SettingsController::class, 'updatePrivacy']);
$router->middleware('POST', '/settings/privacy', $requireSession);

// Notifications
$router->get('/settings/notifications', [SettingsController::class, 'showNotifications']);
$router->middleware('GET', '/settings/notifications', $requireSession);

$router->post('/settings/notifications', [SettingsController::class, 'updateNotifications']);
$router->middleware('POST', '/settings/notifications', $requireSession);

// Appearance
$router->get('/settings/appearance', [SettingsController::class, 'showAppearance']);
$router->middleware('GET', '/settings/appearance', $requireSession);

$router->post('/settings/theme', [SettingsController::class, 'updateTheme']);
$router->middleware('POST', '/settings/theme', $requireSession);

$router->post('/settings/avatar', [SettingsController::class, 'uploadAvatar']);
$router->middleware('POST', '/settings/avatar', $requireSession);

$router->post('/settings/cover', [SettingsController::class, 'uploadCover']);
$router->middleware('POST', '/settings/cover', $requireSession);
