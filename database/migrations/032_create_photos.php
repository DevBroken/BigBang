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
 * Galería de fotos con favoritos por usuario.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('photos', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         INT UNSIGNED NOT NULL,
                title           VARCHAR(150) NOT NULL,
                description     TEXT NULL,
                path            VARCHAR(255) NOT NULL,
                mime            VARCHAR(50) NOT NULL,
                width           INT UNSIGNED NULL,
                height          INT UNSIGNED NULL,
                favorites_count INT UNSIGNED NOT NULL DEFAULT 0,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_photos_user (user_id),
                INDEX idx_photos_created (created_at)
            SQL;
        });

        $this->db->query(
            "CREATE TABLE IF NOT EXISTS {$this->table('photo_favorites')} (
                photo_id   BIGINT UNSIGNED NOT NULL,
                user_id    INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (photo_id, user_id),
                INDEX idx_photo_fav_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->db->query(
            "ALTER TABLE {$this->table('photo_favorites')}
             ADD CONSTRAINT fk_photo_fav_photo FOREIGN KEY (photo_id)
             REFERENCES {$this->table('photos')}(id) ON DELETE CASCADE"
        );
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table('photo_favorites')}");
        $this->dropTable('photos');
    }
};
