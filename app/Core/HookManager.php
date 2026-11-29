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
 * Hooks system for actions and filters
 */
final class HookManager
{
    private static ?self $instance = null;
    private array $actions = [];
    private array $filters = [];
    private array $fired = [];

    private function __construct() {}

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Register an action callback
     *
     * @param string|null $id Identificador del callback (slug de la extensión).
     *                        Permite ejecutar los callbacks por separado.
     */
    public function addAction(string $hook, callable $callback, int $priority = 10, ?string $id = null): void
    {
        $this->actions[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'id' => $id,
        ];
        usort($this->actions[$hook], fn($a, $b) => $a['priority'] <=> $b['priority']);
    }

    /**
     * Execute all callbacks registered for an action
     */
    public function doAction(string $hook, mixed ...$args): void
    {
        $this->fired[$hook] = true;

        if (!isset($this->actions[$hook])) {
            return;
        }

        foreach ($this->actions[$hook] as $registered) {
            echo ($registered['callback'])(...$args);
        }
    }

    /**
     * Get the output from all callbacks registered for an action
     */
    public function getActionOutput(string $hook, mixed ...$args): string
    {
        if (!isset($this->actions[$hook])) {
            return '';
        }

        ob_start();
        foreach ($this->actions[$hook] as $registered) {
            echo ($registered['callback'])(...$args);
        }
        return ob_get_clean();
    }

    /**
     * Get the output of each callback registered for an action, separately.
     *
     * Se usa para los widgets: cada mod devuelve su propio HTML y así se
     * pueden ordenar de forma independiente dentro de la barra lateral.
     *
     * @return array<int, array{id: ?string, priority: int, html: string}>
     */
    public function getActionOutputs(string $hook, mixed ...$args): array
    {
        return $this->collectActionOutputs($hook, null, ...$args);
    }

    /**
     * Igual que getActionOutputs(), pero solo ejecuta los callbacks de los ids
     * indicados. Evita renderizar widgets de otras zonas que están desactivados.
     *
     * @param string[] $ids
     *
     * @return array<int, array{id: ?string, priority: int, html: string}>
     */
    public function getActionOutputsFor(string $hook, array $ids, mixed ...$args): array
    {
        return $this->collectActionOutputs($hook, $ids, ...$args);
    }

    /**
     * @param string[]|null $ids
     *
     * @return array<int, array{id: ?string, priority: int, html: string}>
     */
    private function collectActionOutputs(string $hook, ?array $ids, mixed ...$args): array
    {
        if (!isset($this->actions[$hook])) {
            return [];
        }

        $outputs = [];

        foreach ($this->actions[$hook] as $registered) {
            $id = $registered['id'] ?? null;

            if ($ids !== null && ($id === null || !in_array((string) $id, $ids, true))) {
                continue;
            }

            ob_start();

            try {
                echo ($registered['callback'])(...$args);
            } catch (\Throwable $e) {
                // Un widget roto no debe tumbar la página.
                ob_end_clean();
                $this->fired[$hook] = true;

                $outputs[] = [
                    'id' => $id,
                    'priority' => (int) $registered['priority'],
                    'html' => '',
                ];

                continue;
            }

            $outputs[] = [
                'id' => $id,
                'priority' => (int) $registered['priority'],
                'html' => (string) ob_get_clean(),
            ];
        }

        return $outputs;
    }

    /**
     * Register a filter callback
     */
    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        $this->filters[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
        ];
        usort($this->filters[$hook], fn($a, $b) => $a['priority'] <=> $b['priority']);
    }

    /**
     * Apply all filters to a value
     */
    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        if (!isset($this->filters[$hook])) {
            return $value;
        }

        foreach ($this->filters[$hook] as $registered) {
            $value = ($registered['callback'])($value, ...$args);
        }

        return $value;
    }

    /**
     * Remove a specific action callback
     */
    public function removeAction(string $hook, callable $callback): void
    {
        if (!isset($this->actions[$hook])) {
            return;
        }

        $this->actions[$hook] = array_filter(
            $this->actions[$hook],
            fn($registered) => $registered['callback'] !== $callback
        );
    }

    /**
     * Remove a specific filter callback
     */
    public function removeFilter(string $hook, callable $callback): void
    {
        if (!isset($this->filters[$hook])) {
            return;
        }

        $this->filters[$hook] = array_filter(
            $this->filters[$hook],
            fn($registered) => $registered['callback'] !== $callback
        );
    }

    /**
     * Check if an action has been fired
     */
    public function hasFired(string $hook): bool
    {
        return isset($this->fired[$hook]);
    }

    /**
     * Get all registered actions for a hook
     */
    public function getActions(string $hook): array
    {
        return $this->actions[$hook] ?? [];
    }

    /**
     * Get all registered filters for a hook
     */
    public function getFilters(string $hook): array
    {
        return $this->filters[$hook] ?? [];
    }

    /**
     * Clear all hooks
     */
    public function flush(): void
    {
        $this->actions = [];
        $this->filters = [];
        $this->fired = [];
    }
}



