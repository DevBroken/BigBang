<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Messages
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Message\MessageController;
use App\Http\Middleware\RequireSession;

/**
 * Bandeja de mensajes privados.
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireSession = $container->get(RequireSession::class);

$router->get('/mensajes', [MessageController::class, 'index']);
$router->middleware('GET', '/mensajes', $requireSession);

// Ruta limpia equivalente a /mensajes?c={id}
$router->get('/mensajes/{id}', [MessageController::class, 'index']);
$router->middleware('GET', '/mensajes/{id}', $requireSession);

$router->post('/mensajes/{id}/send', [MessageController::class, 'send']);
$router->middleware('POST', '/mensajes/{id}/send', $requireSession);

$router->post('/mensajes/{id}/read', [MessageController::class, 'markRead']);
$router->middleware('POST', '/mensajes/{id}/read', $requireSession);

$router->post('/mensajes/read-all', [MessageController::class, 'markAllRead']);
$router->middleware('POST', '/mensajes/read-all', $requireSession);

$router->post('/mensajes/draft', [MessageController::class, 'saveDraft']);
$router->middleware('POST', '/mensajes/draft', $requireSession);
$router->post('/mensajes/draft/{id}/delete', [MessageController::class, 'deleteDraft']);
$router->middleware('POST', '/mensajes/draft/{id}/delete', $requireSession);
$router->post('/mensajes/draft/{id}/send', [MessageController::class, 'sendDraft']);
$router->middleware('POST', '/mensajes/draft/{id}/send', $requireSession);
$router->post('/mensajes/send-new', [MessageController::class, 'sendNew']);
$router->middleware('POST', '/mensajes/send-new', $requireSession);
