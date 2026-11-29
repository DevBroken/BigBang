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
 * Etiquetas de verificación de dominio (Search Console, Bing, Yandex, etc.).
 *
 * Formato: una por línea, `nombre=contenido`. Se validan al renderizar.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = $this->db->fetch(
            'SELECT id FROM @settings WHERE `group` = :g AND `key` = :k',
            ['g' => 'seo', 'k' => 'verification_tags']
        );

        if ($exists === null) {
            $this->db->insert('settings', [
                'group' => 'seo',
                'key' => 'verification_tags',
                'value' => '',
                'type' => 'text',
                'is_public' => 0,
            ]);
        }
    }

    public function down(): void
    {
        $this->db->query("DELETE FROM @settings WHERE `group` = 'seo' AND `key` = 'verification_tags'");
    }
};
