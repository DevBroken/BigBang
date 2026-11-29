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

/**
 * Extension Autoloader
 *
 * Loads classes from installed extensions without requiring a manual
 * `composer dump-autoload` after every install.
 *
 * Supported namespaces (must match ExtensionManager::ALLOWED_CALLBACK_NAMESPACES):
 *   Extends\Mods\<ModName>\...    -> extends/mods/<mod-name>/...
 *   Extends\Plugins\<Name>\...    -> extends/plugins/<name>/...
 *   Extends\Pages\<Name>\...      -> extends/pages/<name>/...
 *
 * The folder name is the kebab-case of the namespace segment, e.g.
 * `Extends\Mods\DemoWidget\DemoWidget` -> `extends/mods/demo-widget/DemoWidget.php`
 */
final class ExtensionAutoloader
{
    /**
     * Namespace prefix => base directory.
     */
    private const ROOTS = [
        'Extends\\Mods\\' => '/extends/mods/',
        'Extends\\Plugins\\' => '/extends/plugins/',
        'Extends\\Pages\\' => '/extends/pages/',
    ];

    /**
     * Register the autoloader.
     */
    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            (new self())->load($class);
        });
    }

    /**
     * Try to load a class from an extension directory.
     */
    public function load(string $class): bool
    {
        foreach (self::ROOTS as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $segments = explode('\\', $relative);

            // The first segment is the extension folder in kebab-case.
            $folder = $this->toKebabCase(array_shift($segments));
            $root = BASE_PATH . $baseDir;

            if (!is_dir($root)) {
                continue;
            }

            // Direct hit: <root>/<folder>/<Rest/Of/Class>.php
            $file = $root . $folder . '/' . implode('/', $segments) . '.php';

            if (is_file($file)) {
                require_once $file;
                return class_exists($class, false) || interface_exists($class, false);
            }

            // Fallback: <root>/<folder>/src/<Rest>.php
            $file = $root . $folder . '/src/' . implode('/', $segments) . '.php';

            if (is_file($file)) {
                require_once $file;
                return class_exists($class, false) || interface_exists($class, false);
            }

            // Fallback: <root>/<folder>/<ClassName>.php (class in the root of the folder)
            $file = $root . $folder . '/' . end($segments) . '.php';

            if (is_file($file)) {
                require_once $file;
                return class_exists($class, false) || interface_exists($class, false);
            }
        }

        return false;
    }

    /**
     * Convert a namespace segment to a kebab-case folder name.
     *
     * DemoWidget -> demo-widget
     * WeatherWidget -> weather-widget
     */
    private function toKebabCase(string $segment): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $segment) ?? $segment);
    }
}
