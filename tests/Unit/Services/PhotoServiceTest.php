<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Services
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Services;

use App\Database\DatabaseInterface;
use App\Domain\Services\PhotoService;
use App\Repository\PhotoRepository;
use App\Repository\SettingsRepository;
use App\Support\PhotoStorage\PhotoStorageFactory;
use PHPUnit\Framework\TestCase;

final class PhotoServiceTest extends TestCase
{
    private string $base;
    private PhotoService $service;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bb-photos-' . bin2hex(random_bytes(6));
        mkdir($this->base . '/storage/uploads/photos', 0775, true);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturn(42);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params): ?array {
                return ($params['k'] ?? '') === 'storage' ? ['value' => 'local'] : null;
            }
        );
        $settings = new SettingsRepository($db);
        $factory = new PhotoStorageFactory($settings, $this->base);
        $this->service = new PhotoService(new PhotoRepository($db), $factory);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->base)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($this->base);
    }

    public function testRejectsInvalidMimeAndFakeImage(): void
    {
        $file = ['error' => UPLOAD_ERR_OK, 'type' => 'text/plain', 'size' => 10, 'tmp_name' => __FILE__];
        self::assertNotNull($this->service->validate($file));

        $file['type'] = 'image/png';
        self::assertNotNull($this->service->validate($file), 'Un PHP renombrado no debe pasar por imagen');
    }

    public function testUploadsValidPngAndBuildsPublicUrl(): void
    {
        $tmp = $this->base . '/source.png';
        file_put_contents($tmp, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8AAAwAB/AF+gX8AAAAASUVORK5CYII='
        ));

        $result = $this->service->upload([
            'error' => UPLOAD_ERR_OK,
            'type' => 'image/png',
            'size' => filesize($tmp),
            'tmp_name' => $tmp,
        ], 7, 'Mi foto', 'Descripción');

        self::assertTrue($result['ok'], (string) $result['error']);
        self::assertNotNull($result['photo']);
        self::assertSame(42, $result['photo']->id);
        self::assertMatchesRegularExpression('#^\d{4}/\d{2}/[a-f0-9]{32}\.png$#', $result['photo']->path);
        // La URL pública pasa por el controlador (imagen protegida fuera de la galería).
        self::assertSame('/fotos/42/imagen', $this->service->url($result['photo']));
        self::assertFileExists($this->base . '/storage/uploads/photos/' . $result['photo']->path);
    }

    public function testDeleteOnlyRemovesFileWhenUserOwnsIt(): void
    {
        $photo = \App\Domain\Entities\Photo::fromArray([
            'id' => 42,
            'user_id' => 7,
            'path' => '2026/11/mia.png',
        ]);
        $file = $this->base . '/storage/uploads/photos/' . $photo->path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        file_put_contents($file, 'x');

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('delete')->willReturn(1);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params): ?array {
                return ($params['k'] ?? '') === 'storage' ? ['value' => 'local'] : null;
            }
        );
        $factory = new PhotoStorageFactory(new SettingsRepository($db), $this->base);
        $service = new PhotoService(new PhotoRepository($db), $factory);

        self::assertTrue($service->delete($photo, 8)['ok'] === false);
        self::assertFileExists($file);

        self::assertTrue($service->delete($photo, 7)['ok']);
        self::assertFileDoesNotExist($file);
    }
}
