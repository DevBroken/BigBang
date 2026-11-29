<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Notification
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Notification;

use App\Auth\AuthService;
use App\Domain\Services\NotificationService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Notification Controller
 *
 * Handles:
 * - GET  /notifications         — HTML view (mis notificaciones)
 * - GET  /notifications/api     — JSON paginated list
 * - GET  /notifications/unread  — { count: N } for badge
 * - POST /notifications/read    — mark one as read
 * - POST /notifications/read-all — mark all as read
 * - DELETE /notifications/{id}  — delete one
 */
final class NotificationController extends BaseController
{
    private NotificationService $notificationService;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(AuthService $auth, NotificationService $notificationService, Csrf $csrf, ErrorHandler $errorHandler)
    {
        parent::__construct($auth);
        $this->notificationService = $notificationService;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    /**
     * Show notifications page (HTML).
     */
    public function index(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $userId = $this->auth->userId();
        $type = $request->input('type', '');

        $filters = [];
        if (!empty($type)) {
            $filters['type'] = $type;
        }

        $cursor = null;
        if ($request->input('cursor')) {
            $cursorData = json_decode(base64_decode($request->input('cursor')), true);
            if ($cursorData) {
                $cursor = $cursorData;
            }
        }

        $result = $this->notificationService->getByUser($userId, $filters, $cursor, 20);
        $stats = $this->notificationService->getStats($userId);

        $this->render($response, 'notifications/index', [
            'title'          => 'Mis Notificaciones',
            'currentPage'    => 'notifications',
            'notifications'  => $result['items'],
            'next_cursor'    => $result['next_cursor'] ? base64_encode(json_encode($result['next_cursor'])) : null,
            'stats'          => $stats,
            'active_type'    => $type,
        ]);
    }

    /**
     * API: Get notifications as JSON (for AJAX/infinite scroll).
     */
    public function api(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json($this->errorHandler->toArray(401, 'Sesión expirada'), 401);
            return;
        }

        $userId = $this->auth->userId();
        $type = $request->input('type', '');

        $filters = [];
        if (!empty($type)) {
            $filters['type'] = $type;
        }

        $cursor = null;
        if ($request->input('cursor')) {
            $cursorData = json_decode(base64_decode($request->input('cursor')), true);
            if ($cursorData) {
                $cursor = $cursorData;
            }
        }

        $result = $this->notificationService->getByUser($userId, $filters, $cursor, 20);

        $items = array_map(function ($n) {
            return [
                'id'          => $n->id,
                'text'        => $n->getText(),
                'url'         => $n->getUrl(),
                'icon'        => $n->getIconClass(),
                'color'       => $n->getColorClass(),
                'is_read'     => $n->isRead,
                'from_user'   => $n->fromUsername,
                'from_avatar' => $n->fromAvatar,
                'created_at'  => $n->createdAt,
                'date_text'   => $this->relativeTime($n->createdAt),
                'type'        => $n->type,
                'target_type' => $n->targetType,
            ];
        }, $result['items']);

        $response->json([
            'items'       => $items,
            'next_cursor' => $result['next_cursor'] ? base64_encode(json_encode($result['next_cursor'])) : null,
        ]);
    }

    /**
     * API: Get unread count for badge.
     */
    public function unread(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['count' => 0]);
            return;
        }

        $count = $this->notificationService->getUnreadCount($this->auth->userId());
        $response->json(['count' => $count]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json($this->errorHandler->toArray(401, 'Sesión expirada'), 401);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            $response->status(400)->json(['error' => 'Invalid notification ID']);
            return;
        }

        $this->notificationService->markRead($id, $this->auth->userId());
        $response->json(['ok' => true]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllRead(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json($this->errorHandler->toArray(401, 'Sesión expirada'), 401);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $this->notificationService->markAllRead($this->auth->userId());
        $response->json(['ok' => true]);
    }

    /**
     * Delete a notification.
     */
    public function delete(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json($this->errorHandler->toArray(401, 'Sesión expirada'), 401);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $response->status(400)->json(['error' => 'Invalid notification ID']);
            return;
        }

        $this->notificationService->delete($id, $this->auth->userId());
        $response->json(['ok' => true]);
    }

    private function relativeTime(int $timestamp): string
    {
        $diff = time() - $timestamp;

        if ($diff < 60) return 'ahora';
        if ($diff < 3600) return floor($diff / 60) . 'm';
        if ($diff < 86400) return floor($diff / 3600) . 'h';
        if ($diff < 604800) return floor($diff / 86400) . 'd';
        if ($diff < 2592000) return floor($diff / 604800) . 'sem';
        return date('d/m/Y', $timestamp);
    }
}
