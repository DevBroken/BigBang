<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Migrations
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Database\Migration;

/**
 * Migration: Create roles and role_permissions tables
 */
return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables if they exist (from previous migration run)
        $this->db->query("DROP TABLE IF EXISTS {$this->table('role_permissions')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('roles')}");

        // Roles table
        $this->createTable('roles', function () {
            return <<<'SQL'
                id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug        VARCHAR(50) NOT NULL,
                name        VARCHAR(50) NOT NULL,
                color       VARCHAR(7) NULL,
                icon        VARCHAR(100) NULL,
                level       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                is_default  TINYINT(1) NOT NULL DEFAULT 0,
                is_active   TINYINT(1) NOT NULL DEFAULT 1,
                created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_role_slug (slug),
                INDEX idx_role_level (level)
            SQL;
        });

        // Role permissions table
        $this->createTable('role_permissions', function () {
            return <<<'SQL'
                id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role_id     INT UNSIGNED NOT NULL,
                permission  VARCHAR(100) NOT NULL,
                UNIQUE KEY uk_role_permission (role_id, permission),
                INDEX idx_permission (permission)
            SQL;
        });

        // Migrate members.role from ENUM to VARCHAR
        $prefix = $this->table('members');
        $this->db->query("ALTER TABLE {$prefix} MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'user'");

        if ($this->db->count('roles') > 0) {
            return;
        }

        // Seed default roles
        $roles = [
            ['slug' => 'user',  'name' => 'Usuario',        'color' => '#6366f1', 'icon' => 'icon-user',          'level' => 0, 'is_default' => 1],
            ['slug' => 'vip',   'name' => 'VIP',             'color' => '#a855f7', 'icon' => 'icon-crown',         'level' => 1, 'is_default' => 0],
            ['slug' => 'mod',   'name' => 'Moderador',       'color' => '#22c55e', 'icon' => 'icon-shield',        'level' => 2, 'is_default' => 0],
            ['slug' => 'admin', 'name' => 'Administrador',   'color' => '#ef4444', 'icon' => 'icon-crown-star',    'level' => 3, 'is_default' => 0],
        ];

        foreach ($roles as $role) {
            $this->db->insert('roles', $role);
        }

        // Get role IDs
        $userRole = $this->db->fetch("SELECT id FROM @roles WHERE slug = 'user'");
        $vipRole = $this->db->fetch("SELECT id FROM @roles WHERE slug = 'vip'");
        $modRole = $this->db->fetch("SELECT id FROM @roles WHERE slug = 'mod'");
        $adminRole = $this->db->fetch("SELECT id FROM @roles WHERE slug = 'admin'");

        // Seed permissions per role
        $allPermissions = [
            'admin.access', 'admin.users', 'admin.posts', 'admin.categories',
            'admin.roles', 'admin.ranks', 'admin.settings', 'admin.themes',
            'post.create', 'post.edit_own', 'post.edit_any', 'post.delete_own', 'post.delete_any', 'post.sticky',
            'comment.create', 'comment.edit_own', 'comment.delete_own', 'comment.delete_any',
            'user.view', 'user.edit_own',
        ];

        $userPerms = ['post.create', 'post.edit_own', 'post.delete_own', 'comment.create', 'comment.edit_own', 'comment.delete_own', 'user.view', 'user.edit_own'];
        $vipPerms = array_merge($userPerms, ['post.edit_any']);
        $modPerms = array_merge($vipPerms, ['admin.access', 'admin.users', 'admin.posts', 'admin.categories', 'post.delete_any', 'comment.delete_any', 'post.sticky']);
        $adminPerms = $allPermissions;

        $permMap = [
            $userRole['id'] => $userPerms,
            $vipRole['id'] => $vipPerms,
            $modRole['id'] => $modPerms,
            $adminRole['id'] => $adminPerms,
        ];

        foreach ($permMap as $roleId => $perms) {
            foreach ($perms as $perm) {
                $this->db->insert('role_permissions', [
                    'role_id' => $roleId,
                    'permission' => $perm,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->dropTable('role_permissions');
        $this->dropTable('roles');
    }
};
