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
 * Migration: Create reports table (content/user reports for moderation)
 * Uses separate tables for report target types and reasons (extensible)
 */
return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables if they exist (from previous migration)
        $this->db->query("DROP TABLE IF EXISTS {$this->table('reports')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('report_reasons')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('report_target_types')}");
        
        // report_target_types: post, user, comment, message, etc.
        $this->createTable('report_target_types', function () {
            return <<<'SQL'
                id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug        VARCHAR(30) NOT NULL UNIQUE,
                name        VARCHAR(50) NOT NULL,
                description VARCHAR(255) NULL,
                is_active   TINYINT(1) NOT NULL DEFAULT 1,
                sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            SQL;
        });

        // report_reasons: spam, abuse, nsfw, copyright, harassment, etc.
        $this->createTable('report_reasons', function () {
            return <<<'SQL'
                id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug        VARCHAR(30) NOT NULL UNIQUE,
                name        VARCHAR(50) NOT NULL,
                description VARCHAR(255) NULL,
                severity    ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
                is_active   TINYINT(1) NOT NULL DEFAULT 1,
                sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            SQL;
        });

        if ($this->db->count('report_target_types') > 0) {
            return;
        }

        // Insert default target types
        $targetTypes = [
            ['slug' => 'post', 'name' => 'Post', 'description' => 'Un post del foro/blog', 'sort_order' => 1],
            ['slug' => 'user', 'name' => 'Usuario', 'description' => 'Un perfil de usuario', 'sort_order' => 2],
            ['slug' => 'comment', 'name' => 'Comentario', 'description' => 'Un comentario en un post', 'sort_order' => 3],
            ['slug' => 'message', 'name' => 'Mensaje', 'description' => 'Un mensaje privado', 'sort_order' => 4],
        ];
        foreach ($targetTypes as $t) {
            $this->db->insert('report_target_types', $t);
        }

        // Insert default reasons
        $reasons = [
            ['slug' => 'spam', 'name' => 'Spam', 'description' => 'Contenido promocional no solicitado o repetitivo', 'severity' => 'low', 'sort_order' => 1],
            ['slug' => 'abuse', 'name' => 'Abuso', 'description' => 'Lenguaje ofensivo, amenazas o acoso', 'severity' => 'high', 'sort_order' => 2],
            ['slug' => 'nsfw', 'name' => 'Contenido NSFW', 'description' => 'Contenido para adultos no marcado', 'severity' => 'medium', 'sort_order' => 3],
            ['slug' => 'copyright', 'name' => 'Copyright', 'description' => 'Violación de derechos de autor', 'severity' => 'high', 'sort_order' => 4],
            ['slug' => 'harassment', 'name' => 'Acoso', 'description' => 'Comportamiento de acoso hacia otros usuarios', 'severity' => 'high', 'sort_order' => 5],
            ['slug' => 'misinformation', 'name' => 'Desinformación', 'description' => 'Información falsa o engañosa', 'severity' => 'medium', 'sort_order' => 6],
            ['slug' => 'other', 'name' => 'Otro', 'description' => 'Otro motivo no listado', 'severity' => 'low', 'sort_order' => 7],
        ];
        foreach ($reasons as $r) {
            $this->db->insert('report_reasons', $r);
        }

        // Drop old table if it exists (from previous migration with ENUM columns)
        $this->db->query("DROP TABLE IF EXISTS {$this->table('reports')}");
        
        // reports table - references the lookup tables via foreign keys
        $this->createTable('reports', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reporter_id     BIGINT UNSIGNED NOT NULL,
                target_type_id  SMALLINT UNSIGNED NOT NULL,
                target_id       BIGINT UNSIGNED NOT NULL,
                reason_id       SMALLINT UNSIGNED NOT NULL,
                description     VARCHAR(1000) NULL,
                status          ENUM('pending','reviewed','dismissed','actioned') NOT NULL DEFAULT 'pending',
                reviewed_by     BIGINT UNSIGNED NULL,
                reviewed_at     INT UNSIGNED NULL,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_reports_status (status),
                INDEX idx_reports_target (target_type_id, target_id),
                INDEX idx_reports_reporter (reporter_id),
                INDEX idx_reports_reason (reason_id)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('reports')} ADD CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('reports')} ADD CONSTRAINT fk_reports_reviewed_by FOREIGN KEY (reviewed_by) REFERENCES {$this->table('members')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('reports')} ADD CONSTRAINT fk_reports_target_type FOREIGN KEY (target_type_id) REFERENCES {$this->table('report_target_types')}(id) ON DELETE RESTRICT ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('reports')} ADD CONSTRAINT fk_reports_reason FOREIGN KEY (reason_id) REFERENCES {$this->table('report_reasons')}(id) ON DELETE RESTRICT ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table('reports')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('report_reasons')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('report_target_types')}");
    }
};