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

/**
 * Category Repository
 */
final class CategoryRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM @categories WHERE id = :id",
            ['id' => $id]
        );
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM @categories WHERE slug = :slug",
            ['slug' => $slug]
        );
    }

    public function findAll(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM @categories ORDER BY sort_order ASC, name ASC"
        );
    }

    public function findActive(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM @categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC"
        );
    }

    public function create(array $data): int
    {
        return $this->db->insert('categories', [
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function update(int $id, array $data): int
    {
        return $this->db->update(
            'categories',
            $data,
            'id = :id',
            ['id' => $id]
        );
    }

    public function delete(int $id): int
    {
        return $this->db->delete('categories', 'id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return $this->db->count('categories');
    }

    public function existsBySlug(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM @categories WHERE slug = :slug";
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return ($result['cnt'] ?? 0) > 0;
    }

    public function updatePostCount(int $categoryId): void
    {
        $this->db->query(
            "UPDATE @categories SET posts_count = (SELECT COUNT(*) FROM @posts WHERE category_id = :cid AND status = 'published') WHERE id = :id",
            ['cid' => $categoryId, 'id' => $categoryId]
        );
    }
}
