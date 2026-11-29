<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http;

/**
 * Cookie management
 */
final class Cookie
{
    public static function set(
        string $name,
        string $value,
        int $expire = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = false,
        bool $httponly = true,
        string $samesite = 'Lax'
    ): bool {
        // Values above 1e9 are Unix timestamps (e.g. a 30-day remember token);
        // small values are relative seconds from now (used by remove()).
        $expiresAt = $expire > 1000000000 ? $expire : ($expire > 0 ? time() + $expire : 0);
        $options = [
            'expires' => $expiresAt,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httponly' => $httponly,
            'samesite' => $samesite,
        ];

        return setcookie($name, $value, $options);
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $_COOKIE;
        }
        return $_COOKIE[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_COOKIE[$key]);
    }

    public static function remove(string $name, string $path = '/', string $domain = ''): bool
    {
        return self::set($name, '', -3600, $path, $domain);
    }

    public static function encrypt(string $value, string $key): string
    {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . ':' . $encrypted);
    }

    public static function decrypt(string $encrypted, string $key): ?string
    {
        // base64_decode devuelve string|false; con strict=true devuelve solo string|false
        // y el valor inválido se controla abajo. Forzamos el tipo para PHPStan:
        $data = base64_decode($encrypted, true);
        if ($data === false || $data === '') {
            return null;
        }

        [$iv, $encrypted] = explode(':', $data, 2);
        $iv = base64_decode($iv, true);

        if ($iv === false || strlen($iv) !== 16) {
            return null;
        }

        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }

    public static function isSecure(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
