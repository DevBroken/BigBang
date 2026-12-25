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

final class Photo extends Entity
{
    public int $id = 0;
    public int $user_id = 0;
    public string $title = '';
    public ?string $description = null;
    public string $path = '';
    public string $mime = '';
    public ?int $width = null;
    public ?int $height = null;
    public int $favorites_count = 0;
    public int $votes_count = 0;
    public int $comments_count = 0;
    /** Solo el autor puede decidir si otros pueden descargar la foto. */
    public bool $allow_downloads = false;
    public string $storage = 'local';
    /** @var array<string, mixed>|null */
    public ?array $storage_meta = null;
    public string $created_at = '';
    public ?string $author_name = null;
    public ?string $author_avatar_url = null;
    public ?string $author_avatar_fallback = null;
}
