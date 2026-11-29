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
 * Session management
 */
final class Session
{
    private array $config;
    private bool $started = false;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'lifetime' => 120,
            'secure' => false,
            'samesite' => 'Lax',
            'httponly' => true,
            'path' => '/',
            'domain' => '',
        ], $config);
    }

    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // In CLI (console commands, setup scripts) there is no HTTP response,
        // so a real PHP session is useless and emits warnings once output has
        // been sent. Use a plain array instead.
        if (PHP_SAPI === 'cli') {
            $this->started = true;
            if (!isset($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        session_set_cookie_params([
            'lifetime' => $this->config['lifetime'] * 60,
            'path' => $this->config['path'],
            'domain' => $this->config['domain'],
            'secure' => $this->config['secure'],
            'httponly' => $this->config['httponly'],
            'samesite' => $this->config['samesite'],
        ]);

        session_name('BIGBANG_SESSION');
        session_start();
        $this->started = true;

        $this->regenerateIfNeeded();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->ensureStarted();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->ensureStarted();
        return isset($_SESSION[$key]);
    }

    public function remove(string $key): void
    {
        $this->ensureStarted();
        unset($_SESSION[$key]);
    }

    public function all(): array
    {
        $this->ensureStarted();
        return $_SESSION;
    }

    public function flush(): void
    {
        $this->ensureStarted();
        $_SESSION = [];
    }

    public function destroy(): void
    {
        $this->ensureStarted();

        if (PHP_SAPI !== 'cli') {
            session_destroy();
        }

        $_SESSION = [];
        $this->started = false;
    }

    public function id(): string
    {
        $this->ensureStarted();
        return session_id();
    }

    public function regenerate(bool $deleteOld = true): void
    {
        $this->ensureStarted();

        // session_regenerate_id() requires an active session (CLI has none).
        if (PHP_SAPI === 'cli') {
            return;
        }

        session_regenerate_id($deleteOld);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->set('_flash_' . $key, $value);
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $this->get('_flash_' . $key, $default);
        $this->remove('_flash_' . $key);
        return $value;
    }

    public function hasFlash(string $key): bool
    {
        return $this->has('_flash_' . $key);
    }

    private function ensureStarted(): void
    {
        if (!$this->started) {
            $this->start();
        }
    }

    private function regenerateIfNeeded(): void
    {
        $lastRegeneration = $_SESSION['_last_regeneration'] ?? 0;
        $interval = $this->config['lifetime'] * 60 / 2;

        if (time() - $lastRegeneration > $interval) {
            $this->regenerate();
            $_SESSION['_last_regeneration'] = time();
        }
    }
}
