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
 * Migration: Create menu items table (admin-navigable navbar)
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table('menu_items')}");
        
        $this->createTable('menu_items', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                label           VARCHAR(100) NOT NULL,
                url             VARCHAR(255) NOT NULL,
                icon            VARCHAR(50) NOT NULL DEFAULT 'link',
                parent_id       INT UNSIGNED NULL,
                position        INT UNSIGNED NOT NULL DEFAULT 0,
                visibility      ENUM('public','registered','rank','admin') NOT NULL DEFAULT 'public',
                min_rank_id     INT UNSIGNED NULL,
                is_active       TINYINT(1) NOT NULL DEFAULT 1,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_menu_parent (parent_id),
                INDEX idx_menu_position (position),
                INDEX idx_menu_active (is_active)
            SQL;
        });

        $this->db->query("ALTER TABLE {$this->table('menu_items')} ADD CONSTRAINT fk_menu_parent FOREIGN KEY (parent_id) REFERENCES {$this->table('menu_items')}(id) ON DELETE CASCADE");

        if ($this->db->count('menu_items') > 0) {
            return;
        }

        $ids = [];
        foreach (\App\Support\DefaultMenu::parents() as $item) {
            $ids[$item['url']] = $this->db->insert('menu_items', $item);
        }

        foreach (\App\Support\DefaultMenu::children() as $child) {
            $parentUrl = $child['parent_url'];
            unset($child['parent_url']);
            $child['parent_id'] = $ids[$parentUrl] ?? null;
            $this->db->insert('menu_items', $child);
        }
    }

    public function down(): void
    {
        $this->dropTable('menu_items');
    }
};
