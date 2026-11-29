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
 * Migration: Create settings table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('settings', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `group`         VARCHAR(50) NOT NULL,
                `key`           VARCHAR(100) NOT NULL,
                value           TEXT NULL,
                type            ENUM('string','integer','boolean','json','text') NOT NULL DEFAULT 'string',
                is_public       TINYINT(1) NOT NULL DEFAULT 0,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_settings_key (`group`, `key`),
                INDEX idx_settings_group (`group`)
            SQL;
        });

        // Idempotente: si el install ya las cargó, no duplicar.
        if ($this->db->count('settings') > 0) {
            return;
        }

        // Insert default settings (merged from 013 + 021)
        $settings = [
            // App group
            ['group' => 'app', 'key' => 'name', 'value' => $_ENV['APP_NAME'] ?? 'BigBang', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'url', 'value' => $_ENV['APP_URL'] ?? 'http://localhost', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'slogan', 'value' => $_ENV['APP_SLOGAN'] ?? '', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'description', 'value' => '', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'seo_title', 'value' => '', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'seo_description', 'value' => '', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'google_analytics_id', 'value' => '', 'type' => 'string', 'is_public' => 1],
            ['group' => 'app', 'key' => 'email', 'value' => $_ENV['APP_EMAIL'] ?? '', 'type' => 'string', 'is_public' => 0],
            ['group' => 'app', 'key' => 'offline', 'value' => '0', 'type' => 'boolean', 'is_public' => 0],
            ['group' => 'app', 'key' => 'theme', 'value' => 'default', 'type' => 'string', 'is_public' => 1],

            // Registration group
            ['group' => 'registration', 'key' => 'enabled', 'value' => '1', 'type' => 'boolean', 'is_public' => 1],
            ['group' => 'registration', 'key' => 'activation_required', 'value' => '1', 'type' => 'boolean', 'is_public' => 0],
            ['group' => 'registration', 'key' => 'default_rank', 'value' => '1', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'registration', 'key' => 'min_username_length', 'value' => '6', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'registration', 'key' => 'min_password_length', 'value' => '8', 'type' => 'integer', 'is_public' => 0],
            // Captcha (under registration)
            ['group' => 'registration', 'key' => 'captcha_provider', 'value' => $_ENV['CAPTCHA_PROVIDER'] ?? 'none', 'type' => 'string', 'is_public' => 0],
            ['group' => 'registration', 'key' => 'captcha_site_key', 'value' => $_ENV['CAPTCHA_SITE_KEY'] ?? '', 'type' => 'string', 'is_public' => 0],
            ['group' => 'registration', 'key' => 'captcha_secret_key', 'value' => $_ENV['CAPTCHA_SECRET_KEY'] ?? '', 'type' => 'string', 'is_public' => 0],

            // Security group
            ['group' => 'security', 'key' => 'login_attempts', 'value' => '5', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'security', 'key' => 'lockout_duration', 'value' => '30', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'security', 'key' => 'session_lifetime', 'value' => '7200', 'type' => 'integer', 'is_public' => 0],

            // Points group
            ['group' => 'points', 'key' => 'daily_points', 'value' => '10', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'points', 'key' => 'max_points_per_post', 'value' => '50', 'type' => 'integer', 'is_public' => 0],

            // Maintenance group
            ['group' => 'maintenance', 'key' => 'mode', 'value' => '0', 'type' => 'integer', 'is_public' => 0],
            ['group' => 'maintenance', 'key' => 'message', 'value' => 'El sitio está en mantenimiento. Prueba más tarde.', 'type' => 'string', 'is_public' => 0],

            // Home group
            ['group' => 'home', 'key' => 'posts_per_page', 'value' => '10', 'type' => 'integer', 'is_public' => 0],
        ];

        foreach ($settings as $setting) {
            $this->db->insert('settings', $setting);
        }
    }

    public function down(): void
    {
        $this->dropTable('settings');
    }
};