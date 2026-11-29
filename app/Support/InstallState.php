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
 * Estado de instalación para los scripts CLI, antes de construir el contenedor.
 */
final class InstallState
{
    private const REQUIRED_KEYS = ['DB_DRIVER', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'APP_URL'];

    public static function isInstalled(): bool
    {
        return file_exists(BASE_PATH . '/.env') && file_exists(BASE_PATH . '/storage/.installed');
    }

    /**
     * El instalador web deja placeholders (@DRIVER, @HOST, ...) hasta el paso
     * final. Mientras estén, la base de datos no puede inicializarse.
     */
    public static function hasPlaceholders(): bool
    {
        foreach (self::REQUIRED_KEYS as $key) {
            $value = trim((string) ($_ENV[$key] ?? ''));
            if ($value === '' || str_starts_with($value, '@')) {
                return true;
            }
        }

        return false;
    }
}
