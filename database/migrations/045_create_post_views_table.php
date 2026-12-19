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
 * Registro de visitas únicas a posts: una por visitante y post en 24h.
 * `visitor_hash` = sha256('user:' . user_id) si hay sesión, o
 * sha256('ip:' . ip) para visitantes anónimos (nunca la IP en claro).
 * `posts.views_count` se incrementa solo cuando se inserta una fila nueva.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('post_views', function () {
            return <<<'SQL'
                id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id       BIGINT UNSIGNED NOT NULL,
                user_id       BIGINT UNSIGNED NULL,
                visitor_hash  CHAR(64) NOT NULL,
                created_at    INT UNSIGNED NOT NULL,
                INDEX idx_post_views_post_visitor_created (post_id, visitor_hash, created_at),
                INDEX idx_post_views_created (created_at)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('post_views')} ADD CONSTRAINT fk_post_views_post FOREIGN KEY (post_id) REFERENCES {$this->table('posts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('post_views')} ADD CONSTRAINT fk_post_views_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('post_views');
    }
};
