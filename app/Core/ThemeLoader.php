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

use App\Support\Logger;

/**
 * Theme Loader
 * Reads .theme.json and manages theme templates
 */
final class ThemeLoader
{
    private string $themesPath;
    private string $activeTheme;
    private ?array $themeConfig = null;
    private ?array $parentConfig = null;
    private ?Logger $logger;

    public function __construct(
        string $themesPath,
        string $activeTheme = 'default',
        ?Logger $logger = null
    )
    {
        $this->themesPath = $themesPath;
        $this->activeTheme = $activeTheme;
        $this->logger = $logger;
    }

    /**
     * Get active theme name
     */
    public function getActiveTheme(): string
    {
        return $this->activeTheme;
    }

    /**
     * Get themes path
     */
    public function getThemesPath(): string
    {
        return $this->themesPath;
    }

    /**
     * Set active theme
     */
    public function setActiveTheme(string $theme): void
    {
        $this->activeTheme = $theme;
        $this->themeConfig = null;
        $this->parentConfig = null;
    }

    /**
     * Get theme config from .theme.json
     */
    public function getConfig(): array
    {
        if ($this->themeConfig !== null) {
            return $this->themeConfig;
        }

        $configPath = $this->themesPath . '/' . $this->activeTheme . '/.theme.json';

        if (!file_exists($configPath)) {
            throw new \RuntimeException("Theme config not found: {$configPath}");
        }

        $json = file_get_contents($configPath);
        $config = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid theme config: " . json_last_error_msg());
        }

        $this->themeConfig = $config;

        // Load parent config if this is a child theme
        if (isset($config['child'])) {
            $this->parentConfig = $this->loadParentConfig($config['child']);
        }

        return $this->themeConfig;
    }

    /**
     * Get parent theme config
     */
    public function getParentConfig(): ?array
    {
        return $this->parentConfig;
    }

    /**
     * Check if this is a child theme
     */
    public function isChildTheme(): bool
    {
        $config = $this->getConfig();
        return isset($config['child']);
    }

    /**
     * Get template path (with parent fallback)
     */
    public function getTemplatePath(string $template): string
    {
        $path = $this->themesPath . '/' . $this->activeTheme . '/templates/' . $template;

        if (file_exists($path)) {
            return $path;
        }

        // Fallback to parent theme if child theme
        if ($this->isChildTheme()) {
            $parentTheme = $this->getConfig()['child'];
            $parentPath = $this->themesPath . '/' . $parentTheme . '/templates/' . $template;

            if (file_exists($parentPath)) {
                return $parentPath;
            }
        }

        // Fallback to default theme
        $defaultPath = $this->themesPath . '/default/templates/' . $template;
        if (file_exists($defaultPath)) {
            return $defaultPath;
        }

        throw new \RuntimeException("Template not found: {$template}");
    }

    /**
     * Get all available themes
     */
    public function getAvailableThemes(): array
    {
        $themes = [];
        $dirs = glob($this->themesPath . '/*', GLOB_ONLYDIR);

        foreach ($dirs as $dir) {
            $name = basename($dir);
            $configPath = $dir . '/.theme.json';

            if (file_exists($configPath)) {
                $json = file_get_contents($configPath);
                $config = json_decode($json, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $themes[$name] = $config;

                    $this->logger?->info("ThemeLoader:", [
                        'folder' => $name,
                        'config' => json_encode($config)
                    ]);
                }
            }
        }

        return $themes;
    }

    /**
     * Get CSS variables for the theme
     */
    public function getCssVariables(): array
    {
        $config = $this->getConfig();
        return $config['css_variables'] ?? [];
    }

    /**
     * Get theme colors
     */
    public function getColors(): array
    {
        $config = $this->getConfig();
        return $config['colors'] ?? [];
    }

    private function loadParentConfig(string $parentTheme): array
    {
        $configPath = $this->themesPath . '/' . $parentTheme . '/.theme.json';

        if (!file_exists($configPath)) {
            throw new \RuntimeException("Parent theme config not found: {$parentTheme}");
        }

        $json = file_get_contents($configPath);
        $config = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid parent theme config: " . json_last_error_msg());
        }

        return $config;
    }
}
