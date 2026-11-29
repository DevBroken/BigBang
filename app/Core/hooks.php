<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\App\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Core\HookManager;

function add_action(string $hook, callable $callback, int $priority = 10, ?string $id = null): void
{
    HookManager::getInstance()->addAction($hook, $callback, $priority, $id);
}

function do_action(string $hook, mixed ...$args): void
{
    HookManager::getInstance()->doAction($hook, ...$args);
}

function get_action_output(string $hook, mixed ...$args): string
{
    return HookManager::getInstance()->getActionOutput($hook, ...$args);
}

function add_filter(string $hook, callable $callback, int $priority = 10): void
{
    HookManager::getInstance()->addFilter($hook, $callback, $priority);
}

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    return HookManager::getInstance()->applyFilters($hook, $value, ...$args);
}

function remove_action(string $hook, callable $callback): void
{
    HookManager::getInstance()->removeAction($hook, $callback);
}

function remove_filter(string $hook, callable $callback): void
{
    HookManager::getInstance()->removeFilter($hook, $callback);
}
