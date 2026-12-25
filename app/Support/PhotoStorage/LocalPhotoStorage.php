<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support\PhotoStorage
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support\PhotoStorage;

final class LocalPhotoStorage implements PhotoStorageInterface
{
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
    }

    public function name(): string
    {
        return 'local';
    }

    public function store(array $file, string $folder): array
    {
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension === '') {
            $mime = (string) ($file['type'] ?? '');
            $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            $extension = $map[$mime] ?? 'bin';
        }

        $relative = trim($folder, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $this->basePath . '/storage/uploads/photos/' . $relative;

        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0775, true) && !is_dir(dirname($target))) {
            return ['ok' => false, 'error' => 'No se pudo crear la carpeta de fotos.', 'path' => '', 'meta' => []];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $target) : @rename($tmp, $target);
        if (!$moved) {
            return ['ok' => false, 'error' => 'No se pudo guardar la imagen.', 'path' => '', 'meta' => []];
        }

        return ['ok' => true, 'error' => null, 'path' => $relative, 'meta' => []];
    }

    public function url(string $path, ?array $meta = null): string
    {
        return '/uploads/photos/' . ltrim($path, '/');
    }

    public function read(string $path, ?array $meta = null): ?string
    {
        $base = realpath($this->basePath . '/storage/uploads/photos');
        $file = realpath($this->basePath . '/storage/uploads/photos/' . $path);

        if ($base === false || $file === false || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
            return null;
        }

        $contents = @file_get_contents($file);

        return $contents === false ? null : $contents;
    }

    public function delete(string $path, ?array $meta = null): bool
    {
        $base = realpath($this->basePath . '/storage/uploads/photos');
        $file = realpath($this->basePath . '/storage/uploads/photos/' . $path);

        if ($base === false || $file === false || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
            return false;
        }

        return @unlink($file);
    }
}
