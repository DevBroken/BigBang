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
 * Migration: Create votes table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('votes', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                target_id       BIGINT UNSIGNED NOT NULL,
                target_type     ENUM('post','comment') NOT NULL DEFAULT 'post',
                points          TINYINT UNSIGNED NOT NULL DEFAULT 1,
                created_at      INT UNSIGNED NOT NULL,
                UNIQUE KEY uk_votes_unique (user_id, target_id, target_type),
                INDEX idx_votes_user (user_id),
                INDEX idx_votes_target (target_id, target_type)
            SQL;
        });

        // Add foreign key
        $this->db->query(
            "ALTER TABLE {$this->table('votes')} ADD CONSTRAINT fk_votes_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('votes');
    }
};
