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
 * Agrega los submenús iniciales (Posts → Crear post, Admin → Usuarios, etc.).
 *
 * Idempotente: solo inserta padres/hijos que no existan. Instalaciones nuevas
 * ya los reciben desde 019, pero esta migración los garantiza en las viejas.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = [];

        foreach (\App\Support\DefaultMenu::parents() as $item) {
            $row = $this->db->fetch(
                'SELECT id FROM @menu_items WHERE url = :u LIMIT 1',
                ['u' => $item['url']]
            );

            if ($row !== null) {
                $ids[$item['url']] = (int) $row['id'];
                continue;
            }

            $ids[$item['url']] = $this->db->insert('menu_items', [
                'label' => $item['label'],
                'url' => $item['url'],
                'icon' => $item['icon'],
                'parent_id' => null,
                'position' => $item['position'],
                'visibility' => $item['visibility'],
                'min_rank_id' => $item['min_rank_id'] ?? null,
                'is_active' => 1,
            ]);
        }

        foreach (\App\Support\DefaultMenu::children() as $child) {
            $parentId = $ids[$child['parent_url']] ?? null;
            if ($parentId === null) {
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
                'min_rank_id' => $child['min_rank_id'] ?? null,
                'is_active' => 1,
            ]);
        }
    }

    public function down(): void
    {
        foreach (\App\Support\DefaultMenu::children() as $child) {
            $this->db->query(
                "DELETE FROM @menu_items WHERE url = :u AND parent_id IS NOT NULL",
                ['u' => $child['url']]
            );
        }
    }
};
