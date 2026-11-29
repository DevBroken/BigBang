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
 * IP address handling
 */
final class IP
{
    public function getIP(): string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',  // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $this->extractFirstIP($_SERVER[$header]);
                if ($this->isValid($ip)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    public function toBinary(string $ip): string
    {
        if ($this->isValid($ip)) {
            return inet_pton($ip);
        }
        return '';
    }

    public function fromBinary(string $binary): string
    {
        if (!empty($binary)) {
            $ip = inet_ntop($binary);
            if ($ip !== false) {
                return $ip;
            }
        }
        return '0.0.0.0';
    }

    public function isValid(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    public function isIPv4(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    }

    public function isIPv6(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    }

    public function isPrivate(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false;
    }

    public function isLocal(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);
    }

    private function extractFirstIP(string $header): string
    {
        $ips = explode(',', $header);
        return trim($ips[0]);
    }
}
