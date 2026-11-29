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

use App\Auth\Session;

/**
 * CSRF Token protection
 */
final class Csrf
{
    private Session $session;
    private string $tokenKey;
    private int $tokenLength;

    public function __construct(Session $session, string $tokenKey = 'csrf_token', int $tokenLength = 32)
    {
        $this->session = $session;
        $this->tokenKey = $tokenKey;
        $this->tokenLength = $tokenLength;
    }

    public function generate(): string
    {
        if (!$this->session->has($this->tokenKey)) {
            $this->session->set($this->tokenKey, bin2hex(random_bytes($this->tokenLength)));
        }
        return $this->session->get($this->tokenKey);
    }

    public function validate(string $token): bool
    {
        $stored = $this->session->get($this->tokenKey);
        if (empty($stored) || empty($token)) {
            return false;
        }
        return hash_equals($stored, $token);
    }

    public function regenerate(): string
    {
        $this->session->set($this->tokenKey, bin2hex(random_bytes($this->tokenLength)));
        return $this->session->get($this->tokenKey);
    }

    public function clear(): void
    {
        $this->session->remove($this->tokenKey);
    }

    public function field(): string
    {
        return '<input type="hidden" name="_token" value="' . $this->generate() . '">';
    }

    public function meta(): string
    {
        return '<meta name="csrf-token" content="' . $this->generate() . '">';
    }
}
