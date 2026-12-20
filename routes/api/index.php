<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Api
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Auth\AuthService;
use App\Domain\Services\NotificationService;
use App\Domain\Services\PostService;
use App\Repository\MessageRepository;
use App\Repository\MemberRepository;
use App\Support\Csrf;
use App\Support\LiveNotificationFormatter;

/**
 * Notifications & Messages API Routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$auth = $container->get(AuthService::class);
$csrf = $container->get(Csrf::class);

/** POST endpoints must carry a valid per-session CSRF token. */
$requireCsrf = static function (Csrf $csrf, $request, $response): bool {
    if ($csrf->validate((string) $request->input('_token', ''))) {
        return true;
    }
    $response->status(403)->json(['success' => false, 'error' => 'Token CSRF inválido']);
    return false;
};

$router->get('/api/notifications/count', function ($request, $response) use ($auth, $container) {
    if (!$auth->isLoggedIn()) {
        return $response->json(['notifications' => 0, 'messages' => 0]);
    }

    $userId = $auth->userId();
    $notifications = $container->get(NotificationService::class);

    return $response->json([
        'notifications' => $notifications->getUnreadCount($userId),
        'messages' => 0,
    ]);
});

/**
 * Entrega en vivo, camino de reconciliación (polling).
 *
 * Sin `seed`, devuelve solo lo posterior a after_id/after_time. Con `seed=1`
 * devuelve el cursor actual sin elementos, para que la página pueda arrancar
 * sin lanzar toasts de notificaciones antiguas.
 */
$router->get('/api/notifications/latest', function ($request, $response) use ($auth, $container) {
    $response->header('Cache-Control', 'no-store');
    if (!$auth->isLoggedIn()) {
        return $response->status(401)->json(['success' => false, 'items' => []]);
    }

    $userId = $auth->userId();
    /** @var NotificationService $notifications */
    $notifications = $container->get(NotificationService::class);
    $cursor = $notifications->getLatestCursor($userId);

    if ($request->query('seed') === '1') {
        return $response->json([
            'items' => [],
            'latest_id' => $cursor['id'],
            'latest_time' => $cursor['created_at'],
            'count' => $notifications->getUnreadCount($userId),
            'seeded' => true,
        ]);
    }

    $afterId = max(0, (int) $request->query('after_id', 0));
    $afterTime = max(0, (int) $request->query('after_time', 0));
    $items = array_map(
        [LiveNotificationFormatter::class, 'format'],
        $notifications->getSince($userId, $afterId, $afterTime, 50)
    );

    return $response->json([
        'items' => $items,
        'latest_id' => $cursor['id'],
        'latest_time' => $cursor['created_at'],
        'count' => $notifications->getUnreadCount($userId),
        'seeded' => false,
    ]);
});

/**
 * SSE de corta duración (~30 s). EventSource reconecta solo y envía
 * Last-Event-ID; el polling cubre cualquier ventana perdida.
 */
$router->get('/api/notifications/stream', function ($request, $response) use ($auth, $container) {
    if (!$auth->isLoggedIn()) {
        $response->status(401)->json(['success' => false]);
        $response->send();
        exit;
    }

    $userId = $auth->userId();
    /** @var NotificationService $notifications */
    $notifications = $container->get(NotificationService::class);

    // Liberar el lock de sesión: si no, los AJAX del mismo usuario quedan
    // bloqueados mientras el stream está abierto.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $header = static function (string $name, string $value): void {
        if (!headers_sent()) {
            header($name . ': ' . $value);
        }
    };
    $emit = static function (string $event, array $data, ?int $id = null): void {
        if ($id !== null) {
            echo 'id: ' . $id . "\n";
        }
        echo 'event: ' . $event . "\n";
        echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
        @ob_flush();
        flush();
    };

    $header('Content-Type', 'text/event-stream; charset=utf-8');
    $header('Cache-Control', 'no-cache, no-store');
    $header('Connection', 'keep-alive');
    $header('X-Accel-Buffering', 'no'); // Nginx no debe buferizar el stream.
    @set_time_limit(40);
    ob_implicit_flush(true);

    $headerId = $_SERVER['HTTP_LAST_EVENT_ID'] ?? null;
    $afterId = max(0, (int) ($headerId ?? $request->query('after_id', 0)));
    $afterTime = max(0, (int) $request->query('after_time', 0));
    $start = $afterId;

    $emit('connected', ['user_id' => $userId]);

    for ($tick = 0; $tick < 10; $tick++) {
        if (connection_aborted()) {
            break;
        }

        $items = $notifications->getSince($userId, $afterId, $afterTime, 20);
        foreach ($items as $n) {
            $afterId = max($afterId, $n->id);
            $afterTime = max($afterTime, $n->createdAt);
            $emit('notification', LiveNotificationFormatter::format($n), $n->id);
        }

        // Si faltaron muchos eventos (pestaña dormida), mandamos resync en vez
        // de llenar la pantalla de toasts.
        if ($start > 0 && $afterId - $start > 200) {
            $emit('resync', ['from' => $start, 'to' => $afterId]);
            break;
        }

        $emit('heartbeat', ['time' => time()]);
        if ($tick < 9) {
            sleep(3);
        }
    }

    exit;
});

$router->get('/api/notifications/recent', function ($request, $response) use ($auth, $container) {
    if (!$auth->isLoggedIn()) {
        return $response->json(['notifications' => [], 'messages' => []]);
    }

    $userId = $auth->userId();
    $notifications = $container->get(NotificationService::class);

    $result = $notifications->getByUser($userId, [], null, 10);

    $formatTime = function ($timestamp) {
        $diff = time() - $timestamp;
        if ($diff < 60) return 'Ahora';
        if ($diff < 3600) return floor($diff / 60) . 'm';
        if ($diff < 86400) return floor($diff / 3600) . 'h';
        return floor($diff / 86400) . 'd';
    };

    $items = array_map(function ($n) use ($formatTime) {
        return [
            'id'     => $n->id,
            'type'   => $n->type,
            'sender' => $n->fromUsername ?? 'Usuario',
            'avatar' => $n->fromAvatar ?? null,
            'text'   => $n->getText(),
            'url'    => $n->getUrl(),
            'read'   => $n->isRead,
            'time'   => $formatTime($n->createdAt),
        ];
    }, $result['items']);

    return $response->json([
        'notifications' => $items,
        'messages'      => [],
    ]);
});

$router->get('/api/messages/count', function ($request, $response) use ($auth, $container) {
    $response->header('Cache-Control', 'no-store');
    if (!$auth->isLoggedIn()) {
        return $response->json(['messages' => 0]);
    }
    /** @var MessageRepository $messages */
    $messages = $container->get(MessageRepository::class);
    return $response->json(['messages' => $messages->countUnread((int) $auth->userId())]);
});

$router->get('/api/messages/recent', function ($request, $response) use ($auth, $container) {
    $response->header('Cache-Control', 'no-store');
    if (!$auth->isLoggedIn()) {
        return $response->json(['messages' => []]);
    }
    /** @var MessageRepository $messages */
    $messages = $container->get(MessageRepository::class);
    $items = array_map(static function (array $c): array {
        $subject = $c['subject'] === 'system' ? 'Sistema' : (
            in_array($c['other_role'], ['admin', 'mod'], true) ? 'Equipo' : $c['other_username']
        );
        return [
            'id' => (int) $c['conversation_id'],
            'sender' => $subject,
            'text' => function_exists('mb_substr')
                ? (mb_strlen((string) ($c['last_body'] ?? '')) > 80
                    ? mb_substr((string) $c['last_body'], 0, 80) . '…'
                    : (string) $c['last_body'])
                : substr((string) ($c['last_body'] ?? ''), 0, 80),
            'time' => date('d/m/Y H:i', (int) $c['last_message_at']),
            'unread' => (int) ($c['unread_count'] ?? 0) > 0,
            'url' => '/mensajes/' . (int) $c['conversation_id'],
        ];
    }, $messages->getRecent((int) $auth->userId(), 10));

    return $response->json(['messages' => $items]);
});

$router->get('/api/messages/thread', function ($request, $response) use ($auth, $container) {
    $response->header('Cache-Control', 'no-store');
    if (!$auth->isLoggedIn()) {
        return $response->status(401)->json(['success' => false]);
    }
    $userId = (int) $auth->userId();
    $conversationId = (int) $request->query('c', 0);
    /** @var MessageRepository $messages */
    $messages = $container->get(MessageRepository::class);
    if ($conversationId === 0 || !$messages->isParticipant($conversationId, $userId)) {
        return $response->status(403)->json(['success' => false]);
    }

    $items = array_map(static function (array $m): array {
        return [
            'id' => (int) $m['id'],
            'user_id' => (int) $m['user_id'],
            'body' => (string) $m['body'],
            'sender' => (string) $m['username'],
            'role' => (string) ($m['role'] ?? 'user'),
            'time' => date('d/m/Y H:i', (int) $m['created_at']),
            // El navegador lo formatea en su propia zona horaria.
            'ts' => (int) $m['created_at'],
        ];
    }, $messages->getSince($conversationId, (int) $request->query('after_id', 0)));

    return $response->json(['success' => true, 'items' => $items]);
});

$router->post('/api/messages/read-all', function ($request, $response) use ($auth, $container, $csrf, $requireCsrf) {
    if (!$auth->isLoggedIn()) {
        return $response->status(401)->json(['success' => false]);
    }
    if (!$requireCsrf($csrf, $request, $response)) {
        return;
    }
    $container->get(MessageRepository::class)->markAllRead((int) $auth->userId());
    return $response->json(['success' => true]);
});

$router->post('/api/notifications/read-all', function ($request, $response) use ($auth, $container, $csrf, $requireCsrf) {
    if (!$auth->isLoggedIn()) {
        return $response->status(401)->json(['success' => false]);
    }
    if (!$requireCsrf($csrf, $request, $response)) {
        return;
    }

    $notifications = $container->get(NotificationService::class);
    $notifications->markAllRead($auth->userId());

    return $response->json(['success' => true]);
});

$router->post('/api/notifications/read/{id}', function ($request, $response) use ($auth, $container, $csrf, $requireCsrf) {
    if (!$auth->isLoggedIn()) {
        return $response->status(401)->json(['success' => false]);
    }
    if (!$requireCsrf($csrf, $request, $response)) {
        return;
    }

    // Route params are provided through Request::setParams(), not as a third
    // closure argument (the router passes the DI container there).
    $id = (int) $request->param('id', 0);
    if ($id <= 0) {
        return $response->status(400)->json(['success' => false, 'error' => 'ID inválido']);
    }

    $notifications = $container->get(NotificationService::class);
    $notifications->markRead($id, $auth->userId());

    return $response->json(['success' => true]);
});

$router->get('/api/top/posts', function ($request, $response) use ($container) {
    $postService = $container->get(PostService::class);
    $period = $request->query('period', 'day');
    $limit = max(1, min(50, (int) $request->query('limit', 5)));

    $posts = $postService->getTop($limit, $period);

    $items = array_map(function ($post) {
        return [
            'id' => $post['id'],
            'title' => $post['title'],
            'slug' => $post['slug'],
            'points' => (int) $post['points'],
        ];
    }, $posts);

    return $response->json(['items' => $items]);
});

$router->get('/api/top/users', function ($request, $response) use ($container) {
    $memberRepo = $container->get(MemberRepository::class);
    $period = $request->query('period', 'week');
    $limit = max(1, min(50, (int) $request->query('limit', 5)));

    $users = $memberRepo->getTop($limit, $period);

    $items = array_map(function ($user) {
        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'points' => (int) $user['points'],
            'avatarUrl' => $user['avatarUrl'] ?? '/assets/images/brand/Logo-64.webp',
            'avatarFallback' => $user['avatarFallback'] ?? '/assets/images/brand/Logo-64.png',
        ];
    }, $users);

    return $response->json(['items' => $items]);
});
