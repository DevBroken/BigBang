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

use DI\Container;
use Psr\Container\ContainerInterface;
use App\Support\Logger;

/**
 * RouteLoader - discovers and loads route modules.
 *
 * Sources:
 *   - routes/[name]/index.php              (system routes per domain)
 *   - extends/pages/[name]/route/index.php (theme/extension pages)
 *   - routes/web.php                       (orchestrator)
 */
final class RouteLoader
{
    private ContainerInterface $container;
    private string $routesPath;
    private string $pagesPath;
    private ?Logger $logger;

    public function __construct(
        ContainerInterface $container,
        ?string $routesPath = null,
        ?string $pagesPath = null,
        ?Logger $logger = null
    )
    {
        $route = dirname(__DIR__, 2);
        $this->container = $container;
        $this->routesPath = $routesPath ?? (defined('BASE_PATH') ? BASE_PATH . '/routes' : $route . '/routes');
        $this->pagesPath = $pagesPath ?? (defined('BASE_PATH') ? BASE_PATH . '/extends/pages' : $route . '/extends/pages');
        $this->logger = $logger;
    }

    /**
     * Load all system route modules from routes/[name]/index.php
     * Returns array of loaded module names.
     */
    public function loadSystemRoutes(): array
    {
        return $this->loadFromDir($this->routesPath);
    }

    /**
     * Load all page route modules from extends/pages/[name]/route/index.php
     * Also registers templates from extends/pages/[name]/templates/ if it exists.
     * Returns array of loaded page names.
     *
     * Security: a page's route/index.php is arbitrary PHP that runs on every
     * request. Only pages that are registered AND enabled in the database are
     * loaded, so dropping a folder into extends/pages/ is not enough to get
     * code execution.
     *
     * @see .wiki/15-auditoria-seguridad-extensiones.md (V1)
     */
    public function loadPageRoutes(): array
    {
        $loaded = [];
        if (!is_dir($this->pagesPath)) {
            return $loaded;
        }

        $enabled = $this->getEnabledPages();

        foreach (glob($this->pagesPath . '/*/route/index.php') ?: [] as $file) {
            $pageName = basename(dirname(dirname($file)));

            // Skip pages that are not enabled (unregistered or deactivated).
            if ($enabled !== null && !isset($enabled[$pageName])) {
                $this->logger?->info("Page route skipped (not enabled)", ['page' => $pageName]);
                continue;
            }

            // Register page templates if directory exists
            $templatesDir = $this->pagesPath . '/' . $pageName . '/templates';
            if (is_dir($templatesDir)) {
                $this->registerPageTemplates($pageName, $templatesDir);
            }

            if ($this->includeRouteFile($file, "page:{$pageName}")) {
                $loaded[] = $pageName;
            }
        }

        return $loaded;
    }

    /**
     * Slugs of the pages that are registered and enabled in the database.
     *
     * Returns null when the check cannot be performed (e.g. the extensions
     * table does not exist yet), in which case the caller falls back to
     * loading every page found on disk.
     *
     * @return array<string, true>|null
     */
    private function getEnabledPages(): ?array
    {
        try {
            $db = $this->container->get(\App\Database\DatabaseInterface::class);

            $rows = $db->fetchAll(
                "SELECT slug FROM @extensions WHERE ext_type = 'page' AND status = 'active'"
            );

            $enabled = [];
            foreach ($rows as $row) {
                $enabled[$row['slug']] = true;
            }

            return $enabled;
        } catch (\Throwable $e) {
            $this->logger?->warning("Could not read enabled pages, loading all", [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Register a page's templates directory with the View.
     *
     * The directory is added to the global template search path (so includes
     * work) and also registered under the page slug so that templates with
     * the same name in different pages don't collide.
     */
    private function registerPageTemplates(string $pageName, string $templatesDir): void
    {
        try {
            $view = $this->container->get(\App\Http\View::class);
            $view->addTemplateDir($templatesDir);
            $view->registerPageTemplates($pageName, $templatesDir);
        } catch (\Throwable $e) {
            $this->logger?->warning("registerPageTemplates:", [
                'message' => 'View not yet available'
            ]);
        }
    }

    /**
     * Load a single named route module.
     */
    public function loadRoute(string $name): bool
    {
        $file = $this->routesPath . '/' . $name . '/index.php';
        return $this->includeRouteFile($file, "module:{$name}");
    }

    /**
     * Scan a directory for subdirectories containing index.php (route modules).
     */
    private function loadFromDir(string $dir): array
    {
        $loaded = [];
        if (!is_dir($dir)) {
            return $loaded;
        }

        // Get subdirectories only (skip files like web.php / installer.php)
        $modules = array_filter(
            glob($dir . '/*', GLOB_ONLYDIR) ?: [],
            fn($path) => file_exists($path . '/index.php')
        );

        foreach ($modules as $moduleDir) {
            $name = basename($moduleDir);
            if ($this->includeRouteFile($moduleDir . '/index.php', "module:{$name}")) {
                $loaded[] = $name;
            }
        }

        return $loaded;
    }

    /**
     * Include a route file inside a sandbox with $router and $container in scope.
     */
    private function includeRouteFile(string $file, string $context): bool
    {
        if (!file_exists($file)) {
            return false;
        }

        $router = $this->container->get(Router::class);
        $container = $this->container;

        try {
            (function () use ($router, $container, $file) {
                require $file;
            })();

            return true;
        } catch (\Throwable $e) {
            $this->logger?->error("Failed to load route file: {$context}", [
                'file' => $file,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
