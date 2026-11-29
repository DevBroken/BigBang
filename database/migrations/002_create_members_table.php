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
 * Migration: Create members (users) table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('members', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username        VARCHAR(50) NOT NULL UNIQUE,
                email           VARCHAR(255) NOT NULL UNIQUE,
                password        VARCHAR(255) NOT NULL,
                role            ENUM('user','vip','mod','admin') NOT NULL DEFAULT 'user',
                rank_id         INT UNSIGNED NOT NULL DEFAULT 1,
                points          INT UNSIGNED NOT NULL DEFAULT 0,
                posts_count     INT UNSIGNED NOT NULL DEFAULT 0,
                comments_count  INT UNSIGNED NOT NULL DEFAULT 0,
                is_active       TINYINT(1) NOT NULL DEFAULT 0,
                is_banned       TINYINT(1) NOT NULL DEFAULT 0,
                register_ip     VARBINARY(16) NOT NULL,
                last_ip         VARBINARY(16) NULL,
                last_active     INT UNSIGNED NOT NULL DEFAULT 0,
                last_login      INT UNSIGNED NULL,
                registered_at   INT UNSIGNED NOT NULL,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_members_role (role),
                INDEX idx_members_rank (rank_id),
                INDEX idx_members_active (is_active),
                INDEX idx_members_banned (is_banned),
                INDEX idx_members_last_active (last_active)
            SQL;
        });

        // Add foreign key for rank_id
        $this->db->query(
            "ALTER TABLE {$this->table('members')} ADD CONSTRAINT fk_members_rank FOREIGN KEY (rank_id) REFERENCES {$this->table('ranks')}(id) ON DELETE RESTRICT ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('members');
    }
};
