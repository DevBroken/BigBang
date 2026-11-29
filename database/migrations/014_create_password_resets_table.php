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
 * Migration: Create password_resets table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('password_resets', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                token           VARCHAR(255) NOT NULL,
                expires_at      DATETIME NOT NULL,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_password_resets_user (user_id),
                INDEX idx_password_resets_expires (expires_at)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('password_resets')} ADD CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('password_resets');
    }
};
