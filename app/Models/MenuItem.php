<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Models
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Models;

final class MenuItem
{
    public int $id;
    public string $label;
    public string $url;
    public string $icon;
    public ?int $parentId;
    public int $position;
    public string $visibility;
    public ?int $minRankId;
    public bool $isActive;
    public ?string $createdAt;
    public ?string $updatedAt;
    public array $children = [];

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->label = $data['label'] ?? '';
        $this->url = $data['url'] ?? '';
        $this->icon = $data['icon'] ?? 'link';
        $this->parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $this->position = (int) ($data['position'] ?? 0);
        $this->visibility = $data['visibility'] ?? 'public';
        $this->minRankId = isset($data['min_rank_id']) ? (int) $data['min_rank_id'] : null;
        $this->isActive = (bool) ($data['is_active'] ?? true);
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon,
            'parent_id' => $this->parentId,
            'position' => $this->position,
            'visibility' => $this->visibility,
            'min_rank_id' => $this->minRankId,
            'is_active' => $this->isActive ? 1 : 0,
        ];
    }
}
