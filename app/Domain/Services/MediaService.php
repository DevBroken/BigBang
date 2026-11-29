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

/**
 * Media Service - Image processing and upload handling
 */
final class MediaService
{
    private string $basePath;
    private string $avatarPath;
    private string $coverPath;

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const MAX_AVATAR_SIZE = 5 * 1024 * 1024;
    private const MAX_COVER_SIZE = 10 * 1024 * 1024;

    private const AVATAR_SIZES = [32, 64, 120];
    private const COVER_WIDTH = 1200;
    private const COVER_HEIGHT = 300;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->avatarPath = $this->basePath . '/storage/uploads/avatars';
        $this->coverPath = $this->basePath . '/storage/uploads/covers';

        $this->ensureDirectory($this->avatarPath);
        $this->ensureDirectory($this->coverPath);
    }

    public function validateImage(array $file, string $type = 'avatar'): array
    {
        $maxSize = $type === 'avatar' ? self::MAX_AVATAR_SIZE : self::MAX_COVER_SIZE;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => $this->getUploadError($file['error'])];
        }

        if (!isset(self::ALLOWED_TYPES[$file['type']])) {
            $allowed = implode(', ', array_keys(self::ALLOWED_TYPES));
            return ['valid' => false, 'error' => "Formato no permitido. Usa: {$allowed}"];
        }

        if ($file['size'] > $maxSize) {
            $maxMb = $maxSize / (1024 * 1024);
            return ['valid' => false, 'error' => "Archivo demasiado grande. Máximo: {$maxMb}MB"];
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return ['valid' => false, 'error' => 'El archivo no es una imagen válida'];
        }

        return ['valid' => true];
    }

    public function uploadAvatar(array $file, int $userId): string
    {
        $validation = $this->validateImage($file, 'avatar');
        if (!$validation['valid']) {
            throw new \RuntimeException($validation['error']);
        }

        $filename = $this->generateFilename($userId);

        $sourcePath = $file['tmp_name'];
        $sourceImage = $this->createImageFromSource($sourcePath, $file['type']);

        if ($sourceImage === null) {
            throw new \RuntimeException('No se pudo procesar la imagen');
        }

        $origWidth = imagesx($sourceImage);
        $origHeight = imagesy($sourceImage);

        foreach (self::AVATAR_SIZES as $size) {
            $cropped = $this->cropToSquare($sourceImage, $origWidth, $origHeight);
            $resized = $this->resizeImage($cropped, $size, $size);

            $this->saveAsWebp($resized, $this->avatarPath . "/{$filename}-{$size}.webp");
            $this->saveAsPng($resized, $this->avatarPath . "/{$filename}-{$size}.png");
        }

        return $filename;
    }

    public function uploadCover(array $file, int $userId): string
    {
        $validation = $this->validateImage($file, 'cover');
        if (!$validation['valid']) {
            throw new \RuntimeException($validation['error']);
        }

        $filename = $this->generateFilename($userId);

        $sourcePath = $file['tmp_name'];
        $sourceImage = $this->createImageFromSource($sourcePath, $file['type']);

        if ($sourceImage === null) {
            throw new \RuntimeException('No se pudo procesar la imagen');
        }

        $resized = $this->resizeCover($sourceImage);

        $this->saveAsWebp($resized, $this->coverPath . "/{$filename}.webp");
        $this->saveAsPng($resized, $this->coverPath . "/{$filename}.png");

        return $filename;
    }

    public function deleteOldMedia(string $path): void
    {
        if (empty($path)) {
            return;
        }

        $files = glob($path . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function generateFilename(int $userId): string
    {
        return 'user_' . $userId . '_' . bin2hex(random_bytes(8));
    }

    private function ensureDirectory(string $path): void
    {
        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
    }

    private function createImageFromSource(string $path, string $mimeType)
    {
        return match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => null,
        };
    }

    private function cropToSquare($image, int $width, int $height)
    {
        $size = min($width, $height);
        $srcX = (int) (($width - $size) / 2);
        $srcY = (int) (($height - $size) / 2);

        $cropped = imagecreatetruecolor($size, $size);
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);

        imagecopy(
            $cropped, $image,
            0, 0,
            $srcX, $srcY,
            $size, $size
        );

        return $cropped;
    }

    private function resizeImage($image, int $newWidth, int $newHeight)
    {
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        imagecopyresampled(
            $resized, $image,
            0, 0,
            0, 0,
            $newWidth, $newHeight,
            imagesx($image), imagesy($image)
        );

        return $resized;
    }

    private function resizeCover($image): mixed
    {
        $origWidth = imagesx($image);
        $origHeight = imagesy($image);

        $srcX = 0;
        $srcY = 0;
        $srcWidth = $origWidth;
        $srcHeight = $origHeight;

        $targetRatio = self::COVER_WIDTH / self::COVER_HEIGHT;
        $currentRatio = $origWidth / $origHeight;

        if ($currentRatio > $targetRatio) {
            $srcHeight = $origHeight;
            $srcWidth = (int) ($origHeight * $targetRatio);
            $srcX = (int) (($origWidth - $srcWidth) / 2);
        } else {
            $srcWidth = $origWidth;
            $srcHeight = (int) ($origWidth / $targetRatio);
            $srcY = (int) (($origHeight - $srcHeight) / 2);
        }

        $resized = imagecreatetruecolor(self::COVER_WIDTH, self::COVER_HEIGHT);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        imagecopyresampled(
            $resized, $image,
            0, 0,
            $srcX, $srcY,
            self::COVER_WIDTH, self::COVER_HEIGHT,
            $srcWidth, $srcHeight
        );

        return $resized;
    }

    private function saveAsWebp($image, string $path): bool
    {
        return @imagewebp($image, $path, 85);
    }

    private function saveAsPng($image, string $path): bool
    {
        return @imagepng($image, $path, 8);
    }

    private function getUploadError(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo del servidor',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
            UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_FILE => 'No se seleccionó ningún archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo',
            UPLOAD_ERR_EXTENSION => 'Una extensión detuvo la subida',
            default => 'Error desconocido al subir el archivo',
        };
    }
}
