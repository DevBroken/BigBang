<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

/**
 * Categorías iniciales, las mismas de database/seeds/seed_data.sql.
 */
final class DefaultCategories
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'name' => 'Tecnología',
                'slug' => 'tecnologia',
                'description' => 'Noticias y discusiones sobre tecnología, software y hardware.',
                'icon' => 'cpu',
                'color' => '#0A84FF',
                'sort_order' => 1,
                'parent' => null,
            ],
            [
                'name' => 'Gaming',
                'slug' => 'gaming',
                'description' => 'Videojuegos, consolas y cultura gamer.',
                'icon' => 'gamepad',
                'color' => '#FF375F',
                'sort_order' => 2,
                'parent' => null,
            ],
            [
                'name' => 'Ciencia',
                'slug' => 'ciencia',
                'description' => 'Descubrimientos, investigación y divulgación científica.',
                'icon' => 'flask',
                'color' => '#30D158',
                'sort_order' => 3,
                'parent' => null,
            ],
            [
                'name' => 'Arte y Diseño',
                'slug' => 'arte-y-diseno',
                'description' => 'Ilustración, diseño gráfico, fotografía y creatividad.',
                'icon' => 'palette',
                'color' => '#BF5AF2',
                'sort_order' => 4,
                'parent' => null,
            ],
            [
                'name' => 'Programación',
                'slug' => 'programacion',
                'description' => 'Lenguajes, frameworks, bugs y buenas prácticas.',
                'icon' => 'code',
                'color' => '#FF9F0A',
                'sort_order' => 5,
                'parent' => null,
            ],
            [
                'name' => 'PHP',
                'slug' => 'php',
                'description' => 'Todo sobre PHP y su ecosistema.',
                'icon' => 'php',
                'color' => '#777777',
                'sort_order' => 1,
                'parent' => 'programacion',
            ],
            [
                'name' => 'JavaScript',
                'slug' => 'javascript',
                'description' => 'JS, TS, Node y frameworks frontend.',
                'icon' => 'javascript',
                'color' => '#FFD60A',
                'sort_order' => 2,
                'parent' => 'programacion',
            ],
        ];
    }
}
