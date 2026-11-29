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
 * Migration: Create notifications table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('notifications', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                from_user_id    BIGINT UNSIGNED NULL,
                type            VARCHAR(50) NOT NULL,
                target_id       BIGINT UNSIGNED NULL,
                target_type     VARCHAR(50) NULL,
                data            JSON NULL,
                is_read         TINYINT(1) NOT NULL DEFAULT 0,
                created_at      INT UNSIGNED NOT NULL,
                INDEX idx_notifications_user (user_id),
                INDEX idx_notifications_read (is_read),
                INDEX idx_notifications_created (created_at),
                INDEX idx_notifications_user_read (user_id, is_read),
                INDEX idx_notifications_target (target_type, target_id),
                INDEX idx_notifications_type (type, created_at)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('notifications')} ADD CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('notifications')} ADD CONSTRAINT fk_notifications_from_user FOREIGN KEY (from_user_id) REFERENCES {$this->table('members')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('notifications');
    }
};
