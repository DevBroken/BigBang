<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Support;

use App\Database\DatabaseInterface;
use App\Repository\SettingsRepository;
use App\Support\PhotoStorage\CloudinaryPhotoStorage;
use App\Support\PhotoStorage\ImgurPhotoStorage;
use App\Support\PhotoStorage\LocalPhotoStorage;
use App\Support\PhotoStorage\PhotoStorageFactory;
use PHPUnit\Framework\TestCase;

final class PhotoStorageFactoryTest extends TestCase
{
    public function testBuildsEachDriverFromSettings(): void
    {
        $values = [
            'storage' => 'imgur',
            'imgur_client_id' => 'client-123',
            'cloudinary_cloud_name' => 'mi-cloud',
            'cloudinary_upload_preset' => 'preset',
            'cloudinary_api_key' => '123',
            'cloudinary_api_secret' => 'secreto',
        ];

        $factory = $this->factory($values);

        self::assertSame('imgur', $factory->defaultName());
        self::assertInstanceOf(ImgurPhotoStorage::class, $factory->make());
        self::assertInstanceOf(LocalPhotoStorage::class, $factory->make('local'));
        self::assertInstanceOf(CloudinaryPhotoStorage::class, $factory->make('cloudinary'));
        self::assertSame('cloudinary', $factory->make('cloudinary')->name());
    }

    public function testUnknownDriverFallsBackToLocal(): void
    {
        $factory = $this->factory(['storage' => 'dropbox']);

        self::assertSame('local', $factory->defaultName());
        self::assertInstanceOf(LocalPhotoStorage::class, $factory->make());
    }

    /**
     * @param array<string, string> $values
     */
    private function factory(array $values): PhotoStorageFactory
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params) use ($values): ?array {
                $key = (string) ($params['k'] ?? '');
                return array_key_exists($key, $values) ? ['value' => $values[$key]] : null;
            }
        );

        return new PhotoStorageFactory(new SettingsRepository($db), sys_get_temp_dir());
    }
}
