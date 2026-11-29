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
 * Permite desactivar la compresión de HTML desde /admin/settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = $this->db->fetch(
            'SELECT id FROM @settings WHERE `group` = :g AND `key` = :k',
            ['g' => 'app', 'k' => 'minify_html']
        );

        if ($exists === null) {
            $this->db->insert('settings', [
                'group' => 'app',
                'key' => 'minify_html',
                'value' => '1',
                'type' => 'boolean',
                'is_public' => 0,
            ]);
        }
    }

    public function down(): void
    {
        $this->db->query("DELETE FROM @settings WHERE `group` = 'app' AND `key` = 'minify_html'");
    }
};
