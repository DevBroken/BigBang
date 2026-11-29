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
 * Migration: Create posts table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('posts', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                category_id     INT UNSIGNED NULL,
                title           VARCHAR(255) NOT NULL,
                slug            VARCHAR(255) NOT NULL,
                body            TEXT NOT NULL,
                excerpt         VARCHAR(500) NULL,
                cover           VARCHAR(255) NULL,
                status          ENUM('published','draft','revision','hidden','deleted') NOT NULL DEFAULT 'draft',
                is_sticky       TINYINT(1) NOT NULL DEFAULT 0,
                is_locked       TINYINT(1) NOT NULL DEFAULT 0,
                is_private      TINYINT(1) NOT NULL DEFAULT 0,
                points          INT UNSIGNED NOT NULL DEFAULT 0,
                views_count     INT UNSIGNED NOT NULL DEFAULT 0,
                comments_count  INT UNSIGNED NOT NULL DEFAULT 0,
                favorites_count INT UNSIGNED NOT NULL DEFAULT 0,
                shares_count    INT UNSIGNED NOT NULL DEFAULT 0,
                tags            VARCHAR(500) NULL,
                meta_title      VARCHAR(255) NULL,
                meta_description VARCHAR(500) NULL,
                published_at    INT UNSIGNED NULL,
                created_at      INT UNSIGNED NOT NULL,
                updated_at      INT UNSIGNED NOT NULL,
                deleted_at      INT UNSIGNED NULL,
                INDEX idx_posts_user (user_id),
                INDEX idx_posts_category (category_id),
                INDEX idx_posts_status (status),
                INDEX idx_posts_published (published_at),
                INDEX idx_posts_sticky (is_sticky),
                INDEX idx_posts_created (created_at),
                INDEX idx_posts_status_created (status, created_at)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('posts')} ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('posts');
    }
};
