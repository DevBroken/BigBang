<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Database;

/**
 * Database Factory
 */
final class DatabaseFactory
{
    public static function create(array $config): DatabaseInterface
    {
        $driver = $config['driver'] ?? 'mysql';

        // Durante la instalación el .env todavía tiene placeholders (@DRIVER).
        // No tiramos el error acá: el contenedor debe poder construirse para
        // renderizar /install. La conexión fallará después con un mensaje claro.
        if (!is_string($driver) || $driver === '' || str_starts_with($driver, '@')) {
            $driver = 'mysql';
        }

        return match ($driver) {
            'mysql' => new Drivers\MySQLDriver($config),
            'pgsql' => new Drivers\PostgreSQLDriver($config),
            'pdo' => new Drivers\PDODriver($config),
            default => throw new \InvalidArgumentException("Unsupported database driver: {$driver}"),
        };
    }
}
