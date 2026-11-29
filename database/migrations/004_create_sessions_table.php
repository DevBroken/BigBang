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
 * Migration: Create sessions table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('sessions', function () {
            return <<<'SQL'
                session_id      CHAR(64) PRIMARY KEY,
                user_id         BIGINT UNSIGNED NULL,
                ip_address      VARBINARY(16) NOT NULL,
                user_agent      VARCHAR(255) NULL,
                payload         TEXT NOT NULL,
                last_activity   INT UNSIGNED NOT NULL,
                created_at      INT UNSIGNED NOT NULL,
                INDEX idx_sessions_user (user_id),
                INDEX idx_sessions_last_activity (last_activity)
            SQL;
        });

        // Add foreign key for user_id
        $this->db->query(
            "ALTER TABLE {$this->table('sessions')} ADD CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('sessions');
    }
};
