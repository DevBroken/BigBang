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
 * Carga las categorías iniciales de seed_data.sql de forma idempotente.
 *
 * La migración 007 solo crea la tabla; esta migración agrega las filas tanto en
 * instalaciones nuevas como en las que ya tenían la tabla vacía.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = \App\Support\DefaultCategories::all();

        // Primero las padres, para poder resolver el parent_id de los hijos.
        foreach (array_merge(
            array_filter($rows, static fn (array $r): bool => $r['parent'] === null),
            array_filter($rows, static fn (array $r): bool => $r['parent'] !== null)
        ) as $row) {
            $existing = $this->db->fetch(
                'SELECT id FROM @categories WHERE slug = :s LIMIT 1',
                ['s' => $row['slug']]
            );
            if ($existing !== null) {
                continue;
            }

            $parentId = null;
            if ($row['parent'] !== null) {
                $parent = $this->db->fetch(
                    'SELECT id FROM @categories WHERE slug = :s LIMIT 1',
                    ['s' => $row['parent']]
                );
                $parentId = $parent === null ? null : (int) $parent['id'];
            }

            $this->db->insert('categories', [
                'parent_id' => $parentId,
                'name' => $row['name'],
                'slug' => $row['slug'],
                'description' => $row['description'],
                'icon' => $row['icon'],
                'color' => $row['color'],
                'sort_order' => $row['sort_order'],
                'is_active' => 1,
            ]);
        }
    }

    public function down(): void
    {
        foreach (\App\Support\DefaultCategories::all() as $row) {
            $this->db->query('DELETE FROM @categories WHERE slug = :s', ['s' => $row['slug']]);
        }
    }
};
