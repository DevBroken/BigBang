<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Services
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Services;

use App\Domain\Entities\Notification;
use App\Repository\NotificationRepository;

/**
 * Notification Service
 *
 * High-level API for creating, reading, and managing notifications.
 * Handles grouping, live push, and cleanup.
 */
final class NotificationService
{
    private NotificationRepository $repo;

    public function __construct(NotificationRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Send a notification to a user.
     * If a similar recent notification exists, groups them instead of creating a new one.
     */
    public function notify(int $userId, int $fromUserId, string $type, ?string $targetType = null, ?int $targetId = null, array $extra = []): int
    {
        // Don't notify yourself
        if ($userId === $fromUserId) {
            return 0;
        }

        // Try to group with a recent similar notification
        $groupable = !in_array($type, ['user_followed', 'user_unfollowed', 'system_announcement', 'system_warning', 'system_rankup'], true);

        if ($groupable) {
            $existing = $this->repo->findRecentSimilar($userId, $type, $targetType, $targetId);
            if ($existing !== null) {
                // Increment the group
                $data = $existing->data ?? ['count' => 1, 'users' => []];
                $count = ($data['count'] ?? 1) + 1;
                $users = $data['users'] ?? [];
                $users[] = $fromUserId;
                // Keep unique users
                $users = array_unique($users);

                $this->repo->incrementGroup($existing->id, $fromUserId, $users, $data);
                return $existing->id;
            }
        }

        // Create new notification
        $n = new Notification();
        $n->userId = $userId;
        $n->fromUserId = $fromUserId;
        $n->type = $type;
        $n->targetType = $targetType;
        $n->targetId = $targetId;
        $n->data = !empty($extra) ? $extra : null;
        $n->isRead = false;
        $n->createdAt = time();

        $id = $this->repo->create($n);

        // Enforce max per user (every 100 new notifications)
        if ($id % 100 === 0) {
            $this->repo->enforceMaxPerUser($userId);
        }

        return $id;
    }

    /**
     * Send notifications to multiple users.
     *
     * @param int[] $userIds
     */
    public function broadcastToUsers(array $userIds, int $fromUserId, string $type, ?string $targetType = null, ?int $targetId = null, array $extra = []): void
    {
        foreach ($userIds as $userId) {
            $this->notify((int) $userId, $fromUserId, $type, $targetType, $targetId, $extra);
        }
    }

    /**
     * Avisa de una denuncia nueva a todo el personal con permiso de
     * moderación (admin.reports), enlazando a la sección del panel.
     *
     * @param int[] $staffIds
     */
    public function notifyReportCreated(array $staffIds, int $reportId, int $fromUserId): void
    {
        $this->broadcastToUsers($staffIds, $fromUserId, 'report_created', 'report', $reportId);
    }

    /**
     * Send a system notification to a user.
     */
    public function systemNotify(int $userId, string $type, string $text): int
    {
        return $this->notify($userId, 0, $type, null, null, ['text' => $text]);
    }

    /**
     * Get paginated notifications for a user.
     */
    public function getByUser(int $userId, array $filters = [], ?array $cursor = null, int $limit = 20): array
    {
        return $this->repo->getByUser($userId, $filters, $cursor, $limit);
    }

    /**
     * @return Notification[]
     */
    public function getSince(int $userId, int $afterId, int $afterTime, int $limit = 50): array
    {
        return $this->repo->getSince($userId, $afterId, $afterTime, $limit);
    }

    /**
     * @return array{id:int, created_at:int}
     */
    public function getLatestCursor(int $userId): array
    {
        return $this->repo->getLatestCursor($userId);
    }

    /**
     * Get unread count for badge.
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->repo->getUnreadCount($userId);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(int $id, int $userId): int
    {
        return $this->repo->markAsRead($id, $userId);
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllRead(int $userId): int
    {
        return $this->repo->markAllAsRead($userId);
    }

    /**
     * Delete a notification.
     */
    public function delete(int $id, int $userId): int
    {
        return $this->repo->delete($id, $userId);
    }

    /**
     * Get notification stats.
     */
    public function getStats(int $userId): array
    {
        return $this->repo->getStats($userId);
    }

    /**
     * Clean old notifications.
     */
    public function cleanOld(int $userId, int $days = 90): int
    {
        return $this->repo->cleanOld($userId, $days);
    }
}
