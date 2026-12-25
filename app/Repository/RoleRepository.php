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
use App\Domain\Entities\Role;

/**
 * Role Repository
 */
final class RoleRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @roles ORDER BY level ASC, name ASC"
        );

        return array_map(function ($row) {
            $role = $this->hydrate($row);
            $role->permissions = $this->getPermissions($role->id);
            return $role;
        }, $rows);
    }

    public function findById(int $id): ?Role
    {
        $row = $this->db->fetch(
            "SELECT * FROM @roles WHERE id = :id",
            ['id' => $id]
        );

        if (!$row) {
            return null;
        }

        $role = $this->hydrate($row);
        $role->permissions = $this->getPermissions($role->id);
        return $role;
    }

    public function findBySlug(string $slug): ?Role
    {
        $row = $this->db->fetch(
            "SELECT * FROM @roles WHERE slug = :slug",
            ['slug' => $slug]
        );

        if (!$row) {
            return null;
        }

        $role = $this->hydrate($row);
        $role->permissions = $this->getPermissions($role->id);
        return $role;
    }

    public function create(Role $role): int
    {
        return $this->db->insert('roles', [
            'slug' => $role->slug,
            'name' => $role->name,
            'color' => $role->color,
            'icon' => $role->icon,
            'level' => $role->level,
            'is_default' => $role->isDefault ? 1 : 0,
            'is_active' => $role->isActive ? 1 : 0,
        ]);
    }

    public function update(int $id, array $data): void
    {
        $allowed = ['slug', 'name', 'color', 'icon', 'level', 'is_default', 'is_active'];
        $filtered = array_intersect_key($data, array_flip($allowed));

        if (empty($filtered)) {
            return;
        }

        if (isset($filtered['is_default'])) {
            $filtered['is_default'] = $filtered['is_default'] ? 1 : 0;
        }
        if (isset($filtered['is_active'])) {
            $filtered['is_active'] = $filtered['is_active'] ? 1 : 0;
        }

        $this->db->update('roles', $filtered, 'id = :id', ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->delete('role_permissions', 'role_id = :id', ['id' => $id]);
        $this->db->delete('roles', 'id = :id', ['id' => $id]);
    }

    public function isDefault(int $id): bool
    {
        $row = $this->db->fetch(
            "SELECT is_default FROM @roles WHERE id = :id",
            ['id' => $id]
        );
        return $row && (int) $row['is_default'] === 1;
    }

    public function existsBySlug(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM @roles WHERE slug = :slug";
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return ($result['cnt'] ?? 0) > 0;
    }

    public function getPermissions(int $roleId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT permission FROM @role_permissions WHERE role_id = :role_id",
            ['role_id' => $roleId]
        );

        return array_column($rows, 'permission');
    }

    public function syncPermissions(int $roleId, array $permissions): void
    {
        $this->db->delete('role_permissions', 'role_id = :role_id', ['role_id' => $roleId]);

        foreach ($permissions as $permission) {
            $this->db->insert('role_permissions', [
                'role_id' => $roleId,
                'permission' => $permission,
            ]);
        }
    }

    public function hasPermission(string $roleSlug, string $permission): bool
    {
        $role = $this->findBySlug($roleSlug);
        if (!$role) {
            return false;
        }
        return $role->hasPermission($permission);
    }

    /**
     * IDs de usuarios activos cuyo rol tiene el permiso dado
     * (p. ej. para avisar al personal cuando entra una denuncia).
     *
     * @return int[]
     */
    public function userIdsWithPermission(string $permission): array
    {
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT m.id FROM @members m
             JOIN @roles r ON m.role = r.slug
             LEFT JOIN @role_permissions rp ON rp.role_id = r.id AND rp.permission = :perm
             WHERE m.is_active = 1 AND m.is_banned = 0
               AND (rp.id IS NOT NULL OR (:perm = 'admin.reports' AND r.level >= 2))",
            ['perm' => $permission]
        );

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    public function getUserPermissions(int $userId): array
    {
        $row = $this->db->fetch(
            "SELECT r.id, r.level FROM @members m JOIN @roles r ON m.role = r.slug WHERE m.id = :user_id",
            ['user_id' => $userId]
        );

        if (!$row) {
            return [];
        }

        return $this->getPermissions((int) $row['id']);
    }

    public function countUsersByRole(string $roleSlug): int
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as cnt FROM @members WHERE role = :role",
            ['role' => $roleSlug]
        );
        return (int) ($result['cnt'] ?? 0);
    }

    public function getUsersByRole(string $roleSlug, int $limit = 50, ?array $cursor = null): array
    {
        $params = ['role' => $roleSlug];
        $where = "m.role = :role";

        if ($cursor !== null) {
            $where .= " AND (m.id < :cursor_id)";
            $params['cursor_id'] = $cursor['id'];
        }

        $params['limit'] = $limit + 1;

        $rows = $this->db->fetchAll(
            "SELECT m.id, m.username, m.email, m.is_active, m.is_banned, m.registered_at, m.created_at
             FROM @members m
             WHERE {$where}
             ORDER BY m.id DESC
             LIMIT :limit",
            $params
        );

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $nextCursor = null;
        if ($hasMore && !empty($rows)) {
            $last = end($rows);
            $nextCursor = ['id' => (int) $last['id']];
        }

        return [
            'items' => $rows,
            'next_cursor' => $nextCursor,
        ];
    }

    public function getDefaultRoleId(): ?int
    {
        $row = $this->db->fetch(
            "SELECT id FROM @roles WHERE is_default = 1 LIMIT 1"
        );
        return $row ? (int) $row['id'] : null;
    }

    private function hydrate(array $row): Role
    {
        $role = new Role();
        $role->id = (int) $row['id'];
        $role->slug = $row['slug'];
        $role->name = $row['name'];
        $role->color = $row['color'] ?? null;
        $role->icon = $row['icon'] ?? null;
        $role->level = (int) $row['level'];
        $role->isDefault = (int) $row['is_default'] === 1;
        $role->isActive = (int) $row['is_active'] === 1;
        $role->createdAt = $row['created_at'] ?? '';
        $role->updatedAt = $row['updated_at'] ?? '';
        return $role;
    }
}
