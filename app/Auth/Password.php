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
 * Password hashing and verification
 */
final class Password
{
    private string $algorithm;
    private array $options;

    public function __construct()
    {
        $this->algorithm = PASSWORD_ARGON2ID;
        $this->options = [
            'memory_cost' => 1 << 17, // 128 MB
            'time_cost' => 4,
            'threads' => 2,
        ];

        if (!defined('PASSWORD_ARGON2ID')) {
            $this->algorithm = PASSWORD_BCRYPT;
            $this->options = ['cost' => 12];
        }
    }

    public function create(string $password): string
    {
        // password_hash() devuelve string|false según los tipos de PHP, pero con
        // los algoritmos soportados (bcrypt/argon2id) nunca falla en PHP 8.3+;
        // lanza ValueError si el algoritmo no existe.
        return (string) password_hash($password, $this->algorithm, $this->options);
    }

    public function verify(string $password, string $hash): bool
    {
        if (empty($password) || empty($hash)) {
            return false;
        }

        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithm, $this->options);
    }

    public function isStrong(string $password): bool
    {
        $length = strlen($password);

        if ($length < 8 || $length > 72) {
            return false;
        }

        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)) {
            return false;
        }

        if (!preg_match('/\d/', $password)) {
            return false;
        }

        $commonPasswords = [
            'password', '123456', '123456789', '12345', '12345678',
            '1234567', 'password1', '1234567890', '1234', 'admin',
        ];

        if (in_array(strtolower($password), $commonPasswords)) {
            return false;
        }

        return true;
    }

    public function generate(int $length = 16): string
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-+=<>?';
        $maxIndex = strlen($characters) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, $maxIndex)];
        }

        return $password;
    }
}
