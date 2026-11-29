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
 * Migration: Create comments table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('comments', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id         BIGINT UNSIGNED NOT NULL,
                user_id         BIGINT UNSIGNED NOT NULL,
                parent_id       BIGINT UNSIGNED NULL,
                body            TEXT NOT NULL,
                status          ENUM('approved','pending','deleted','spam') NOT NULL DEFAULT 'approved',
                points          INT UNSIGNED NOT NULL DEFAULT 0,
                created_at      INT UNSIGNED NOT NULL,
                updated_at      INT UNSIGNED NOT NULL,
                deleted_at      INT UNSIGNED NULL,
                INDEX idx_comments_post (post_id),
                INDEX idx_comments_user (user_id),
                INDEX idx_comments_parent (parent_id),
                INDEX idx_comments_status (status),
                INDEX idx_comments_created (created_at)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('comments')} ADD CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES {$this->table('posts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('comments')} ADD CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('comments')} ADD CONSTRAINT fk_comments_parent FOREIGN KEY (parent_id) REFERENCES {$this->table('comments')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('comments');
    }
};
