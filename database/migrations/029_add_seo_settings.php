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
 * Ajustes de SEO para robots.txt y sitemap.xml generados en cada request.
 *
 * Idempotente: si el administrador ya tocó alguna clave, se conserva su valor.
 */
return new class extends Migration
{
    public function up(): void
    {
        $disallow = implode("\n", [
            '/admin',
            '/settings',
            '/cuenta',
            '/notifications',
            '/mensajes',
            '/api/',
            '/install',
            '/upgrade.php',
            '/vendor/',
            '/app/',
            '/config/',
            '/bootstrap/',
            '/database/',
            '/routes/',
            '/bin/',
            '/scripts/',
            '/tools/',
            '/tests/',
            '/storage/',
        ]);

        $settings = [
            // Vacío = detectar el host actual del request (recomendado).
            ['key' => 'base_url', 'value' => '', 'type' => 'string'],
            ['key' => 'robots_enabled', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'robots_disallow', 'value' => $disallow, 'type' => 'text'],
            ['key' => 'sitemap_enabled', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'sitemap_include_posts', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'sitemap_posts_limit', 'value' => '500', 'type' => 'integer'],
            ['key' => 'sitemap_extra_urls', 'value' => '', 'type' => 'text'],
        ];

        foreach ($settings as $setting) {
            $exists = $this->db->fetch(
                'SELECT id FROM @settings WHERE `group` = :g AND `key` = :k',
                ['g' => 'seo', 'k' => $setting['key']]
            );

            if ($exists === null) {
                $this->db->insert('settings', [
                    'group' => 'seo',
                    'key' => $setting['key'],
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'is_public' => 0,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->db->query("DELETE FROM @settings WHERE `group` = 'seo'");
    }
};
