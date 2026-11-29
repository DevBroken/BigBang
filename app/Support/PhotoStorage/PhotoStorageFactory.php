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

use App\Repository\SettingsRepository;

final class PhotoStorageFactory
{
    /** @var array<string, string> */
    public const DRIVERS = [
        'local' => 'Servidor propio',
        'imgur' => 'Imgur',
        'cloudinary' => 'Cloudinary',
    ];

    private SettingsRepository $settings;
    private string $basePath;

    public function __construct(SettingsRepository $settings, string $basePath)
    {
        $this->settings = $settings;
        $this->basePath = $basePath;
    }

    public function defaultName(): string
    {
        $driver = (string) ($this->settings->get('photos', 'storage') ?? 'local');

        return isset(self::DRIVERS[$driver]) ? $driver : 'local';
    }

    public function make(?string $driver = null): PhotoStorageInterface
    {
        $driver ??= $this->defaultName();
        if (!isset(self::DRIVERS[$driver])) {
            $driver = 'local';
        }

        return match ($driver) {
            'imgur' => new ImgurPhotoStorage((string) ($this->settings->get('photos', 'imgur_client_id') ?? '')),
            'cloudinary' => new CloudinaryPhotoStorage(
                (string) ($this->settings->get('photos', 'cloudinary_cloud_name') ?? ''),
                (string) ($this->settings->get('photos', 'cloudinary_upload_preset') ?? ''),
                (string) ($this->settings->get('photos', 'cloudinary_api_key') ?? ''),
                (string) ($this->settings->get('photos', 'cloudinary_api_secret') ?? '')
            ),
            default => new LocalPhotoStorage($this->basePath),
        };
    }
}
