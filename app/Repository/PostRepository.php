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

use App\Database\DB;
use App\Database\DatabaseInterface;
use App\Domain\Entities\Member;
use App\Domain\Entities\Post;

/**
 * Post Repository with cursor-based pagination
 */
final class PostRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Post
    {
        $row = $this->db->fetch(
            "SELECT * FROM @posts WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug): ?Post
    {
        $row = $this->db->fetch(
            "SELECT p.*, m.username AS author_name, m.role AS author_role,
                    mc.avatar AS author_avatar,
                    c.name AS category_name
             FROM @posts p
             LEFT JOIN @members m ON p.user_id = m.id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             LEFT JOIN @categories c ON p.category_id = c.id
             WHERE p.slug = :slug AND p.status != 'deleted'",
            ['slug' => $slug]
        );

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Get paginated posts using cursor-based pagination
     *
     * @param array{status?: string, category_id?: int, user_id?: int, search?: string, tag?: string} $filters
     * @param array{id: int, created_at: int}|null $cursor Cursor for pagination
     * @param int $limit Number of posts per page
     * @return array{items: Post[], has_more: bool, next_cursor: array{id: int, created_at: int}|null}
     */
    public function paginate(array $filters = [], ?array $cursor = null, int $limit = 10): array
    {
        $params = [];
        $where = ["status != 'deleted'"];

        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        } else {
            $where[] = "status = 'published'";
        }

        if (!empty($filters['category_id'])) {
            $where[] = "category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['user_id'])) {
            $where[] = "user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE :search OR body LIKE :search2)";
            $params['search'] = '%' . $filters['search'] . '%';
            $params['search2'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['tag'])) {
            $where[] = "FIND_IN_SET(:tag, tags)";
            $params['tag'] = $filters['tag'];
        }

        // Cursor-based pagination
        if ($cursor !== null) {
            $where[] = "(created_at < :cursor_date OR (created_at = :cursor_date2 AND id < :cursor_id))";
            $params['cursor_date'] = $cursor['created_at'];
            $params['cursor_date2'] = $cursor['created_at'];
            $params['cursor_id'] = $cursor['id'];
        }

        $whereClause = implode(' AND ', $where);
        $params['limit'] = $limit + 1;

        $sql = "SELECT * FROM @posts
                WHERE {$whereClause}
                ORDER BY created_at DESC, id DESC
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
                'created_at' => $last->createdAt,
            ];
        }

        return [
            'items' => $items,
            'has_more' => $hasMore,
            'next_cursor' => $nextCursor,
        ];
    }

    /**
     * Get posts newer than cursor (for prev_cursor pagination)
     *
     * @param array{id: int, created_at: int} $cursor Cursor for pagination
     * @param array{status?: string, category_id?: int, user_id?: int, search?: string, tag?: string} $filters
     * @param int $limit Number of posts per page
     * @return array{items: Post[], has_more: bool}
     */
    public function paginateNewer(array $cursor, array $filters = [], int $limit = 10): array
    {
        $params = [];
        $where = ["status != 'deleted'"];

        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        } else {
            $where[] = "status = 'published'";
        }

        if (!empty($filters['category_id'])) {
            $where[] = "category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['user_id'])) {
            $where[] = "user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE :search OR body LIKE :search2)";
            $params['search'] = '%' . $filters['search'] . '%';
            $params['search2'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['tag'])) {
            $where[] = "FIND_IN_SET(:tag, tags)";
            $params['tag'] = $filters['tag'];
        }

        // Cursor-based pagination (newer)
        $where[] = "(created_at > :cursor_date OR (created_at = :cursor_date2 AND id > :cursor_id))";
        $params['cursor_date'] = $cursor['created_at'];
        $params['cursor_date2'] = $cursor['created_at'];
        $params['cursor_id'] = $cursor['id'];

        $whereClause = implode(' AND ', $where);
        $params['limit'] = $limit + 1;

        $sql = "SELECT * FROM @posts
                WHERE {$whereClause}
                ORDER BY created_at DESC, id DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, $params);
        $rows = $stmt->fetchAll();

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        // Revertir para mostrar en orden DESC (más nuevos primero)
        $rows = array_reverse($rows);

        $items = array_map([$this, 'hydrate'], $rows);

        return [
            'items' => $items,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Count posts newer than a given post
     */
    public function countNewer(array $filters, int $createdAt, int $postId): int
    {
        $params = [];
        $where = ["status != 'deleted'"];

        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        } else {
            $where[] = "status = 'published'";
        }

        if (!empty($filters['category_id'])) {
            $where[] = "category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['user_id'])) {
            $where[] = "user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE :search OR body LIKE :search2)";
            $params['search'] = '%' . $filters['search'] . '%';
            $params['search2'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['tag'])) {
            $where[] = "FIND_IN_SET(:tag, tags)";
            $params['tag'] = $filters['tag'];
        }

        $where[] = "(created_at > :cursor_date OR (created_at = :cursor_date2 AND id > :cursor_id))";
        $params['cursor_date'] = $createdAt;
        $params['cursor_date2'] = $createdAt;
        $params['cursor_id'] = $postId;

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT COUNT(*) as count FROM @posts WHERE {$whereClause}";
        $stmt = $this->db->query($sql, $params);
        $row = $stmt->fetch();

        return $row ? (int) $row['count'] : 0;
    }

    /**
     * Get latest published posts
     */
    public function getLatest(int $limit = 10): array
    {
        $sql = "SELECT p.*, m.username AS author_name, m.role AS author_role, mc.avatar AS author_avatar, c.name AS category_name, c.color AS category_color
                FROM @posts p
                LEFT JOIN @members m ON p.user_id = m.id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                LEFT JOIN @categories c ON p.category_id = c.id
                WHERE p.status = 'published'
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['limit' => $limit]);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Get sticky/pinned posts
     */
    public function getSticky(int $limit = 5): array
    {
        $sql = "SELECT p.*, m.username AS author_name, m.role AS author_role, mc.avatar AS author_avatar
                FROM @posts p
                LEFT JOIN @members m ON p.user_id = m.id
                LEFT JOIN @member_config mc ON mc.user_id = m.id
                WHERE p.status = 'published' AND p.is_sticky = 1
                ORDER BY p.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['limit' => $limit]);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    public function create(Post $post): int
    {
        return $this->db->insert('posts', [
            'user_id' => $post->userId,
            'category_id' => $post->categoryId,
            'title' => $post->title,
            'slug' => $post->slug,
            'body' => $post->body,
            'excerpt' => $post->excerpt,
            'cover' => $post->cover,
            'status' => $post->status,
            'is_sticky' => $post->isSticky ? 1 : 0,
            'is_locked' => $post->isLocked ? 1 : 0,
            'is_private' => $post->isPrivate ? 1 : 0,
            'tags' => $post->tags,
            'meta_title' => $post->metaTitle,
            'meta_description' => $post->metaDescription,
            'published_at' => $post->publishedAt,
            'created_at' => $post->createdAt,
            'updated_at' => $post->updatedAt,
        ]);
    }

    public function update(Post $post): int
    {
        return $this->db->update(
            'posts',
            [
                'category_id' => $post->categoryId,
                'title' => $post->title,
                'slug' => $post->slug,
                'body' => $post->body,
                'excerpt' => $post->excerpt,
                'cover' => $post->cover,
                'status' => $post->status,
                'is_sticky' => $post->isSticky ? 1 : 0,
                'is_locked' => $post->isLocked ? 1 : 0,
                'is_private' => $post->isPrivate ? 1 : 0,
                'tags' => $post->tags,
                'meta_title' => $post->metaTitle,
                'meta_description' => $post->metaDescription,
                'published_at' => $post->publishedAt,
                'updated_at' => $post->updatedAt,
            ],
            'id = :id',
            ['id' => $post->id]
        );
    }

    public function softDelete(int $id): int
    {
        return $this->db->update(
            'posts',
            ['status' => 'deleted', 'deleted_at' => time()],
            'id = :id',
            ['id' => $id]
        );
    }

    public function restore(int $id): int
    {
        return $this->db->update(
            'posts',
            ['status' => 'draft', 'deleted_at' => null],
            'id = :id',
            ['id' => $id]
        );
    }

    public function publish(int $id): int
    {
        return $this->db->update(
            'posts',
            ['status' => 'published', 'published_at' => time()],
            'id = :id',
            ['id' => $id]
        );
    }

    public function incrementViews(int $id): int
    {
        return DB::increment('posts', 'views_count', 'id = :id', ['id' => $id]);
    }

    /**
     * Registra una visita única al post en las últimas 24h: por user_id si
     * hay sesión, por IP (hasheada) si es visitante. Solo suma a
     * views_count cuando la visita es nueva.
     */
    public function recordView(int $postId, ?int $userId, string $ip): bool
    {
        $now = time();
        $since = $now - 86400;
        $visitorHash = hash('sha256', $userId !== null ? 'user:' . $userId : 'ip:' . $ip);

        $existing = $this->db->fetch(
            'SELECT id FROM @post_views
             WHERE post_id = :post_id AND visitor_hash = :visitor_hash AND created_at >= :since
             LIMIT 1',
            ['post_id' => $postId, 'visitor_hash' => $visitorHash, 'since' => $since]
        );
        if ($existing !== null) {
            return false;
        }

        // Borra el registro caducado de este visitante para acotar la tabla.
        $this->db->delete(
            'post_views',
            'post_id = :post_id AND visitor_hash = :visitor_hash AND created_at < :since',
            ['post_id' => $postId, 'visitor_hash' => $visitorHash, 'since' => $since]
        );

        $this->db->insert('post_views', [
            'post_id' => $postId,
            'user_id' => $userId,
            'visitor_hash' => $visitorHash,
            'created_at' => $now,
        ]);

        $this->incrementViews($postId);

        return true;
    }

    public function incrementCommentsCount(int $id): int
    {
        return DB::increment('posts', 'comments_count', 'id = :id', ['id' => $id]);
    }

    public function decrementCommentsCount(int $id): int
    {
        return DB::decrement('posts', 'comments_count', 'id = :id', ['id' => $id]);
    }

    public function countPublished(): int
    {
        return $this->db->count('posts', "status = 'published'");
    }

    public function updateStatus(int $id, string $status): int
    {
        return $this->db->update(
            'posts',
            ['status' => $status, 'updated_at' => time()],
            'id = :id',
            ['id' => $id]
        );
    }

    public function toggleSticky(int $id): int
    {
        return $this->db->query(
            "UPDATE @posts SET is_sticky = IF(is_sticky = 1, 0, 1) WHERE id = :id",
            ['id' => $id]
        )->rowCount();
    }

    public function toggleLocked(int $id): int
    {
        return $this->db->query(
            "UPDATE @posts SET is_locked = IF(is_locked = 1, 0, 1) WHERE id = :id",
            ['id' => $id]
        )->rowCount();
    }

    public function paginateAdmin(array $filters = [], ?array $cursor = null, int $limit = 20): array
    {
        $params = [];
        $where = ["status != 'deleted'"];

        if (!empty($filters['all_statuses'])) {
            $where = [];
        } elseif (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if ($cursor !== null) {
            $where[] = "(created_at < :cursor_date OR (created_at = :cursor_date2 AND id < :cursor_id))";
            $params['cursor_date'] = $cursor['created_at'];
            $params['cursor_date2'] = $cursor['created_at'];
            $params['cursor_id'] = $cursor['id'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $params['limit'] = $limit + 1;

        $sql = "SELECT p.*, m.username AS author_name
                FROM @posts p
                LEFT JOIN @members m ON p.user_id = m.id
                {$whereClause}
                ORDER BY p.created_at DESC, p.id DESC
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
                'created_at' => $last->createdAt,
            ];
        }

        return [
            'items' => $items,
            'next_cursor' => $nextCursor,
        ];
    }

    public function existsBySlug(string $slug): bool
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as cnt FROM @posts WHERE slug = :slug",
            ['slug' => $slug]
        );
        return ($result['cnt'] ?? 0) > 0;
    }

    public function getTop(int $limit = 5, string $period = 'day'): array
    {
        $where = "p.status = 'published'";
        $params = ['limit' => $limit];

        switch ($period) {
            case 'week':
                $where .= " AND p.created_at >= :period_start";
                $params['period_start'] = time() - 604800;
                break;
            case 'month':
                $where .= " AND p.created_at >= :period_start";
                $params['period_start'] = time() - 2592000;
                break;
            case 'all':
                break;
            default: // day
                $where .= " AND p.created_at >= :period_start";
                $params['period_start'] = time() - 86400;
                break;
        }

        $sql = "SELECT p.id, p.title, p.slug, p.points, p.created_at
                FROM @posts p
                WHERE {$where}
                ORDER BY p.points DESC, p.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function countFollowers(int $postId): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM @follows WHERE target_id = :pid AND type = \'post\'',
            ['pid' => $postId]
        );

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Posts publicados relacionados (misma categoría, excluyendo el actual).
     *
     * @return Post[]
     */
    public function getRelated(int $postId, ?int $categoryId, int $limit = 5): array
    {
        $params = ['exclude' => $postId, 'limit' => $limit];
        $where = 'p.id != :exclude AND p.status = \'published\'';

        if ($categoryId !== null && $categoryId > 0) {
            $where .= ' AND p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $sql = "SELECT p.* FROM @posts p WHERE {$where}
                ORDER BY p.points DESC, p.created_at DESC LIMIT :limit";
        $rows = $this->db->query($sql, $params)->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    public function getUserPostCursor(int $userId, int $offset): ?Post
    {
        $sql = "SELECT * FROM @posts
                WHERE user_id = :user_id AND status = 'published'
                ORDER BY created_at DESC, id DESC
                LIMIT 1 OFFSET :offset";

        $stmt = $this->db->query($sql, ['user_id' => $userId, 'offset' => $offset]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function isFavorite(int $postId, int $userId): bool
    {
        return $this->db->fetch(
            'SELECT id FROM @favorites WHERE post_id = :pid AND user_id = :uid',
            ['pid' => $postId, 'uid' => $userId]
        ) !== null;
    }

    /**
     * @return array{favorite:bool, count:int}
     */
    public function toggleFavorite(int $postId, int $userId): array
    {
        if ($this->isFavorite($postId, $userId)) {
            $this->db->delete(
                'favorites',
                'post_id = :pid AND user_id = :uid',
                ['pid' => $postId, 'uid' => $userId]
            );
            $favorite = false;
        } else {
            $this->db->insert('favorites', [
                'post_id' => $postId,
                'user_id' => $userId,
                'created_at' => time(),
            ]);
            $favorite = true;
        }

        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM @favorites WHERE post_id = :pid',
            ['pid' => $postId]
        );
        $count = (int) ($row['cnt'] ?? 0);

        $this->db->query(
            'UPDATE @posts SET favorites_count = :cnt WHERE id = :pid',
            ['cnt' => $count, 'pid' => $postId]
        );

        return ['favorite' => $favorite, 'count' => $count];
    }

    public function myVote(int $postId, int $userId): int
    {
        $row = $this->db->fetch(
            'SELECT points FROM @votes WHERE target_id = :pid AND target_type = \'post\' AND user_id = :uid',
            ['pid' => $postId, 'uid' => $userId]
        );

        return (int) ($row['points'] ?? 0);
    }

    /**
     * Vota un post (+1 / -1). Cambiar de sentido reemplaza el voto anterior.
     *
     * @return array{points:int, my_vote:int}
     */
    public function vote(int $postId, int $userId, int $points): array
    {
        $points = max(-1, min(1, $points));

        if ($points === 0) {
            $this->db->delete(
                'votes',
                'user_id = :uid AND target_id = :pid AND target_type = \'post\'',
                ['uid' => $userId, 'pid' => $postId]
            );
        } else {
            $this->db->query(
                'INSERT INTO @votes (user_id, target_id, target_type, points, created_at)
                 VALUES (:uid, :pid, \'post\', :pts, :now)
                 ON DUPLICATE KEY UPDATE points = VALUES(points)',
                ['uid' => $userId, 'pid' => $postId, 'pts' => $points, 'now' => time()]
            );
        }

        $row = $this->db->fetch(
            'SELECT COALESCE(SUM(points), 0) AS total FROM @votes
             WHERE target_id = :vote_pid AND target_type = \'post\'',
            ['vote_pid' => $postId]
        );
        $total = (int) ($row['total'] ?? 0);

        $this->db->query(
            'UPDATE @posts SET points = :total_points WHERE id = :update_pid',
            ['total_points' => $total, 'update_pid' => $postId]
        );

        return ['points' => $total, 'my_vote' => $points === 0 ? $this->myVote($postId, $userId) : $points];
    }

    private function hydrate(array $row): Post
    {
        $post = new Post();
        $post->id = (int) $row['id'];
        $post->userId = (int) $row['user_id'];
        $post->categoryId = $row['category_id'] !== null ? (int) $row['category_id'] : null;
        $post->title = $row['title'];
        $post->slug = $row['slug'];
        $post->body = $row['body'];
        $post->excerpt = $row['excerpt'];
        $post->cover = $row['cover'];
        $post->status = $row['status'];
        $post->isSticky = (bool) $row['is_sticky'];
        $post->isLocked = (bool) $row['is_locked'];
        $post->isPrivate = (bool) $row['is_private'];
        $post->points = (int) $row['points'];
        $post->viewsCount = (int) $row['views_count'];
        $post->commentsCount = (int) $row['comments_count'];
        $post->favoritesCount = (int) $row['favorites_count'];
        $post->sharesCount = (int) $row['shares_count'];
        $post->tags = $row['tags'];
        $post->metaTitle = $row['meta_title'];
        $post->metaDescription = $row['meta_description'];
        $post->publishedAt = $row['published_at'] !== null ? (int) $row['published_at'] : null;
        $post->createdAt = (int) $row['created_at'];
        $post->updatedAt = (int) $row['updated_at'];
        $post->deletedAt = $row['deleted_at'] !== null ? (int) $row['deleted_at'] : null;

        // Author info from JOIN
        $post->authorName = $row['author_name'] ?? null;
        $post->authorRole = $row['author_role'] ?? null;
        $post->authorAvatar = $row['author_avatar'] ?? null;
        $post->authorAvatarUrl = Member::avatarUrl($row['author_avatar'] ?? null, 64);
        $post->authorAvatarFallback = Member::avatarFallback($row['author_avatar'] ?? null, 64);

        // Category info from JOIN
        $post->categoryName = $row['category_name'] ?? null;
        $post->categoryColor = $row['category_color'] ?? null;

        return $post;
    }
}
