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
use App\Domain\Entities\Rank;

final class RankRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @ranks ORDER BY sort_order ASC, min_points ASC"
        );

        return array_map(fn($row) => $this->hydrate($row), $rows);
    }

    public function findById(int $id): ?Rank
    {
        $row = $this->db->fetch(
            "SELECT * FROM @ranks WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug): ?Rank
    {
        $row = $this->db->fetch(
            "SELECT * FROM @ranks WHERE slug = :slug",
            ['slug' => $slug]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function create(Rank $rank): int
    {
        return $this->db->insert('ranks', [
            'slug' => $rank->slug,
            'name' => $rank->name,
            'min_points' => $rank->minPoints,
            'min_days' => $rank->minDays,
            'min_posts' => $rank->minPosts,
            'min_photos' => $rank->minPhotos,
            'min_comments' => $rank->minComments,
            'badge_icon' => $rank->badgeIcon,
            'badge_color' => $rank->badgeColor,
            'sort_order' => $rank->sortOrder,
            'is_active' => $rank->isActive ? 1 : 0,
        ]);
    }

    public function update(int $id, array $data): void
    {
        $allowed = ['slug', 'name', 'min_points', 'min_days', 'min_posts', 'min_photos', 'min_comments', 'badge_icon', 'badge_color', 'sort_order', 'is_active'];
        $filtered = array_intersect_key($data, array_flip($allowed));

        if (empty($filtered)) {
            return;
        }

        if (isset($filtered['is_active'])) {
            $filtered['is_active'] = $filtered['is_active'] ? 1 : 0;
        }

        $this->db->update('ranks', $filtered, 'id = :id', ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->delete('ranks', 'id = :id', ['id' => $id]);
    }

    public function existsBySlug(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM @ranks WHERE slug = :slug";
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return ($result['cnt'] ?? 0) > 0;
    }

    public function countUsersByRank(int $rankId): int
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as cnt FROM @members WHERE rank_id = :rank_id",
            ['rank_id' => $rankId]
        );
        return (int) ($result['cnt'] ?? 0);
    }

    public function getUsersByRank(int $rankId, int $limit = 50): array
    {
        return $this->db->fetchAll(
            "SELECT m.id, m.username, m.email, m.is_active, m.is_banned, m.registered_at, m.created_at
             FROM @members m
             WHERE m.rank_id = :rank_id
             ORDER BY m.id DESC
             LIMIT :limit",
            ['rank_id' => $rankId, 'limit' => $limit]
        );
    }

    public function updateMemberRank(int $userId, int $rankId): void
    {
        $this->db->update('members', ['rank_id' => $rankId], 'id = :id', ['id' => $userId]);
    }

    public function getNextRank(int $currentRankId): ?Rank
    {
        $current = $this->findById($currentRankId);
        if (!$current) {
            return null;
        }

        $row = $this->db->fetch(
            "SELECT * FROM @ranks WHERE is_active = 1 AND sort_order > :sort_order ORDER BY sort_order ASC LIMIT 1",
            ['sort_order' => $current->sortOrder]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function getEligibleRankForMember(int $points, int $daysRegistered, int $postCount, int $photoCount, int $commentCount): ?Rank
    {
        $row = $this->db->fetch(
            "SELECT * FROM @ranks
             WHERE is_active = 1
               AND min_points <= :points
               AND min_days <= :days
               AND min_posts <= :posts
               AND min_photos <= :photos
               AND min_comments <= :comments
             ORDER BY sort_order DESC
             LIMIT 1",
            [
                'points' => $points,
                'days' => $daysRegistered,
                'posts' => $postCount,
                'photos' => $photoCount,
                'comments' => $commentCount,
            ]
        );

        return $row ? $this->hydrate($row) : null;
    }

    private function hydrate(array $row): Rank
    {
        $rank = new Rank();
        $rank->id = (int) ($row['id'] ?? 0);
        $rank->slug = $row['slug'] ?? '';
        $rank->name = $row['name'] ?? '';
        $rank->minPoints = (int) ($row['min_points'] ?? 0);
        $rank->minDays = (int) ($row['min_days'] ?? 0);
        $rank->minPosts = (int) ($row['min_posts'] ?? 0);
        $rank->minPhotos = (int) ($row['min_photos'] ?? 0);
        $rank->minComments = (int) ($row['min_comments'] ?? 0);
        $rank->badgeIcon = $row['badge_icon'] ?? null;
        $rank->badgeColor = $row['badge_color'] ?? null;
        $rank->sortOrder = (int) ($row['sort_order'] ?? 0);
        $rank->isActive = (int) ($row['is_active'] ?? 1) === 1;
        $rank->createdAt = $row['created_at'] ?? '';
        $rank->updatedAt = $row['updated_at'] ?? '';
        return $rank;
    }
}
