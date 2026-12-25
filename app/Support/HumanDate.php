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

/**
 * Formato de fecha legible usado en todo el sitio: «24/12/26 18:11 hs».
 */
final class HumanDate
{
    public const FORMAT = 'd/m/y H:i';

    public static function format(mixed $value, bool $withSuffix = true): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $timestamp = null;
        if (is_numeric($value)) {
            $timestamp = (int) $value;
        } elseif (is_string($value)) {
            $timestamp = strtotime($value);
        }

        if ($timestamp === null || $timestamp === false) {
            return (string) $value;
        }

        return date(self::FORMAT, $timestamp) . ($withSuffix ? ' hs' : '');
    }
}
