<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Auth;

/**
 * Two-Factor Authentication (TOTP per RFC 6238)
 *
 * Compatible with Google Authenticator, Authy, Microsoft Authenticator, etc.
 */
final class TwoFactorAuth
{
    private const ISSUER = 'BigBang';
    private const DIGITS = 6;
    private const PERIOD = 30;
    private const WINDOW = 1; // Allow ±1 step (30s each)
    private const BACKUP_CODE_COUNT = 10;
    private const BACKUP_CODE_LENGTH = 8;

    /**
     * Generate a new secret (base32 encoded)
     */
    public function generateSecret(): string
    {
        $bytes = random_bytes(20);
        return $this->base32Encode($bytes);
    }

    /**
     * Generate the otpauth:// URL for QR code generation
     */
    public function getQrCodeUrl(string $secret, string $email): string
    {
        $label = rawurlencode(self::ISSUER . ':' . $email);
        $params = http_build_query([
            'secret' => $secret,
            'issuer' => self::ISSUER,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ]);

        return "otpauth://totp/{$label}?{$params}";
    }

    /**
     * Verify a TOTP code against a secret
     */
    public function verify(string $code, string $secret): bool
    {
        $code = trim($code);

        if (!preg_match('/^\d{' . self::DIGITS . '}$/', $code)) {
            return false;
        }

        $time = time();
        $step = (int) floor($time / self::PERIOD);

        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $expected = $this->generateCode($secret, $step + $i);
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a TOTP code for a given time step
     */
    private function generateCode(string $secret, int $step): string
    {
        $key = $this->base32Decode($secret);
        $time = pack('N*', 0) . pack('N*', $step);

        $hmac = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hmac[19]) & 0x0F;
        $code = (
            ((ord($hmac[$offset]) & 0x7F) << 24) |
            ((ord($hmac[$offset + 1]) & 0xFF) << 16) |
            ((ord($hmac[$offset + 2]) & 0xFF) << 8) |
            (ord($hmac[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Generate backup codes (plaintext, to be hashed before storage)
     */
    public function generateBackupCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::BACKUP_CODE_COUNT; $i++) {
            $codes[] = $this->generateBackupCode();
        }
        return $codes;
    }

    /**
     * Hash backup codes for storage
     */
    public function hashBackupCodes(array $codes): string
    {
        $hashed = array_map(fn($code) => password_hash($code, PASSWORD_DEFAULT), $codes);
        return json_encode($hashed);
    }

    /**
     * Verify a backup code against stored hashes
     */
    public function verifyBackupCode(string $code, string $hashedCodesJson): bool
    {
        $codes = json_decode($hashedCodesJson, true);
        if (!is_array($codes)) {
            return false;
        }

        foreach ($codes as $index => $hash) {
            if (password_verify($code, $hash)) {
                // Remove used code
                unset($codes[$index]);
                return true;
            }
        }

        return false;
    }

    /**
     * Get remaining backup codes after verification
     */
    public function getRemainingBackupCodes(string $hashedCodesJson): array
    {
        return json_decode($hashedCodesJson, true) ?: [];
    }

    /**
     * Remove a used backup code from the stored set
     */
    public function removeBackupCode(string $code, string $hashedCodesJson): string
    {
        $codes = json_decode($hashedCodesJson, true);
        if (!is_array($codes)) {
            return $hashedCodesJson;
        }

        foreach ($codes as $index => $hash) {
            if (password_verify($code, $hash)) {
                unset($codes[$index]);
                break;
            }
        }

        return json_encode(array_values($codes));
    }

    private function generateBackupCode(): string
    {
        $chars = '0123456789';
        $code = '';
        for ($i = 0; $i < self::BACKUP_CODE_LENGTH; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return substr($code, 0, 4) . '-' . substr($code, 4);
    }

    /**
     * Base32 encode (RFC 4648)
     */
    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $encoded = '';
        $chunks = str_split($bits, 5);
        foreach ($chunks as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $encoded .= $alphabet[bindec($chunk)];
        }
        return $encoded;
    }

    /**
     * Base32 decode (RFC 4648)
     */
    private function base32Decode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $data = strtoupper(rtrim($data, '='));

        $bits = '';
        foreach (str_split($data) as $char) {
            $pos = strpos($alphabet, $char);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $decoded = '';
        $bytes = str_split($bits, 8);
        foreach ($bytes as $byte) {
            if (strlen($byte) === 8) {
                $decoded .= chr(bindec($byte));
            }
        }
        return $decoded;
    }
}
