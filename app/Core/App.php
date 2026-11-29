<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Core;

use Psr\Container\ContainerInterface;

/**
 * Acceso al contenedor para extensiones instalables.
 *
 * Los callbacks de hooks se instancian con `new`, así que no reciben inyección
 * de dependencias. Este punto de acceso les permite pedir los servicios del core
 * sin tener que replicar el bootstrap.
 */
final class App
{
    private static ?ContainerInterface $container = null;

    public static function setContainer(ContainerInterface $container): void
    {
        self::$container = $container;
    }

    public static function container(): ContainerInterface
    {
        if (self::$container === null) {
            throw new \RuntimeException('El contenedor de BigBang todavía no está inicializado.');
        }

        return self::$container;
    }
}
