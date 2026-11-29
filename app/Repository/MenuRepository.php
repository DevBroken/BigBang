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
use App\Models\MenuItem;

final class MenuRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $sql = "SELECT * FROM " . $this->db->table('menu_items') . " WHERE is_active = 1 ORDER BY position ASC, id ASC";
        $rows = $this->db->fetchAll($sql);

        $items = [];
        foreach ($rows as $row) {
            $items[] = new MenuItem($row);
        }

        return $items;
    }

    public function getAllAdmin(): array
    {
        $sql = "SELECT * FROM " . $this->db->table('menu_items') . " ORDER BY position ASC, id ASC";
        $rows = $this->db->fetchAll($sql);

        $items = [];
        foreach ($rows as $row) {
            $items[] = new MenuItem($row);
        }

        return $items;
    }

    public function getById(int $id): ?MenuItem
    {
        $sql = "SELECT * FROM " . $this->db->table('menu_items') . " WHERE id = :id";
        $row = $this->db->fetch($sql, ['id' => $id]);

        return $row ? new MenuItem($row) : null;
    }

    public function findByUrl(string $url): ?MenuItem
    {
        $sql = "SELECT * FROM " . $this->db->table('menu_items') . " WHERE url = :url LIMIT 1";
        $row = $this->db->fetch($sql, ['url' => $url]);

        return $row ? new MenuItem($row) : null;
    }

    public function getNextPosition(): int
    {
        $sql = "SELECT COALESCE(MAX(position), 0) AS max_pos FROM " . $this->db->table('menu_items');
        $row = $this->db->fetch($sql);

        return ((int) ($row['max_pos'] ?? 0)) + 1;
    }

    public function create(array $data): int
    {
        return $this->db->insert('menu_items', [
            'label' => $data['label'],
            'url' => $data['url'],
            'icon' => $data['icon'] ?? 'link',
            'parent_id' => $this->nullableInt($data['parent_id'] ?? null),
            'position' => (int) ($data['position'] ?? 0),
            'visibility' => $data['visibility'] ?? 'public',
            'min_rank_id' => $this->nullableInt($data['min_rank_id'] ?? null),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $updateData = [];
        
        if (isset($data['label'])) {
            $updateData['label'] = $data['label'];
        }
        if (isset($data['url'])) {
            $updateData['url'] = $data['url'];
        }
        if (isset($data['icon'])) {
            $updateData['icon'] = $data['icon'];
        }
        if (array_key_exists('parent_id', $data)) {
            $updateData['parent_id'] = $this->nullableInt($data['parent_id']);
        }
        if (isset($data['position'])) {
            $updateData['position'] = $data['position'];
        }
        if (isset($data['visibility'])) {
            $updateData['visibility'] = $data['visibility'];
        }
        if (array_key_exists('min_rank_id', $data)) {
            $updateData['min_rank_id'] = $this->nullableInt($data['min_rank_id']);
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = $data['is_active'];
        }

        if (empty($updateData)) {
            return false;
        }

        return $this->db->update('menu_items', $updateData, 'id = :id', ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('menu_items', 'id = :id', ['id' => $id]) > 0;
    }

    public function reorder(array $positions): void
    {
        foreach ($positions as $id => $position) {
            $this->db->update('menu_items', ['position' => $position], 'id = :id', ['id' => $id]);
        }
    }

    public function getHierarchical(): array
    {
        $items = $this->getAll();
        $tree = $this->buildTree($items);
        return $this->toArrayRecursive($tree);
    }

    private function toArrayRecursive(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            $arr = $item->toArray();
            if (!empty($item->children)) {
                $arr['children'] = $this->toArrayRecursive($item->children);
            } else {
                $arr['children'] = [];
            }
            $result[] = $arr;
        }
        return $result;
    }

    private function buildTree(array $items, ?int $parentId = null): array
    {
        $branch = [];

        foreach ($items as $item) {
            if ($item->parentId === $parentId) {
                $children = $this->buildTree($items, $item->id);
                if ($children) {
                    $item->children = $children;
                }
                $branch[] = $item;
            }
        }

        return $branch;
    }

    /**
     * Los <select> vacíos llegan como '' y MySQL estricto los rechaza en INT.
     */
    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        return (int) $value;
    }
}
