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
 * Interacciones de las fotos: votos, comentarios, permiso de descarga
 * por foto y soporte de denuncias en la tabla `reports` existente
 * (tipo «photo», igual que «shout» en la migración 043).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!$this->columnExists('photos', 'allow_downloads')) {
            $this->addColumn('photos', 'allow_downloads', 'TINYINT(1) NOT NULL DEFAULT 0');
        }
        if (!$this->columnExists('photos', 'votes_count')) {
            $this->addColumn('photos', 'votes_count', 'INT UNSIGNED NOT NULL DEFAULT 0');
        }
        if (!$this->columnExists('photos', 'comments_count')) {
            $this->addColumn('photos', 'comments_count', 'INT UNSIGNED NOT NULL DEFAULT 0');
        }

        $this->createTable('photo_comments', function () {
            return <<<'SQL'
                id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                photo_id    BIGINT UNSIGNED NOT NULL,
                user_id     BIGINT UNSIGNED NOT NULL,
                body        VARCHAR(1000) NOT NULL,
                created_at  INT UNSIGNED NOT NULL,
                INDEX idx_photo_comments_photo_created (photo_id, created_at)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('photo_comments')} ADD CONSTRAINT fk_photo_comments_photo FOREIGN KEY (photo_id) REFERENCES {$this->table('photos')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('photo_comments')} ADD CONSTRAINT fk_photo_comments_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );

        $this->createTable('photo_votes', function () {
            return <<<'SQL'
                photo_id   BIGINT UNSIGNED NOT NULL,
                user_id    BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (photo_id, user_id),
                INDEX idx_photo_votes_user (user_id)
            SQL;
        });

        $this->db->query(
            "ALTER TABLE {$this->table('photo_votes')} ADD CONSTRAINT fk_photo_votes_photo FOREIGN KEY (photo_id) REFERENCES {$this->table('photos')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('photo_votes')} ADD CONSTRAINT fk_photo_votes_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );

        // Denuncias de fotos en el sistema de reportes existente.
        $existing = $this->db->fetch(
            "SELECT id FROM {$this->table('report_target_types')} WHERE slug = 'photo' LIMIT 1"
        );
        if ($existing === null) {
            $this->db->insert('report_target_types', [
                'slug' => 'photo',
                'name' => 'Foto',
                'description' => 'Una foto de la galería',
                'sort_order' => 6,
            ]);
        }
    }

    public function down(): void
    {
        $this->dropTable('photo_comments');
        $this->dropTable('photo_votes');

        if ($this->columnExists('photos', 'allow_downloads')) {
            $this->dropColumn('photos', 'allow_downloads');
        }
        if ($this->columnExists('photos', 'votes_count')) {
            $this->dropColumn('photos', 'votes_count');
        }
        if ($this->columnExists('photos', 'comments_count')) {
            $this->dropColumn('photos', 'comments_count');
        }

        try {
            $this->db->query(
                "DELETE FROM {$this->table('report_target_types')} WHERE slug = 'photo'"
            );
        } catch (\Throwable) {
            // Con reportes cargados la FK restricted lo impide: se deja el slug.
        }
    }
};
