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
 * Migration: Create follows table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('follows', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                target_id       BIGINT UNSIGNED NOT NULL,
                type            ENUM('user','post','share') NOT NULL DEFAULT 'user',
                created_at      INT UNSIGNED NOT NULL,
                UNIQUE KEY uk_follows_unique (user_id, target_id, type),
                INDEX idx_follows_user (user_id),
                INDEX idx_follows_target (target_id),
                INDEX idx_follows_type (type)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('follows')} ADD CONSTRAINT fk_follows_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('follows');
    }
};
