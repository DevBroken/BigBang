<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Repository
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Repository;

use App\Core\ThemeLoader;
use App\Database\DatabaseInterface;
use App\Support\Logger;

final class ThemeRepository
{
    private ThemeLoader $themeLoader;
    private DatabaseInterface $db;
    private ?Logger $logger;

    public function __construct(ThemeLoader $themeLoader, DatabaseInterface $db, ?Logger $logger = null)
    {
        $this->themeLoader = $themeLoader;
        $this->db = $db;
        $this->logger = $logger;
    }

    public function getAllThemes(): array
    {
        $themes = $this->themeLoader->getAvailableThemes();
        return $themes;
    }

    public function getActiveTheme(): string
    {
        return $this->themeLoader->getActiveTheme();
    }

    public function setActiveTheme(string $theme): bool
    {
        $themes = $this->getAllThemes();

        if (!isset($themes[$theme])) {
            return false;
        }

        $this->themeLoader->setActiveTheme($theme);

        // Persist to database
        $this->db->query(
            "INSERT INTO @settings (`group`, `key`, value, type) VALUES ('app', 'theme', :theme, 'string')
             ON DUPLICATE KEY UPDATE value = VALUES(value)",
            ['theme' => $theme]
        );

        $this->logger?->info("Active theme changed", ['theme' => $theme]);

        return true;
    }

    public function getThemeConfig(string $theme): ?array
    {
        $themes = $this->getAllThemes();

        return $themes[$theme] ?? null;
    }

    public function isThemeActive(string $theme): bool
    {
        return $this->getActiveTheme() === $theme;
    }
}
