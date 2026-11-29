<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Services
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Services;

use App\Domain\Entities\Photo;
use App\Repository\PhotoRepository;
use App\Support\PhotoStorage\PhotoStorageFactory;

final class PhotoService
{
    /** @var array<string, string> */
    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private PhotoRepository $photos;
    private PhotoStorageFactory $storage;

    public function __construct(PhotoRepository $photos, PhotoStorageFactory $storage)
    {
        $this->photos = $photos;
        $this->storage = $storage;
    }

    /**
     * @param array<string, mixed> $file
     */
    public function validate(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'No se pudo subir el archivo. Revisá el tamaño máximo del servidor.';
        }

        $mime = (string) ($file['type'] ?? '');
        if (!isset(self::ALLOWED_TYPES[$mime])) {
            return 'Formato no permitido. Usá JPG, PNG, GIF o WebP.';
        }

        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return 'La imagen supera el máximo de 10 MB.';
        }

        $info = @getimagesize((string) ($file['tmp_name'] ?? ''));
        if ($info === false) {
            return 'El archivo no es una imagen válida.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok:bool,error:?string,photo:?Photo}
     */
    public function upload(array $file, int $userId, string $title, string $description): array
    {
        $error = $this->validate($file);
        if ($error !== null) {
            return ['ok' => false, 'error' => $error, 'photo' => null];
        }

        $driver = $this->storage->make();
        $info = @getimagesize((string) $file['tmp_name']);
        $stored = $driver->store($file, gmdate('Y/m'));

        if (!$stored['ok']) {
            return ['ok' => false, 'error' => (string) $stored['error'], 'photo' => null];
        }

        $photo = new Photo([
            'user_id' => $userId,
            'title' => trim($title) !== '' ? trim($title) : 'Foto',
            'description' => trim($description) !== '' ? trim($description) : null,
            'path' => (string) ($stored['path'] ?? ''),
            'mime' => (string) $file['type'],
            'width' => is_array($info) ? (int) $info[0] : 0,
            'height' => is_array($info) ? (int) $info[1] : 0,
            'storage' => $driver->name(),
            'storage_meta' => is_array($stored['meta'] ?? null) ? $stored['meta'] : null,
        ]);

        $photo->id = $this->photos->create($photo);

        return ['ok' => true, 'error' => null, 'photo' => $photo];
    }

    public function url(Photo $photo): string
    {
        $driver = $this->storage->make($photo->storage);

        return $driver->url($photo->path, $photo->storage_meta);
    }

    /**
     * @return array{ok:bool,error:?string}
     */
    public function delete(Photo $photo, int $userId): array
    {
        if ($photo->user_id !== $userId) {
            return ['ok' => false, 'error' => 'No tenés permiso para borrar esta foto.'];
        }

        $this->storage->make($photo->storage)->delete($photo->path, $photo->storage_meta);

        if ($this->photos->delete($photo->id, $userId) < 1) {
            return ['ok' => false, 'error' => 'No se pudo borrar la foto.'];
        }

        return ['ok' => true, 'error' => null];
    }
}
