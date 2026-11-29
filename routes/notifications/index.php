<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Notifications
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Notification\NotificationController;
use App\Http\Middleware\RequireSession;

/**
 * Notification routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

// HTML view
$router->get('/notifications', [NotificationController::class, 'index']);
$router->middleware('GET', '/notifications', $requireSession);

// JSON API
$router->get('/notifications/api', [NotificationController::class, 'api']);
$router->middleware('GET', '/notifications/api', $requireSession);

// Unread count (for badge)
$router->get('/notifications/unread', [NotificationController::class, 'unread']);
$router->middleware('GET', '/notifications/unread', $requireSession);

// Mark as read
$router->post('/notifications/read', [NotificationController::class, 'markRead']);
$router->middleware('POST', '/notifications/read', $requireSession);

// Mark all as read
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
$router->middleware('POST', '/notifications/read-all', $requireSession);

// Delete
$router->delete('/notifications/{id}', [NotificationController::class, 'delete']);
$router->middleware('DELETE', '/notifications/{id}', $requireSession);
