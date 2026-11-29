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
use App\Domain\Entities\Comment;
use App\Domain\Entities\Member;

final class CommentRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function getLatest(int $limit = 10): array
    {
        $sql = "SELECT c.id, c.post_id, c.user_id, c.body, c.created_at,
                       m.username, m.role, r.name AS rank_name, mc.avatar,
                       p.title AS post_title, p.slug AS post_slug
                FROM @comments c
                INNER JOIN @members m ON c.user_id = m.id
                LEFT JOIN @ranks r ON r.id = m.rank_id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                INNER JOIN @posts p ON c.post_id = p.id
                WHERE c.status = 'approved'
                ORDER BY c.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['limit' => $limit]);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Últimos comentarios aprobados de un usuario (sidebar del perfil).
     *
     * @return Comment[] Entidades hidratadas (incluye username, postTitle, postSlug y time_ago)
     */
    public function getLatestByUser(int $userId, int $limit = 5): array
    {
        $sql = "SELECT c.id, c.post_id, c.user_id, c.body, c.created_at,
                       m.username, m.role, r.name AS rank_name, mc.avatar,
                       p.title AS post_title, p.slug AS post_slug
                FROM @comments c
                INNER JOIN @members m ON c.user_id = m.id
                LEFT JOIN @ranks r ON r.id = m.rank_id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                INNER JOIN @posts p ON c.post_id = p.id
                WHERE c.user_id = :user_id
                  AND c.status = 'approved'
                ORDER BY c.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['user_id' => $userId, 'limit' => $limit]);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Get comments for a post with cursor-based pagination
     *
     * @param int $postId
     * @param array|null $cursor Cursor with 'id' and 'created_at'
     * @param int $limit Number of comments per page
     * @return array{items: Comment[], has_more: bool}
     */
    public function getByPost(int $postId, ?array $cursor = null, int $limit = 10): array
    {
        $where = "c.post_id = :post_id AND c.status = 'approved'";
        $params = ['post_id' => $postId, 'limit' => $limit + 1];

        if ($cursor !== null) {
            $where .= " AND (c.created_at < :cursor_date OR (c.created_at = :cursor_date2 AND c.id < :cursor_id))";
            $params['cursor_date'] = $cursor['created_at'];
            $params['cursor_date2'] = $cursor['created_at'];
            $params['cursor_id'] = $cursor['id'];
        }

        $sql = "SELECT c.id, c.post_id, c.user_id, c.parent_id, c.body, c.status, c.points, c.created_at,
                       m.username, m.role, r.name AS rank_name, mc.avatar
                FROM @comments c
                INNER JOIN @members m ON c.user_id = m.id
                LEFT JOIN @ranks r ON r.id = m.rank_id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                WHERE {$where}
                ORDER BY c.created_at ASC, c.id ASC
                LIMIT :limit";

        $stmt = $this->db->query($sql, $params);
        $rows = $stmt->fetchAll();

        // DEBUG: log para ver qué está pasando
        error_log("getByPost postId=$postId, cursor=" . json_encode($cursor) . ", limit=$limit, rows=" . count($rows) . ", hasMore=" . (count($rows) > $limit ? 'true' : 'false'));

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        return [
            'items' => array_map([$this, 'hydrate'], $rows),
            'has_more' => $hasMore,
        ];
    }

    /**
     * Get comments newer than cursor (for prev_cursor pagination)
     *
     * @param int $postId
     * @param array $cursor Cursor with 'id' and 'created_at'
     * @param int $limit Number of comments per page
     * @return array{items: Comment[], has_more: bool}
     */
    public function getByPostNewer(int $postId, array $cursor, int $limit = 10): array
    {
        $where = "c.post_id = :post_id AND c.status = 'approved'
                  AND (c.created_at > :cursor_date OR (c.created_at = :cursor_date2 AND c.id > :cursor_id))";
        $params = [
            'post_id' => $postId,
            'cursor_date' => $cursor['created_at'],
            'cursor_date2' => $cursor['created_at'],
            'cursor_id' => $cursor['id'],
            'limit' => $limit + 1,
        ];

        $sql = "SELECT c.id, c.post_id, c.user_id, c.parent_id, c.body, c.status, c.points, c.created_at,
                       m.username, m.role, r.name AS rank_name, mc.avatar
                FROM @comments c
                INNER JOIN @members m ON c.user_id = m.id
                LEFT JOIN @ranks r ON r.id = m.rank_id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                WHERE {$where}
                ORDER BY c.created_at DESC, c.id DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, $params);
        $rows = $stmt->fetchAll();

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        // Revertir para mostrar en orden ASC (más antiguos primero)
        $rows = array_reverse($rows);

        return [
            'items' => array_map([$this, 'hydrate'], $rows),
            'has_more' => $hasMore,
        ];
    }

    /**
     * Count comments newer than a given comment
     */
    public function countNewer(int $postId, int $createdAt, int $commentId): int
    {
        $sql = "SELECT COUNT(*) as count FROM @comments
                WHERE post_id = :post_id AND status = 'approved'
                AND (created_at > :cursor_date OR (created_at = :cursor_date2 AND id > :cursor_id))";

        $stmt = $this->db->query($sql, [
            'post_id' => $postId,
            'cursor_date' => $createdAt,
            'cursor_date2' => $createdAt,
            'cursor_id' => $commentId,
        ]);

        $row = $stmt->fetch();
        return $row ? (int) $row['count'] : 0;
    }

    /**
     * Get the first comment as cursor (for initial load)
     */
    public function getCommentCursor(int $postId, int $limit = 10): ?array
    {
        $sql = "SELECT c.id, c.created_at
                FROM @comments c
                WHERE c.post_id = :post_id AND c.status = 'approved'
                ORDER BY c.created_at ASC, c.id ASC
                LIMIT 1";

        $stmt = $this->db->query($sql, ['post_id' => $postId]);
        $row = $stmt->fetch();

        return $row ? [
            'id' => (int) $row['id'],
            'created_at' => (int) $row['created_at'],
        ] : null;
    }

    public function create(Comment $comment): int
    {
        return $this->db->insert('comments', [
            'post_id' => $comment->postId,
            'user_id' => $comment->userId,
            'parent_id' => $comment->parentId,
            'body' => $comment->body,
            'status' => $comment->status,
            'points' => $comment->points,
            'created_at' => $comment->createdAt,
            'updated_at' => $comment->updatedAt,
        ]);
    }

    public function findById(int $id): ?Comment
    {
        $row = $this->db->fetch(
            'SELECT c.id, c.post_id, c.user_id, c.parent_id, c.body, c.status, c.points, c.created_at,
                    m.username, m.role, r.name AS rank_name, mc.avatar
             FROM @comments c
             INNER JOIN @members m ON c.user_id = m.id
             LEFT JOIN @ranks r ON r.id = m.rank_id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE c.id = :id',
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Vota un comentario (+1 / -1). Un usuario solo tiene un voto por comentario.
     * Devuelve el nuevo total de puntos.
     */
    public function vote(int $commentId, int $userId, int $points): int
    {
        $points = $points >= 0 ? 1 : -1;

        $this->db->query(
            'INSERT INTO @votes (user_id, target_id, target_type, points, created_at)
             VALUES (:uid, :cid, \'comment\', :pts, :now)
             ON DUPLICATE KEY UPDATE points = VALUES(points)',
            ['uid' => $userId, 'cid' => $commentId, 'pts' => $points, 'now' => time()]
        );

        $this->db->query(
            'UPDATE @comments SET points = (
                SELECT COALESCE(SUM(points), 0) FROM @votes
                WHERE target_type = \'comment\' AND target_id = :vote_cid
             ) WHERE id = :update_cid',
            ['vote_cid' => $commentId, 'update_cid' => $commentId]
        );

        $row = $this->db->fetch('SELECT points FROM @comments WHERE id = :id', ['id' => $commentId]);

        return (int) ($row['points'] ?? 0);
    }

    public function countByPost(int $postId): int
    {
        return $this->db->count('comments', "post_id = :post_id AND status = 'approved'", ['post_id' => $postId]);
    }

    private function hydrate(array $row): Comment
    {
        $comment = new Comment();
        $comment->id = (int) $row['id'];
        $comment->postId = (int) $row['post_id'];
        $comment->userId = (int) $row['user_id'];
        $comment->parentId = isset($row['parent_id']) ? (int) $row['parent_id'] : null;
        $comment->body = $row['body'];
        $comment->status = $row['status'] ?? 'approved';
        $comment->points = (int) ($row['points'] ?? 0);
        $comment->createdAt = (int) $row['created_at'];
        $comment->username = $row['username'] ?? null;
        $comment->role = $row['role'] ?? null;
        $comment->rankName = $row['rank_name'] ?? null;
        $comment->avatar = $row['avatar'] ?? null;
        $comment->avatarUrl = Member::avatarUrl($row['avatar'] ?? null, 64);
        $comment->avatarFallback = Member::avatarFallback($row['avatar'] ?? null, 64);
        $comment->postTitle = $row['post_title'] ?? null;
        $comment->postSlug = $row['post_slug'] ?? null;
        $comment->time_ago = $this->getTimeAgo((int) $row['created_at']);

        return $comment;
    }

    private function getTimeAgo(int $timestamp): string
    {
        $diff = time() - $timestamp;

        if ($diff < 60) return 'ahora mismo';
        if ($diff < 3600) return floor($diff / 60) . ' min';
        if ($diff < 86400) return floor($diff / 3600) . ' h';
        if ($diff < 604800) return floor($diff / 86400) . ' d';
        if ($diff < 2592000) return floor($diff / 604800) . ' sem';
        return date('d M', $timestamp);
    }
}
