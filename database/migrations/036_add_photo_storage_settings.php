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
 * Backend de almacenamiento de fotos, configurable desde /admin/settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            ['key' => 'storage', 'value' => 'local', 'type' => 'string'],
            ['key' => 'imgur_client_id', 'value' => '', 'type' => 'string'],
            ['key' => 'cloudinary_cloud_name', 'value' => '', 'type' => 'string'],
            ['key' => 'cloudinary_upload_preset', 'value' => '', 'type' => 'string'],
            ['key' => 'cloudinary_api_key', 'value' => '', 'type' => 'string'],
            ['key' => 'cloudinary_api_secret', 'value' => '', 'type' => 'string'],
        ];

        foreach ($settings as $setting) {
            $exists = $this->db->fetch(
                'SELECT id FROM @settings WHERE `group` = :g AND `key` = :k',
                ['g' => 'photos', 'k' => $setting['key']]
            );

            if ($exists === null) {
                $this->db->insert('settings', [
                    'group' => 'photos',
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
        $this->db->query("DELETE FROM @settings WHERE `group` = 'photos'");
    }
};
