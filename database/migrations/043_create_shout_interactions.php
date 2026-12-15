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
 * Interacciones de los shouts: reacciones, comentarios, ocultado por
 * moderación y soporte de denuncias en la tabla `reports` existente.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('shout_reactions', function () {
            return <<<'SQL'
                id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                shout_id    BIGINT UNSIGNED NOT NULL,
                user_id     BIGINT UNSIGNED NOT NULL,
                created_at  INT UNSIGNED NOT NULL,
                UNIQUE KEY uq_shout_reactions_shout_user (shout_id, user_id),
                INDEX idx_shout_reactions_user (user_id)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('shout_reactions')} ADD CONSTRAINT fk_shout_reactions_shout FOREIGN KEY (shout_id) REFERENCES {$this->table('shouts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('shout_reactions')} ADD CONSTRAINT fk_shout_reactions_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );

        $this->createTable('shout_comments', function () {
            return <<<'SQL'
                id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                shout_id    BIGINT UNSIGNED NOT NULL,
                user_id     BIGINT UNSIGNED NOT NULL,
                body        VARCHAR(1000) NOT NULL,
                created_at  INT UNSIGNED NOT NULL,
                INDEX idx_shout_comments_shout_created (shout_id, created_at)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('shout_comments')} ADD CONSTRAINT fk_shout_comments_shout FOREIGN KEY (shout_id) REFERENCES {$this->table('shouts')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('shout_comments')} ADD CONSTRAINT fk_shout_comments_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );

        // Moderación: el autor y los moderadores ven los shouts ocultos;
        // el resto de visitantes no.
        if (!$this->columnExists('shouts', 'is_hidden')) {
            $this->addColumn('shouts', 'is_hidden', 'TINYINT(1) NOT NULL DEFAULT 0');
        }

        // Denuncias de shouts en el sistema de reportes existente.
        $existing = $this->db->fetch(
            "SELECT id FROM {$this->table('report_target_types')} WHERE slug = 'shout' LIMIT 1"
        );
        if ($existing === null) {
            $this->db->insert('report_target_types', [
                'slug' => 'shout',
                'name' => 'Shout',
                'description' => 'Un shout del perfil de un usuario',
                'sort_order' => 5,
            ]);
        }
    }

    public function down(): void
    {
        $this->dropTable('shout_comments');
        $this->dropTable('shout_reactions');

        if ($this->columnExists('shouts', 'is_hidden')) {
            $this->dropColumn('shouts', 'is_hidden');
        }

        try {
            $this->db->query(
                "DELETE FROM {$this->table('report_target_types')} WHERE slug = 'shout'"
            );
        } catch (\Throwable) {
            // Con reportes cargados la FK restricted lo impide: se deja el slug.
        }
    }
};
