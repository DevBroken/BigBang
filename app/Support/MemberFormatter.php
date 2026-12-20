<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

use App\Domain\Entities\Member;

/**
 * Normalizes a Member entity into the array format expected by templates.
 */
final class MemberFormatter
{
    public static function toArray(Member $member): array
    {
        return [
            'id' => $member->id,
            'username' => $member->username,
            'email' => $member->email,
            'role' => $member->role,
            'rankId' => $member->rankId,
            'points' => $member->points,
            'postsCount' => $member->postsCount,
            'commentsCount' => $member->commentsCount,
            'isActive' => $member->isActive,
            'isBanned' => $member->isBanned,
            'registerIp' => $member->registerIp,
            'lastIp' => $member->lastIp,
            'lastActive' => $member->lastActive,
            'lastLogin' => $member->lastLogin,
            'registeredAt' => $member->registeredAt,
            'createdAt' => $member->createdAt,
            'updatedAt' => $member->updatedAt,
            'avatar' => $member->avatar,
            'cover' => $member->cover,
            'bio' => $member->bio,
            'website' => $member->website,
            'location' => $member->location,
            'gender' => $member->gender,
            'countryCode' => $member->countryCode,
            'birthdate' => $member->birthdate,
            'signature' => $member->signature,
            'socialLinks' => $member->socialLinks,
            'avatarUrl' => $member->getAvatarUrl(120),
            'avatarFallback' => $member->getAvatarFallback(120),
            'coverUrl' => $member->getCoverUrl(),
            'coverFallback' => $member->getCoverFallback(),
            'isOnline' => $member->isOnline(),
            // Settings fields
            'privacyProfile' => $member->privacyProfile,
            'privacyPosts' => $member->privacyPosts,
            'privacyComments' => $member->privacyComments,
            'privacyMessages' => $member->privacyMessages,
            'privacyWall' => $member->privacyWall,
            'twoFactorEnabled' => $member->twoFactorEnabled,
            'notificationPrefs' => $member->notificationPrefs,
            'themePreference' => $member->themePreference ?? null,
        ];
    }
}
