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
 * Shouts en el muro ajeno: `wall_user_id` es el dueño del muro cuando el
 * autor publica en el perfil de otro (NULL = muro propio, el de siempre).
 * `privacy_wall` define quién puede publicar en el muro del usuario:
 * everyone | followers | following | nobody (default everyone).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!$this->columnExists('shouts', 'wall_user_id')) {
            $this->addColumn('shouts', 'wall_user_id', 'BIGINT UNSIGNED NULL');
            $this->db->query(
                "ALTER TABLE {$this->table('shouts')} ADD INDEX idx_shouts_wall_created (wall_user_id, created_at)"
            );
            $this->db->query(
                "ALTER TABLE {$this->table('shouts')} ADD CONSTRAINT fk_shouts_wall_user FOREIGN KEY (wall_user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
            );
        }

        if (!$this->columnExists('member_config', 'privacy_wall')) {
            $this->addColumn(
                'member_config',
                'privacy_wall',
                "ENUM('everyone','followers','following','nobody') NOT NULL DEFAULT 'everyone'"
            );
        }
    }

    public function down(): void
    {
        if ($this->columnExists('shouts', 'wall_user_id')) {
            $this->db->query(
                "ALTER TABLE {$this->table('shouts')} DROP FOREIGN KEY fk_shouts_wall_user"
            );
            $this->dropColumn('shouts', 'wall_user_id');
        }
        if ($this->columnExists('member_config', 'privacy_wall')) {
            $this->dropColumn('member_config', 'privacy_wall');
        }
    }
};
