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

final class Comment extends Entity
{
    public int $id = 0;
    public int $postId = 0;
    public int $userId = 0;
    public ?int $parentId = null;
    public string $body = '';
    public string $status = 'approved';
    public int $points = 0;
    public int $createdAt = 0;
    public int $updatedAt = 0;
    public ?int $deletedAt = null;

    public ?string $username = null;
    public ?string $role = null;
    public ?string $rankName = null;
    public ?string $avatar = null;
    public ?string $avatarUrl = null;
    public ?string $avatarFallback = null;
    public ?string $postTitle = null;
    public ?string $postSlug = null;
    public ?string $time_ago = null;

    /** @var Comment[] Hijos ya hidratados (solo para renderizado anidado). */
    public array $children = [];
}
