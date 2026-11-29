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
 * Token de un solo uso para el asistente de instalación.
 *
 * Es opcional: si el archivo no existe, el instalador sigue funcionando como
 * siempre (necesario en hostings sin SSH). Cuando `bin/setup` lo crea, el
 * asistente lo exige para evitar que un visitante ocupe la instalación primero.
 */
final class InstallToken
{
    public function __construct(private readonly string $path)
    {
    }

    public static function default(): self
    {
        return new self(BASE_PATH . '/storage/backups/install.token');
    }

    public function required(): bool
    {
        return is_file($this->path);
    }

    /**
     * Crea el token y devuelve el valor en claro para mostrarlo por CLI.
     */
    public function create(): string
    {
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $token = bin2hex(random_bytes(32));
        file_put_contents($this->path, $token, LOCK_EX);
        @chmod($this->path, 0600);

        return $token;
    }

    public function isValid(string $value): bool
    {
        if (!$this->required()) {
            return true;
        }
        $stored = trim((string) file_get_contents($this->path));

        return $stored !== '' && hash_equals($stored, trim($value));
    }

    public function consume(): void
    {
        if ($this->required()) {
            @unlink($this->path);
        }
    }
}
