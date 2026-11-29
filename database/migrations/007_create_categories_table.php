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
 * Migration: Create categories table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('categories', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parent_id       INT UNSIGNED NULL,
                name            VARCHAR(100) NOT NULL,
                slug            VARCHAR(100) NOT NULL UNIQUE,
                description     VARCHAR(500) NULL,
                icon            VARCHAR(100) NULL,
                color           VARCHAR(7) NULL,
                sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                is_active       TINYINT(1) NOT NULL DEFAULT 1,
                posts_count     INT UNSIGNED NOT NULL DEFAULT 0,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_categories_parent (parent_id),
                INDEX idx_categories_slug (slug),
                INDEX idx_categories_active (is_active)
            SQL;
        });

        // Add foreign key for parent_id
        $this->db->query(
            "ALTER TABLE {$this->table('categories')} ADD CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES {$this->table('categories')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );

        // Add foreign key for posts table
        $this->db->query(
            "ALTER TABLE {$this->table('posts')} ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES {$this->table('categories')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('categories');
    }
};
