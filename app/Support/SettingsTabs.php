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
 * Pestañas del panel de configuración y sus URLs canónicas.
 */
final class SettingsTabs
{
    /** @var array<string, string> */
    private const TABS = [
        'general' => 'General',
        'seo' => 'SEO',
        'registro' => 'Registro',
        'security' => 'Seguridad',
        'points' => 'Puntos',
        'home' => 'Home',
        'fotos' => 'Fotos',
        'mantenimiento' => 'Mantenimiento',
    ];

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::TABS;
    }

    public static function isValid(string $tab): bool
    {
        return isset(self::TABS[$tab]);
    }

    public static function url(string $tab): string
    {
        if (!self::isValid($tab) || $tab === 'general') {
            return '/admin/settings';
        }

        return '/admin/settings/' . $tab;
    }
}
