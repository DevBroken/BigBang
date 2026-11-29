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
 * Submenús de la galería: Subir foto / Mis fotos / Favoritos.
 *
 * La migración 031 ya corrió en muchas instalaciones, así que esta agrega
 * solo los hijos nuevos de /fotos. Idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        $parent = $this->db->fetch(
            'SELECT id FROM @menu_items WHERE url = :u LIMIT 1',
            ['u' => '/fotos']
        );
        if ($parent === null) {
            return;
        }
        $parentId = (int) $parent['id'];

        foreach (\App\Support\DefaultMenu::children() as $child) {
            if ($child['parent_url'] !== '/fotos') {
                continue;
            }

            $exists = $this->db->fetch(
                'SELECT id FROM @menu_items WHERE url = :u AND parent_id = :p LIMIT 1',
                ['u' => $child['url'], 'p' => $parentId]
            );
            if ($exists !== null) {
                continue;
            }

            $this->db->insert('menu_items', [
                'label' => $child['label'],
                'url' => $child['url'],
                'icon' => $child['icon'] ?? 'link',
                'parent_id' => $parentId,
                'position' => $child['position'] ?? 0,
                'visibility' => $child['visibility'] ?? 'public',
                'min_rank_id' => null,
                'is_active' => 1,
            ]);
        }
    }

    public function down(): void
    {
        foreach (['/fotos/subir', '/fotos/mias', '/fotos/favoritos'] as $url) {
            $this->db->query('DELETE FROM @menu_items WHERE url = :u', ['u' => $url]);
        }
    }
};
