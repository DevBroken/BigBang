<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Smarty\Handler
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Smarty\Handler;
use App\Http\Request;

trait AssetHelper
{
    private function resolveFiles(array $params, string $key, string $fallbackKey = ''): array
    {
        if (!empty($params[$key])) {
            return is_array($params[$key]) ? $params[$key] : [$params[$key]];
        }
        if ($fallbackKey !== '' && !empty($params[$fallbackKey])) {
            return is_array($params[$fallbackKey]) ? $params[$fallbackKey] : [$params[$fallbackKey]];
        }
        return [];
    }

    private function resolveAssetPath(
        string $relativePath,
        string $themePath,
        string $systemPath,
        string $activeTheme,
        ?string $parentTheme = null,
        string $subdir = '',
        bool $allowTheme = true
    ): ?string {
        if ($allowTheme) {
            $fromTheme = $this->resolveThemeAsset($relativePath, $activeTheme, $parentTheme, $subdir);
            if ($fromTheme !== null) {
                return $fromTheme;
            }
        }
        if (file_exists($systemPath . '/' . $relativePath)) {
            return '/assets/' . $relativePath;
        }
        return null;
    }

    /**
     * El panel de administración usa siempre sus propios tokens e iconos:
     * un CSS del tema público (p. ej. theme.css) rompería el dashboard.
     */
    private function isAdminPage(string $pageSlug): bool
    {
        return str_starts_with($pageSlug, 'admin/');
    }

    /**
     * Cadena hijo → padre → (luego el caller prueba /assets/ global).
     */
    private function resolveThemeAsset(
        string $relativePath,
        string $activeTheme,
        ?string $parentTheme,
        string $subdir = ''
    ): ?string {
        $suffix = $subdir !== '' ? '/' . trim($subdir, '/') : '';

        if ($this->validThemeName($activeTheme)) {
            $child = BASE_PATH . '/extends/themes/' . $activeTheme . '/assets' . $suffix . '/' . $relativePath;
            if (file_exists($child)) {
                return '/' . $activeTheme . $suffix . '/' . $relativePath;
            }
        }

        if ($parentTheme !== null && $parentTheme !== $activeTheme && $this->validThemeName($parentTheme)) {
            $parent = BASE_PATH . '/extends/themes/' . $parentTheme . '/assets' . $suffix . '/' . $relativePath;
            if (file_exists($parent)) {
                return '/' . $parentTheme . $suffix . '/' . $relativePath;
            }
        }

        return null;
    }

    private function validThemeName(string $theme): bool
    {
        return preg_match('/^[A-Za-z0-9_-]+$/', $theme) === 1;
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function parentThemeFromVars(array $vars): ?string
    {
        $theme = $vars['theme'] ?? null;
        $child = is_array($theme) ? ($theme['child'] ?? null) : null;

        return is_string($child) && $child !== '' ? $child : null;
    }

    private function resolveDashboardPath(string $relativePath, string $dashboardPath): ?string
    {
        if (file_exists($dashboardPath . '/' . $relativePath)) {
            return '/system/' . $relativePath;
        }
        return null;
    }

    /**
     * Assets propios de una página instalable: extends/pages/<slug>/assets/...
     *
     * El slug se valida para que un currentPage manipulado no pueda salir de
     * extends/pages/. La URL pública se sirve con la rewrite /pages/<slug>/css/...
     */
    private function resolvePagePath(string $relativePath, string $pageSlug): ?string
    {
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,60}$/', $pageSlug) !== 1) {
            return null;
        }

        $path = BASE_PATH . '/extends/pages/' . $pageSlug . '/assets/' . $relativePath;
        if (is_file($path)) {
            return '/pages/' . $pageSlug . '/' . $relativePath;
        }

        return null;
    }

    /**
     * Cache-buster para desarrollo: cambia en cada request y evita ver CSS/JS
     * viejo mientras se edita. En producción no se agrega nada para que el
     * caché immutable del .htaccess funcione de verdad.
     */
    private function cacheBuster(): string
    {
        if (($_ENV['APP_ENV'] ?? 'production') !== 'development') {
            return '';
        }

        return '?c_' . time();
    }

    private function getBaseUrl(): string
    {
        // Root-absolute relative URLs keep assets same-origin (avoid CORS
        // blocks on module scripts when APP_URL scheme differs from the request).
        return '';
    }

    private function getActiveThemeName(): string
    {
        return $_ENV['ACTIVE_THEME'] ?? ($_ENV['active_theme'] ?? 'default');
    }

    private function getThemePath(string $activeTheme, string $subdir = ''): string
    {
        $path = BASE_PATH . '/extends/themes/' . $activeTheme . '/assets';
        return $subdir !== '' ? $path . '/' . $subdir : $path;
    }

    private function getSystemPath(string $subdir = ''): string
    {
        $path = BASE_PATH . '/assets';
        return $subdir !== '' ? $path . '/' . $subdir : $path;
    }

    private function getDashboardPath(string $subdir = ''): string
    {
        $path = BASE_PATH . '/resources/system/dashboard/assets';
        return $subdir !== '' ? $path . '/' . $subdir : $path;
    }
}
