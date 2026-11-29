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
 * Preferencia de quién puede enviar mensajes privados al usuario.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = $this->table('member_config');
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = \'privacy_messages\'',
            ['t' => $table]
        );
        if ((int) ($row['cnt'] ?? 0) > 0) {
            return;
        }

        $this->db->query(
            "ALTER TABLE {$table}
             ADD COLUMN privacy_messages ENUM('everyone','followers','nobody') NOT NULL DEFAULT 'everyone'"
        );
    }

    public function down(): void
    {
        $this->db->query("ALTER TABLE {$this->table('member_config')} DROP COLUMN privacy_messages");
    }
};
