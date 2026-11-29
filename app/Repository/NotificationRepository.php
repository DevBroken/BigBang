<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Repository
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Repository;

use App\Database\DatabaseInterface;
use App\Domain\Entities\Notification;

/**
 * Notification Repository
 */
final class NotificationRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function create(Notification $n): int
    {
        return $this->db->insert('notifications', [
            'user_id'      => $n->userId,
            'from_user_id' => $n->fromUserId,
            'type'         => $n->type,
            'target_type'  => $n->targetType,
            'target_id'    => $n->targetId,
            'data'         => $n->data ? json_encode($n->data) : null,
            'is_read'      => 0,
            'created_at'   => $n->createdAt,
        ]);
    }

    public function findById(int $id): ?Notification
    {
        $row = $this->db->fetch(
            "SELECT n.*, m.username AS from_username
             FROM @notifications n
             LEFT JOIN @members m ON n.from_user_id = m.id
             WHERE n.id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Get paginated notifications for a user.
     *
     * @param array{type?: string, is_read?: int} $filters
     * @param array{id: int, created_at: string}|null $cursor
     * @param int $limit
     * @return array{items: Notification[], next_cursor: array|null}
     */
    public function getByUser(int $userId, array $filters = [], ?array $cursor = null, int $limit = 20): array
    {
        $params = ['user_id' => $userId];
        $where = ['n.user_id = :user_id'];

        if (!empty($filters['type'])) {
            $where[] = "n.type = :type";
            $params['type'] = $filters['type'];
        }

        if (isset($filters['is_read'])) {
            $where[] = "n.is_read = :is_read";
            $params['is_read'] = $filters['is_read'] ? 1 : 0;
        }

        if ($cursor !== null) {
            $where[] = "(n.created_at < :cursor_date OR (n.created_at = :cursor_date2 AND n.id < :cursor_id))";
            $params['cursor_date'] = $cursor['created_at'];
            $params['cursor_date2'] = $cursor['created_at'];
            $params['cursor_id'] = $cursor['id'];
        }

        $whereClause = implode(' AND ', $where);
        $params['limit'] = $limit + 1;

        $sql = "SELECT n.*, m.username AS from_username
                FROM @notifications n
                LEFT JOIN @members m ON n.from_user_id = m.id
                WHERE {$whereClause}
                ORDER BY n.created_at DESC, n.id DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, $params);
        $rows = $stmt->fetchAll();

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $items = array_map([$this, 'hydrate'], $rows);

        $nextCursor = null;
        if ($hasMore && !empty($items)) {
            $last = end($items);
            $nextCursor = [
                'id' => $last->id,
                'created_at' => (string) $last->createdAt,
            ];
        }

        return [
            'items' => $items,
            'next_cursor' => $nextCursor,
        ];
    }

    /**
     * Notificaciones nuevas desde un cursor, para entrega en vivo (SSE/polling).
     *
     * Se usan DOS marcas porque las notificaciones agrupadas no crean una fila
     * nueva: actualizan `created_at` y el contador de la fila existente. Con
     * solo `id > after_id` ese cambio nunca llegaría al navegador.
     *
     * @return Notification[]
     */
    public function getSince(int $userId, int $afterId, int $afterTime, int $limit = 50): array
    {
        $stmt = $this->db->query(
            "SELECT n.*, m.username AS from_username
               FROM @notifications n
               LEFT JOIN @members m ON n.from_user_id = m.id
              WHERE n.user_id = :user_id
                AND (n.id > :after_id OR n.created_at > :after_time)
              ORDER BY n.created_at ASC, n.id ASC
              LIMIT :limit",
            [
                'user_id'   => $userId,
                'after_id'  => $afterId,
                'after_time' => $afterTime,
                'limit'     => max(1, min(50, $limit)),
            ]
        );

        return array_map([$this, 'hydrate'], $stmt->fetchAll());
    }

    /**
     * Cursor actual del usuario (último id y timestamp). El cliente lo usa para
     * sembrar su cursor inicial sin disparar toasts de notificaciones antiguas.
     *
     * @return array{id:int, created_at:int}
     */
    public function getLatestCursor(int $userId): array
    {
        $row = $this->db->fetch(
            'SELECT MAX(id) AS max_id, MAX(created_at) AS max_time
             FROM @notifications WHERE user_id = :user_id',
            ['user_id' => $userId]
        );

        if ($row === null || $row['max_id'] === null) {
            return ['id' => 0, 'created_at' => 0];
        }

        // No tomar el created_at del último ID: las notificaciones agrupadas
        // actualizan created_at sin crear fila nueva y provocarían toasts
        // antiguos al recargar.
        return ['id' => (int) $row['max_id'], 'created_at' => (int) $row['max_time']];
    }

    public function getUnreadCount(int $userId): int
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM @notifications WHERE user_id = :user_id AND is_read = 0",
            ['user_id' => $userId]
        );

        return (int) ($result['cnt'] ?? 0);
    }

    public function markAsRead(int $id, int $userId): int
    {
        return $this->db->update(
            'notifications',
            ['is_read' => 1],
            'id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public function markAllAsRead(int $userId): int
    {
        return $this->db->update(
            'notifications',
            ['is_read' => 1],
            'user_id = :user_id AND is_read = 0',
            ['user_id' => $userId]
        );
    }

    public function delete(int $id, int $userId): int
    {
        return $this->db->delete(
            'notifications',
            'id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public function deleteByUser(int $userId): int
    {
        return $this->db->delete('notifications', 'user_id = :user_id', ['user_id' => $userId]);
    }

    /**
     * Find a recent similar notification for grouping.
     * Looks for same type + target within the last hour.
     */
    public function findRecentSimilar(int $userId, string $type, ?string $targetType, ?int $targetId, int $withinSeconds = 3600): ?Notification
    {
        $params = [
            'user_id'   => $userId,
            'type'      => $type,
            'since'     => time() - $withinSeconds,
        ];

        $where = [
            'n.user_id = :user_id',
            'n.type = :type',
            'n.created_at > :since',
        ];

        if ($targetType !== null) {
            $where[] = 'n.target_type = :target_type';
            $params['target_type'] = $targetType;
        } else {
            $where[] = 'n.target_type IS NULL';
        }

        if ($targetId !== null) {
            $where[] = 'n.target_id = :target_id';
            $params['target_id'] = $targetId;
        } else {
            $where[] = 'n.target_id IS NULL';
        }

        $whereClause = implode(' AND ', $where);

        $row = $this->db->fetch(
            "SELECT n.*, m.username AS from_username
             FROM @notifications n
             LEFT JOIN @members m ON n.from_user_id = m.id
             WHERE {$whereClause}
             ORDER BY n.created_at DESC
             LIMIT 1",
            $params
        );

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Increment the group count on a notification and update the users list.
     */
    /**
     * @param array<string,mixed> $existingData Metadatos de la fila agrupada.
     */
    public function incrementGroup(int $notificationId, int $fromUserId, array $users, array $existingData = []): int
    {
        $data = array_merge($existingData, [
            'count' => count($users),
            'users' => $users,
        ]);

        return $this->db->update(
            'notifications',
            [
                'data' => json_encode($data),
                'from_user_id' => $fromUserId,
                // La fila "revive" para que el stream en vivo la reenvíe con el
                // nuevo contador ("X y 2 más...").
                'created_at' => time(),
            ],
            'id = :id',
            ['id' => $notificationId]
        );
    }

    /**
     * Clean old notifications (older than $days days).
     */
    public function cleanOld(int $userId, int $days = 90): int
    {
        $cutoff = time() - ($days * 86400);

        return $this->db->delete(
            'notifications',
            'user_id = :user_id AND created_at < :cutoff',
            ['user_id' => $userId, 'cutoff' => $cutoff]
        );
    }

    /**
     * Enforce max notifications per user (keep newest, delete oldest).
     */
    public function enforceMaxPerUser(int $userId, int $max = 500): void
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM @notifications WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        $total = (int) ($result['cnt'] ?? 0);
        if ($total <= $max) {
            return;
        }

        $toDelete = $total - $max;
        $this->db->query(
            "DELETE FROM @notifications WHERE user_id = :user_id ORDER BY created_at ASC, id ASC LIMIT :limit",
            ['user_id' => $userId, 'limit' => $toDelete]
        );
    }

    /**
     * Get stats for a user.
     */
    public function getStats(int $userId): array
    {
        $row = $this->db->fetch(
            "SELECT
                COUNT(*) AS total,
                SUM(is_read = 0) AS unread,
                SUM(is_read = 1) AS read_count
             FROM @notifications WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        return [
            'total'  => (int) ($row['total'] ?? 0),
            'unread' => (int) ($row['unread'] ?? 0),
            'read'   => (int) ($row['read_count'] ?? 0),
        ];
    }

    private function hydrate(array $row): Notification
    {
        $n = new Notification();
        $n->id = (int) $row['id'];
        $n->userId = (int) $row['user_id'];
        $n->fromUserId = $row['from_user_id'] !== null ? (int) $row['from_user_id'] : null;
        $n->type = $row['type'];
        $n->targetType = $row['target_type'];
        $n->targetId = $row['target_id'] !== null ? (int) $row['target_id'] : null;
        $n->data = $row['data'] !== null ? json_decode($row['data'], true) : null;
        $n->isRead = (bool) $row['is_read'];
        $n->createdAt = (int) $row['created_at'];

        // From JOINs
        $n->fromUsername = $row['from_username'] ?? null;
        $n->fromAvatar = $row['from_avatar'] ?? null;
        $n->targetTitle = $row['target_title'] ?? null;

        return $n;
    }
}
