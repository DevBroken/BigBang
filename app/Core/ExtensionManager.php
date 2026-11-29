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

use App\Domain\Entities\Extension;
use App\Repository\ExtensionRepository;
use App\Support\ExtensionScanner;
use App\Support\Logger;

/**
 * Extension Manager - Unified loader for mods, plugins and pages
 */
final class ExtensionManager
{
    /**
     * Namespaces allowed to provide hook callbacks.
     *
     * @var string[]
     */
    private const ALLOWED_CALLBACK_NAMESPACES = [
        'Extends\\Mods\\',
        'Extends\\Plugins\\',
        'Extends\\Pages\\',
    ];

    private ExtensionRepository $repository;
    private HookManager $hooks;
    private bool $loaded = false;
    private ?Logger $logger;
    private ?ExtensionScanner $scanner;
    private ExtensionDownMigration $downMigration;

    public function __construct(
        ExtensionRepository $repository,
        HookManager $hooks,
        ?Logger $logger = null,
        ?ExtensionScanner $scanner = null,
        ?ExtensionDownMigration $downMigration = null
    )
    {
        $this->repository = $repository;
        $this->hooks = $hooks;
        $this->logger = $logger;
        $this->scanner = $scanner;
        $this->downMigration = $downMigration ?? new ExtensionDownMigration($logger);
    }

    /**
     * Install an extension programmatically.
     *
     * The package is analyzed BEFORE anything is written or executed. A
     * package with CRITICAL findings (destructive SQL, privilege escalation,
     * exfiltration) is rejected and nothing is installed.
     */
    public function install(string $slug, string $type, array $data = []): bool
    {
        $existing = $this->repository->findBySlug($slug);
        if ($existing !== null) {
            return false;
        }

        $path = $data['path'] ?? BASE_PATH . "/extends/{$type}s/{$slug}";

        if (!$this->passesSecurityScan($path, $slug)) {
            return false;
        }

        $extension = new Extension();
        $extension->extType = $type;
        $extension->slug = $slug;
        $extension->name = $data['name'] ?? $slug;
        $extension->description = $data['description'] ?? '';
        $extension->version = $data['version'] ?? '1.0.0';
        $extension->author = $data['author'] ?? '';
        $extension->status = 'installed';

        $id = $this->repository->create($extension);

        $migrationPath = $path . '/migration';
        if (is_dir($migrationPath)) {
            $this->runMigrations($migrationPath);
        }

        return $id > 0;
    }

    /**
     * Analyze the package before installing it.
     *
     * Without this check, any code path that installs an extension (mods,
     * pages, plugins or a future API) would run the package's migrations
     * without any review.
     */
    private function passesSecurityScan(string $path, string $slug): bool
    {
        if ($this->scanner === null || !is_dir($path)) {
            return true;
        }

        $result = $this->scanner->scanDirectory($path);
        $verdict = $this->scanner->evaluate($result);

        if (!$verdict['allowed']) {
            $this->logger?->error('Extension install blocked by security scan', [
                'extension' => $slug,
                'reasons' => $verdict['reasons'],
            ]);

            return false;
        }

        return true;
    }

    /**
     * @param bool $dropData Requiere confirmación explícita para borrar tablas.
     */
    public function uninstall(string $slug, bool $dropData = false): bool
    {
        $extension = $this->repository->findBySlug($slug);
        if ($extension === null) {
            return false;
        }

        if ($dropData) {
            $result = $this->downMigration->run($extension->extType, $slug);
            if (!$result['ok']) {
                return false;
            }
        }

        $this->repository->deleteHooks($extension->id);
        $this->repository->delete($extension->id);
        return true;
    }

    public function activate(string $slug): bool
    {
        $extension = $this->repository->findBySlug($slug);
        if ($extension === null) {
            return false;
        }

        $this->repository->updateStatus($extension->id, 'active');
        return true;
    }

    public function deactivate(string $slug): bool
    {
        $extension = $this->repository->findBySlug($slug);
        if ($extension === null) {
            return false;
        }

        $this->repository->updateStatus($extension->id, 'disabled');
        return true;
    }

    public function getByType(string $type): array
    {
        return $this->repository->getByType($type);
    }

    public function getActive(): array
    {
        return $this->repository->getActive();
    }

    public function getAll(): array
    {
        return $this->repository->getAll();
    }

    public function loadActive(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $activeExtensions = $this->repository->getActive();

        foreach ($activeExtensions as $extension) {
            $this->loadExtension($extension);
        }
    }

    public function registerHook(string $slug, string $hookName, string $callbackClass, string $callbackMethod, int $priority = 10, bool $isFilter = false): void
    {
        $extension = $this->repository->findBySlug($slug);
        if ($extension === null) {
            return;
        }

        $this->repository->registerHook($extension->id, $hookName, $callbackClass, $callbackMethod, $priority, $isFilter);
    }

    private function loadExtension(Extension $extension): void
    {
        $hooks = $this->repository->getHooksByExtension($extension->id);

        foreach ($hooks as $hook) {
            $class = $hook['callback_class'] ?? '';
            $method = $hook['callback_method'] ?? '';

            if (!$this->isAllowedCallbackClass($class) || !$this->isAllowedCallbackMethod($class, $method)) {
                $this->logger?->error("Hook rejected: callback not allowed", [
                    'extension' => $extension->slug,
                    'class' => $class,
                    'method' => $method,
                ]);
                continue;
            }

            try {
                $callback = [new $class(), $method];

                if ((int) $hook['is_filter'] === 1) {
                    $this->hooks->addFilter($hook['hook_name'], $callback, (int) $hook['priority']);
                } else {
                    // El id permite ejecutar y ordenar los callbacks por separado
                    // (widgets de la barra lateral).
                    $this->hooks->addAction($hook['hook_name'], $callback, (int) $hook['priority'], $extension->slug);
                }
            } catch (\Throwable $e) {
                $this->logger?->error("Hook callback failed to load", [
                    'extension' => $extension->slug,
                    'class' => $class,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Only classes inside the extension namespaces may be used as hook callbacks.
     *
     * A migration of an untrusted extension could otherwise register a hook
     * pointing to any class of the application and get it instantiated on
     * every request.
     *
     * @see .wiki/15-auditoria-seguridad-extensiones.md (V3)
     */
    private function isAllowedCallbackClass(string $class): bool
    {
        if ($class === '') {
            return false;
        }

        foreach (self::ALLOWED_CALLBACK_NAMESPACES as $namespace) {
            if (str_starts_with($class, $namespace)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The callback method must exist and be public on the given class.
     */
    private function isAllowedCallbackMethod(string $class, string $method): bool
    {
        if ($method === '' || !method_exists($class, $method)) {
            return false;
        }

        try {
            $reflection = new \ReflectionMethod($class, $method);
        } catch (\Throwable $e) {
            return false;
        }

        return $reflection->isPublic() && !$reflection->isStatic() && !$reflection->isAbstract();
    }

    private function runMigrations(string $migrationPath): void
    {
        $files = glob($migrationPath . '/*.php');
        if (empty($files)) {
            return;
        }

        sort($files);

        foreach ($files as $file) {
            try {
                require_once $file;
            } catch (\Exception $e) {
                $this->logger?->warning("Migration failed: {$file}:", [
                    'message' => $e->getMessage()
                ]);
            }
        }
    }
}
