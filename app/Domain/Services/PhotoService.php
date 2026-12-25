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
    public function upload(array $file, int $userId, string $title, string $description, bool $allowDownloads = false): array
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
            'allow_downloads' => $allowDownloads,
        ]);

        $photo->id = $this->photos->create($photo);

        return ['ok' => true, 'error' => null, 'photo' => $photo];
    }

    /**
     * URL pública de la foto dentro del sitio. No expone la URL directa del
     * almacenamiento: la imagen se sirve desde PhotoController::image(),
     * así quien copia el enlace y lo abre en una pestaña nueva recibe la
     * imagen genérica en vez de la foto.
     */
    public function url(Photo $photo): string
    {
        if ($photo->id > 0) {
            return '/fotos/' . $photo->id . '/imagen';
        }

        return $this->storage->make($photo->storage)->url($photo->path, $photo->storage_meta);
    }

    /** Contenido binario de la foto, sea cual sea el almacenamiento. */
    public function contents(Photo $photo): ?string
    {
        return $this->storage->make($photo->storage)->read($photo->path, $photo->storage_meta);
    }

    /** Tipo MIME seguro para servir la foto (de la subida o de los bytes). */
    public function mimeType(Photo $photo, ?string $contents = null): string
    {
        if (isset(self::ALLOWED_TYPES[$photo->mime])) {
            return $photo->mime;
        }

        if ($contents !== null && $contents !== '') {
            $info = @getimagesizefromstring($contents);
            if (is_array($info) && isset(self::ALLOWED_TYPES[(string) ($info['mime'] ?? '')])) {
                return (string) $info['mime'];
            }
        }

        return 'application/octet-stream';
    }

    /** Extensión según el MIME, para el nombre del archivo descargado. */
    public function extensionFor(string $mime): string
    {
        return self::ALLOWED_TYPES[$mime] ?? 'jpg';
    }

    /** Imagen genérica que se sirve fuera de la galería. */
    public static function placeholderSvg(): string
    {
        return <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="Imagen protegida">
          <rect width="800" height="600" fill="#161b22"/>
          <rect x="300" y="180" width="200" height="150" rx="12" fill="none" stroke="#8b949e" stroke-width="6"/>
          <circle cx="345" cy="215" r="14" fill="#8b949e"/>
          <path d="M300 315 L375 245 L430 295 L465 265 L500 300 L500 330 L300 330 Z" fill="#8b949e"/>
          <text x="400" y="400" text-anchor="middle" font-family="Arial, sans-serif" font-size="30" font-weight="bold" fill="#e6edf3">Imagen protegida</text>
          <text x="400" y="445" text-anchor="middle" font-family="Arial, sans-serif" font-size="19" fill="#8b949e">Esta foto solo está disponible dentro de la galería.</text>
        </svg>
        SVG;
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
