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
 * Shouts: mensajes cortos publicados desde el perfil propio.
 *
 * Alimentan el filtro «Shouts» del feed de actividad del perfil.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('shouts', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NOT NULL,
                body            VARCHAR(280) NOT NULL,
                created_at      INT UNSIGNED NOT NULL,
                INDEX idx_shouts_user_created (user_id, created_at)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('shouts')} ADD CONSTRAINT fk_shouts_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('shouts');
    }
};
