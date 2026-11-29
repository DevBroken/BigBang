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
 * Role entity
 */
final class Role extends Entity
{
    public int $id = 0;
    public string $slug = '';
    public string $name = '';
    public ?string $color = null;
    public ?string $icon = null;
    public int $level = 0;
    public bool $isDefault = false;
    public bool $isActive = true;
    public string $createdAt = '';
    public string $updatedAt = '';
    public array $permissions = [];

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        $data['permissions'] = $this->permissions;
        return $data;
    }
}
