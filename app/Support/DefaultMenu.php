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
 * Estructura inicial del navbar: padres y sus submenús.
 */
final class DefaultMenu
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function parents(): array
    {
        return [
            ['label' => 'Inicio', 'url' => '/', 'icon' => 'home', 'position' => 0, 'visibility' => 'public'],
            ['label' => 'Posts', 'url' => '/posts', 'icon' => 'file-text', 'position' => 1, 'visibility' => 'public'],
            ['label' => 'Fotos', 'url' => '/fotos', 'icon' => 'image', 'position' => 2, 'visibility' => 'registered'],
            ['label' => 'VIP', 'url' => '/vip', 'icon' => 'star', 'position' => 3, 'visibility' => 'rank', 'min_rank_id' => 10],
            ['label' => 'Admin', 'url' => '/admin', 'icon' => 'shield', 'position' => 4, 'visibility' => 'admin'],
        ];
    }

    /**
     * Cada hijo referencia a su padre por URL (no por ID autoincremental).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function children(): array
    {
        return [
            ['parent_url' => '/posts', 'label' => 'Crear post', 'url' => '/posts/create', 'icon' => 'plus', 'position' => 1, 'visibility' => 'registered'],

            ['parent_url' => '/fotos', 'label' => 'Ir a foto', 'url' => '/fotos/', 'icon' => 'image', 'position' => 1, 'visibility' => 'registered'],
            ['parent_url' => '/fotos', 'label' => 'Subir foto', 'url' => '/fotos/subir', 'icon' => 'camera', 'position' => 2, 'visibility' => 'registered'],
            ['parent_url' => '/fotos', 'label' => 'Mis fotos', 'url' => '/fotos/mias', 'icon' => 'images', 'position' => 3, 'visibility' => 'registered'],
            ['parent_url' => '/fotos', 'label' => 'Favoritos', 'url' => '/fotos/favoritos', 'icon' => 'heart', 'position' => 4, 'visibility' => 'registered'],

            ['parent_url' => '/admin', 'label' => 'Usuarios', 'url' => '/admin/users', 'icon' => 'users', 'position' => 1, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Posts', 'url' => '/admin/posts', 'icon' => 'file-text', 'position' => 2, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Categorías', 'url' => '/admin/categories', 'icon' => 'folder', 'position' => 3, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Páginas', 'url' => '/admin/pages', 'icon' => 'layout', 'position' => 4, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Mods', 'url' => '/admin/mods', 'icon' => 'box', 'position' => 5, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Plugins', 'url' => '/admin/plugins', 'icon' => 'plug', 'position' => 6, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Menú', 'url' => '/admin/menu', 'icon' => 'menu', 'position' => 7, 'visibility' => 'admin'],
            ['parent_url' => '/admin', 'label' => 'Ajustes', 'url' => '/admin/settings', 'icon' => 'settings', 'position' => 8, 'visibility' => 'admin'],
        ];
    }
}
