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
 * Post entity
 */
final class Post extends Entity
{
    public int $id = 0;
    public int $userId = 0;
    public ?int $categoryId = null;
    public string $title = '';
    public string $slug = '';
    public string $body = '';
    public ?string $excerpt = null;
    public ?string $cover = null;
    public string $status = 'draft';
    public bool $isSticky = false;
    public bool $isLocked = false;
    public bool $isPrivate = false;
    public int $points = 0;
    public int $viewsCount = 0;
    public int $commentsCount = 0;
    public int $favoritesCount = 0;
    public int $sharesCount = 0;
    public ?string $tags = null;
    public ?string $metaTitle = null;
    public ?string $metaDescription = null;
    public ?string $categoryName = null;
    public ?string $categoryColor = null;
    public ?string $authorName = null;
    public ?string $authorAvatar = null;
    public ?string $authorAvatarUrl = null;
    public ?string $authorAvatarFallback = null;
    public ?string $authorRole = null;
    public ?int $publishedAt = null;
    public int $createdAt = 0;
    public int $updatedAt = 0;
    public ?int $deletedAt = null;

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isDeleted(): bool
    {
        return $this->status === 'deleted';
    }

    public function isHidden(): bool
    {
        return $this->status === 'hidden';
    }

    public function isVisible(): bool
    {
        return in_array($this->status, ['published', 'hidden'], true) && !$this->isDeleted();
    }

    public function getExcerpt(): string
    {
        if (!empty($this->excerpt)) {
            return $this->excerpt;
        }
        return substr(strip_tags($this->body), 0, 200) . '...';
    }

    public function getPublishedDate(string $format = 'd/m/Y'): string
    {
        if ($this->publishedAt === null) {
            return '';
        }
        return date($format, $this->publishedAt);
    }

    public function getCreatedAtDate(string $format = 'd/m/y H:i'): string
    {
        return date($format, $this->createdAt) . ($format === 'd/m/y H:i' ? ' hs' : '');
    }
}
