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
 * Migration: Create extensions and hooks_register tables
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS @extensions (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ext_type        ENUM('mod', 'plugin', 'page') NOT NULL,
            slug            VARCHAR(100) NOT NULL UNIQUE,
            name            VARCHAR(255) NOT NULL,
            description     TEXT NULL,
            version         VARCHAR(20) NOT NULL DEFAULT '1.0.0',
            author          VARCHAR(100) NULL,
            status          ENUM('installed', 'active', 'disabled') NOT NULL DEFAULT 'installed',
            config          JSON NULL,
            installed_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_ext_type (ext_type),
            INDEX idx_ext_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS @hooks_register (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            extension_id    INT UNSIGNED NOT NULL,
            hook_name       VARCHAR(100) NOT NULL,
            callback_class  VARCHAR(255) NOT NULL,
            callback_method VARCHAR(100) NOT NULL,
            priority        INT UNSIGNED NOT NULL DEFAULT 10,
            is_filter       TINYINT(1) NOT NULL DEFAULT 0,
            status          TINYINT(1) NOT NULL DEFAULT 1,
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (extension_id) REFERENCES @extensions(id) ON DELETE CASCADE,
            INDEX idx_hook_name (hook_name),
            INDEX idx_hook_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS @hooks_register");
        $this->db->query("DROP TABLE IF EXISTS @extensions");
    }
};
