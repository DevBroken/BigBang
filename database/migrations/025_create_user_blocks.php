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
 * Bloqueos entre usuarios.
 *
 * Un bloqueo es direccional: A puede bloquear a B sin que B bloquee a A.
 * Impide seguir y enviar mensajes en ambas direcciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS {$this->table('user_blocks')} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                blocker_id BIGINT UNSIGNED NOT NULL,
                blocked_id BIGINT UNSIGNED NOT NULL,
                created_at INT UNSIGNED NOT NULL,
                UNIQUE KEY uk_block_unique (blocker_id, blocked_id),
                INDEX idx_blocks_blocked (blocked_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table('user_blocks')}");
    }
};
