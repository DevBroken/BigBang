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
 * Member entity
 */
final class Member extends Entity
{
    public int $id = 0;
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'user';
    public int $rankId = 1;
    public int $points = 0;
    public int $postsCount = 0;
    public int $commentsCount = 0;
    public bool $isActive = false;
    public bool $isBanned = false;
    public string $registerIp = '';
    public ?string $lastIp = null;
    public int $lastActive = 0;
    public ?int $lastLogin = null;
    public int $registeredAt = 0;
    public string $createdAt = '';
    public string $updatedAt = '';

    public string $avatar = '';
    public string $cover = '';
    public string $bio = '';
    public string $website = '';
    public string $location = '';
    public string $gender = 'none';
    public string $countryCode = 'XX';
    public ?string $birthdate = null;
    public string $signature = '';
    public array $socialLinks = [];

    // Settings fields
    public string $privacyProfile = 'public';
    public string $privacyPosts = 'public';
    public string $privacyComments = 'public';
    public string $privacyMessages = 'everyone';
    public string $privacyWall = 'everyone';
    public bool $twoFactorEnabled = false;
    public ?string $twoFactorSecret = null;
    public ?string $twoFactorBackupCodes = null;
    public ?string $themePreference = null;
    public array $notificationPrefs = [];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMod(): bool
    {
        return in_array($this->role, ['admin', 'mod'], true);
    }

    public function isVip(): bool
    {
        return in_array($this->role, ['admin', 'mod', 'vip'], true);
    }

    public function isBanned(): bool
    {
        return $this->isBanned;
    }

    public function isActive(): bool
    {
        return $this->isActive && !$this->isBanned;
    }

    public function canAccess(string $requiredRole): bool
    {
        $levels = ['user' => 0, 'vip' => 1, 'mod' => 2, 'admin' => 3];
        $current = $levels[$this->role] ?? 0;
        $required = $levels[$requiredRole] ?? 0;
        return $current >= $required;
    }

    /**
     * URL del avatar a partir del nombre base guardado en member_config.
     * Permite calcular avatares desde filas crudas sin hidratar la entidad.
     */
    public static function avatarUrl(?string $avatar, int $size = 120): string
    {
        if (empty($avatar)) {
            return '/assets/images/brand/Logo-64.webp';
        }
        return "/uploads/avatars/{$avatar}-{$size}.webp";
    }

    /**
     * Fallback PNG del avatar (para <source type="image/png">).
     */
    public static function avatarFallback(?string $avatar, int $size = 120): string
    {
        if (empty($avatar)) {
            return '/assets/images/brand/Logo-64.png';
        }
        return "/uploads/avatars/{$avatar}-{$size}.png";
    }

    public function getAvatarUrl(int $size = 120): string
    {
        return self::avatarUrl($this->avatar, $size);
    }

    public function getAvatarFallback(int $size = 120): string
    {
        return self::avatarFallback($this->avatar, $size);
    }

    public function getCoverUrl(): string
    {
        if (empty($this->cover)) {
            return '/assets/images/brand/Logo-cover.webp';
        }
        return "/uploads/covers/{$this->cover}.webp";
    }

    public function getCoverFallback(): string
    {
        if (empty($this->cover)) {
            return '/assets/images/brand/Logo-cover.png';
        }
        return "/uploads/covers/{$this->cover}.png";
    }

    public function isOnline(): bool
    {
        return ($this->lastActive + 300) > time();
    }

    public function getSignature(): string
    {
        return $this->signature;
    }
}
