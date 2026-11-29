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
 * Migration: Create member_config table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('member_config', function () {
            return <<<'SQL'
                user_id         BIGINT UNSIGNED PRIMARY KEY,
                avatar          VARCHAR(255) NULL,
                cover           VARCHAR(255) NULL,
                bio             TEXT NULL,
                website         VARCHAR(255) NULL,
                location        VARCHAR(100) NULL,
                gender          ENUM('none','male','female','other') NOT NULL DEFAULT 'none',
                country_code    CHAR(2) NOT NULL DEFAULT 'XX',
                birthdate       DATE NULL,
                signature       TEXT NULL,
                social_links      JSON NULL,
                notification_prefs JSON NULL,
                theme_preference  VARCHAR(50) NULL,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            SQL;
        });

        // Add foreign key for user_id
        $this->db->query(
            "ALTER TABLE {$this->table('member_config')} ADD CONSTRAINT fk_member_config_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('member_config');
    }
};
