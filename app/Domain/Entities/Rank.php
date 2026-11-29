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

final class Rank extends Entity
{
    public int $id = 0;
    public string $slug = '';
    public string $name = '';
    public int $minPoints = 0;
    public int $minDays = 0;
    public int $minPosts = 0;
    public int $minPhotos = 0;
    public int $minComments = 0;
    public ?string $badgeIcon = null;
    public ?string $badgeColor = null;
    public int $sortOrder = 0;
    public bool $isActive = true;
    public string $createdAt = '';
    public string $updatedAt = '';

    public function toArray(): array
    {
        return parent::toArray();
    }
}
