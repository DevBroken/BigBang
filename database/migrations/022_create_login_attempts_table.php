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
 * Migration: Create login_attempts table for rate limiting / lockout.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('login_attempts', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                attempt_key     VARCHAR(64) NOT NULL,
                attempts        INT UNSIGNED NOT NULL DEFAULT 0,
                locked_until    DATETIME NULL,
                last_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY idx_login_attempts_key (attempt_key),
                INDEX idx_login_attempts_lock (locked_until)
            SQL;
        });
    }

    public function down(): void
    {
        $this->dropTable('login_attempts');
    }
};
