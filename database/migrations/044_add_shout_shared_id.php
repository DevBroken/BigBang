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
 * Compartir un shout crea un shout nuevo en el muro del que comparte,
 * apuntando al original con `shared_shout_id` (cita/repost).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!$this->columnExists('shouts', 'shared_shout_id')) {
            $this->addColumn('shouts', 'shared_shout_id', 'BIGINT UNSIGNED NULL');
            $this->db->query(
                "ALTER TABLE {$this->table('shouts')} ADD CONSTRAINT fk_shouts_shared FOREIGN KEY (shared_shout_id) REFERENCES {$this->table('shouts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
            );
        }
    }

    public function down(): void
    {
        if ($this->columnExists('shouts', 'shared_shout_id')) {
            try {
                $this->db->query(
                    "ALTER TABLE {$this->table('shouts')} DROP FOREIGN KEY fk_shouts_shared"
                );
            } catch (\Throwable) {
                // Sin FK registrada (aplicado a mano): se borra solo la columna.
            }
            $this->dropColumn('shouts', 'shared_shout_id');
        }
    }
};
