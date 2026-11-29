<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Entities
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Entities;

use App\Domain\Entity;

/**
 * Extension entity (mod, plugin, or page)
 */
final class Extension extends Entity
{
    public int $id = 0;
    public string $extType = '';
    public string $slug = '';
    public string $name = '';
    public string $description = '';
    public string $version = '1.0.0';
    public string $author = '';
    public string $status = 'installed';
    public array $config = [];
    public string $installedAt = '';
    public string $updatedAt = '';

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isMod(): bool
    {
        return $this->extType === 'mod';
    }

    public function isPlugin(): bool
    {
        return $this->extType === 'plugin';
    }

    public function isPage(): bool
    {
        return $this->extType === 'page';
    }

    public function getPath(): string
    {
        return BASE_PATH . '/extends/' . $this->extType . 's/' . $this->slug;
    }

    public function getMigrationPath(): string
    {
        return $this->getPath() . '/migration';
    }

    public function getTemplatePath(): string
    {
        return $this->getPath() . '/' . $this->slug . '.tpl';
    }
}
