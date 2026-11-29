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
 * Migration: Create favorites table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('favorites', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                post_id         BIGINT UNSIGNED NOT NULL,
                created_at      INT UNSIGNED NOT NULL,
                UNIQUE KEY uk_favorites_unique (user_id, post_id),
                INDEX idx_favorites_user (user_id),
                INDEX idx_favorites_post (post_id)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('favorites')} ADD CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('favorites')} ADD CONSTRAINT fk_favorites_post FOREIGN KEY (post_id) REFERENCES {$this->table('posts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('favorites');
    }
};
