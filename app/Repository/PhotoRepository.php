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
use App\Domain\Entities\Member;
use App\Domain\Entities\Photo;

final class PhotoRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Photo
    {
        $row = $this->db->fetch(
            "SELECT p.*, m.username AS author_name, mc.avatar AS author_avatar FROM @photos p
             LEFT JOIN @members m ON p.user_id = m.id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE p.id = :id LIMIT 1",
            ['id' => $id]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * @return Photo[]
     */
    public function latest(int $limit, ?int $cursor = null): array
    {
        $sql = "SELECT p.*, m.username AS author_name, mc.avatar AS author_avatar FROM @photos p
                LEFT JOIN @members m ON p.user_id = m.id
             LEFT JOIN @member_config mc ON mc.user_id = m.id";
        $params = [];
        if ($cursor !== null && $cursor > 0) {
            $sql .= " WHERE p.id < :cursor";
            $params['cursor'] = $cursor;
        }
        $sql .= " ORDER BY p.id DESC LIMIT :lim";
        $params['lim'] = $limit;

        return array_map([$this, 'hydrate'], $this->db->fetchAll($sql, $params));
    }

    /**
     * @return Photo[]
     */
    public function byUser(int $userId, int $limit, ?int $cursor = null): array
    {
        $sql = "SELECT p.*, m.username AS author_name, mc.avatar AS author_avatar FROM @photos p
                LEFT JOIN @members m ON p.user_id = m.id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
                WHERE p.user_id = :uid";
        $params = ['uid' => $userId];
        if ($cursor !== null && $cursor > 0) {
            $sql .= " AND p.id < :cursor";
            $params['cursor'] = $cursor;
        }
        $sql .= " ORDER BY p.id DESC LIMIT :lim";
        $params['lim'] = $limit;

        return array_map([$this, 'hydrate'], $this->db->fetchAll($sql, $params));
    }

    /**
     * @return Photo[]
     */
    public function favoritesByUser(int $userId, int $limit, ?int $cursor = null): array
    {
        $sql = "SELECT p.*, m.username AS author_name FROM @photo_favorites f
                JOIN @photos p ON p.id = f.photo_id
                LEFT JOIN @members m ON p.user_id = m.id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
                WHERE f.user_id = :uid";
        $params = ['uid' => $userId];
        if ($cursor !== null && $cursor > 0) {
            $sql .= " AND p.id < :cursor";
            $params['cursor'] = $cursor;
        }
        $sql .= " ORDER BY f.created_at DESC, p.id DESC LIMIT :lim";
        $params['lim'] = $limit;

        return array_map([$this, 'hydrate'], $this->db->fetchAll($sql, $params));
    }

    /**
     * @param int[] $photoIds
     * @return int[]
     */
    public function favoriteIds(int $userId, array $photoIds): array
    {
        $photoIds = array_values(array_filter(array_map('intval', $photoIds)));
        if ($userId <= 0 || $photoIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($photoIds), '?'));
        $params = array_merge([$userId], $photoIds);
        $rows = $this->db->fetchAll(
            "SELECT photo_id FROM @photo_favorites WHERE user_id = ? AND photo_id IN ({$placeholders})",
            $params
        );

        return array_map(static fn (array $row): int => (int) $row['photo_id'], $rows);
    }

    public function create(Photo $photo): int
    {
        return $this->db->insert('photos', [
            'user_id' => $photo->user_id,
            'title' => $photo->title,
            'description' => $photo->description,
            'path' => $photo->path,
            'mime' => $photo->mime,
            'width' => $photo->width,
            'height' => $photo->height,
            'allow_downloads' => $photo->allow_downloads ? 1 : 0,
            'storage' => $photo->storage,
            'storage_meta' => $photo->storage_meta === null
                ? null
                : json_encode($photo->storage_meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    /** Edita los metadatos de la foto (solo su autor). */
    public function updateData(int $id, int $userId, string $title, ?string $description, bool $allowDownloads): int
    {
        return $this->db->update('photos', [
            'title' => $title,
            'description' => $description,
            'allow_downloads' => $allowDownloads ? 1 : 0,
        ], 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }

    public function delete(int $id, int $userId): int
    {
        return $this->db->delete('photos', 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }

    public function isFavorite(int $photoId, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $row = $this->db->fetch(
            'SELECT photo_id FROM @photo_favorites WHERE photo_id = :p AND user_id = :u',
            ['p' => $photoId, 'u' => $userId]
        );

        return $row !== null;
    }

    /**
     * @return array{favorite:bool,count:int}
     */
    public function toggleFavorite(int $photoId, int $userId): array
    {
        $wasFavorite = $this->isFavorite($photoId, $userId);

        if ($wasFavorite) {
            $this->db->delete('photo_favorites', 'photo_id = :p AND user_id = :u', ['p' => $photoId, 'u' => $userId]);
            $this->db->query(
                'UPDATE @photos SET favorites_count = GREATEST(0, favorites_count - 1) WHERE id = :id',
                ['id' => $photoId]
            );
        } else {
            $this->db->insert('photo_favorites', ['photo_id' => $photoId, 'user_id' => $userId]);
            $this->db->query(
                'UPDATE @photos SET favorites_count = favorites_count + 1 WHERE id = :id',
                ['id' => $photoId]
            );
        }

        $row = $this->db->fetch('SELECT favorites_count FROM @photos WHERE id = :id', ['id' => $photoId]);

        return [
            'favorite' => !$wasFavorite,
            'count' => (int) ($row['favorites_count'] ?? 0),
        ];
    }

    public function isVoted(int $photoId, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $row = $this->db->fetch(
            'SELECT photo_id FROM @photo_votes WHERE photo_id = :p AND user_id = :u',
            ['p' => $photoId, 'u' => $userId]
        );

        return $row !== null;
    }

    /**
     * Votar = dar/quitar un voto (uno por usuario, como los favoritos).
     *
     * @return array{voted:bool,count:int}
     */
    public function toggleVote(int $photoId, int $userId): array
    {
        $wasVoted = $this->isVoted($photoId, $userId);

        if ($wasVoted) {
            $this->db->delete('photo_votes', 'photo_id = :p AND user_id = :u', ['p' => $photoId, 'u' => $userId]);
            $this->db->query(
                'UPDATE @photos SET votes_count = GREATEST(0, votes_count - 1) WHERE id = :id',
                ['id' => $photoId]
            );
        } else {
            $this->db->insert('photo_votes', ['photo_id' => $photoId, 'user_id' => $userId]);
            $this->db->query(
                'UPDATE @photos SET votes_count = votes_count + 1 WHERE id = :id',
                ['id' => $photoId]
            );
        }

        $row = $this->db->fetch('SELECT votes_count FROM @photos WHERE id = :id', ['id' => $photoId]);

        return [
            'voted' => !$wasVoted,
            'count' => (int) ($row['votes_count'] ?? 0),
        ];
    }

    public function countAll(): int
    {
        $row = $this->db->fetch('SELECT COUNT(*) AS cnt FROM @photos');

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Fotos para el panel de administración, con búsqueda opcional por
     * título o autor. Sin OFFSET: se limita la página a una cantidad fija.
     *
     * @return Photo[]
     */
    public function paginateAdmin(?string $search = null, int $limit = 50): array
    {
        $sql = "SELECT p.*, m.username AS author_name, mc.avatar AS author_avatar FROM @photos p
                LEFT JOIN @members m ON p.user_id = m.id
                LEFT JOIN @member_config mc ON mc.user_id = m.id";
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $sql .= " WHERE p.title LIKE :q OR m.username LIKE :q2";
            $like = '%' . trim($search) . '%';
            $params['q'] = $like;
            $params['q2'] = $like;
        }

        $sql .= ' ORDER BY p.id DESC LIMIT :lim';
        $params['lim'] = max(1, min(100, $limit));

        return array_map([$this, 'hydrate'], $this->db->fetchAll($sql, $params));
    }

    public function addComment(int $photoId, int $userId, string $body): int
    {
        $id = $this->db->insert('photo_comments', [
            'photo_id' => $photoId,
            'user_id' => $userId,
            'body' => trim($body),
            'created_at' => time(),
        ]);
        $this->db->query(
            'UPDATE @photos SET comments_count = comments_count + 1 WHERE id = :id',
            ['id' => $photoId]
        );

        return $id;
    }

    /**
     * Comentarios de una foto, de los más antiguos a los más nuevos,
     * con el mismo formato que los de los shouts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function commentsByPhoto(int $photoId, int $limit = 100): array
    {
        $rows = $this->db->fetchAll(
            "SELECT c.id, c.body, c.created_at, m.username, mc.avatar
             FROM @photo_comments c
             INNER JOIN @members m ON m.id = c.user_id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE c.photo_id = :pid
             ORDER BY c.created_at ASC, c.id ASC
             LIMIT :limit",
            ['pid' => $photoId, 'limit' => max(1, min(100, $limit))]
        );

        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'body' => (string) ($row['body'] ?? ''),
            'createdAt' => (int) ($row['created_at'] ?? 0),
            'timeAgo' => self::timeAgo((int) ($row['created_at'] ?? 0)),
            'username' => (string) ($row['username'] ?? ''),
            'profileUrl' => '/perfil/' . (string) ($row['username'] ?? ''),
            'avatarUrl' => Member::avatarUrl($row['avatar'] ?? null, 64),
            'avatarFallback' => Member::avatarFallback($row['avatar'] ?? null, 64),
        ], $rows);
    }

    /**
     * @return array<int, array{slug:string,name:string}>
     */
    public function getReportReasons(): array
    {
        try {
            return $this->db->fetchAll(
                'SELECT slug, name FROM @report_reasons WHERE is_active = 1 ORDER BY sort_order ASC'
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Denuncia una foto en la tabla `reports` compartida (tipo «photo»).
     * Devuelve el ID de la denuncia creada (0 si no se pudo).
     */
    public function reportPhoto(int $reporterId, int $photoId, string $reasonSlug, string $description): int
    {
        $targetType = $this->db->fetch(
            "SELECT id FROM @report_target_types WHERE slug = 'photo' LIMIT 1"
        );
        $reason = $this->db->fetch(
            'SELECT id FROM @report_reasons WHERE slug = :slug AND is_active = 1 LIMIT 1',
            ['slug' => $reasonSlug]
        );

        if ($targetType === null || $reason === null) {
            return 0;
        }

        return $this->db->insert('reports', [
            'reporter_id' => $reporterId,
            'target_type_id' => (int) $targetType['id'],
            'target_id' => $photoId,
            'reason_id' => (int) $reason['id'],
            'description' => $description !== '' ? $description : null,
            'status' => 'pending',
        ]);
    }

    public static function timeAgo(int $timestamp): string
    {
        $diff = time() - $timestamp;

        if ($diff < 60) return 'ahora mismo';
        if ($diff < 3600) return floor($diff / 60) . ' min';
        if ($diff < 86400) return floor($diff / 3600) . ' h';
        if ($diff < 604800) return floor($diff / 86400) . ' d';
        if ($diff < 2592000) return floor($diff / 604800) . ' sem';
        return date('d M', $timestamp);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Photo
    {
        return Photo::fromArray([
            'id' => (int) ($row['id'] ?? 0),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'description' => $row['description'] ?? null,
            'path' => (string) ($row['path'] ?? ''),
            'mime' => (string) ($row['mime'] ?? ''),
            'width' => isset($row['width']) ? (int) $row['width'] : null,
            'height' => isset($row['height']) ? (int) $row['height'] : null,
            'favorites_count' => (int) ($row['favorites_count'] ?? 0),
            'votes_count' => (int) ($row['votes_count'] ?? 0),
            'comments_count' => (int) ($row['comments_count'] ?? 0),
            'allow_downloads' => (bool) ($row['allow_downloads'] ?? false),
            'storage' => (string) ($row['storage'] ?? 'local'),
            'storage_meta' => isset($row['storage_meta']) && is_array($row['storage_meta'])
                ? $row['storage_meta']
                : (isset($row['storage_meta']) && is_string($row['storage_meta'])
                    ? (json_decode($row['storage_meta'], true) ?: null)
                    : null),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'author_name' => $row['author_name'] ?? null,
            'author_avatar_url' => Member::avatarUrl($row['author_avatar'] ?? null, 64),
            'author_avatar_fallback' => Member::avatarFallback($row['author_avatar'] ?? null, 64),
        ]);
    }
}
