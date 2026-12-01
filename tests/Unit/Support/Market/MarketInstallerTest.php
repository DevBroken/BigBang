<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Support\Market
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Support\Market;

use App\Database\DatabaseInterface;
use App\Repository\ExtensionRepository;
use App\Support\ExtensionScanner;
use App\Support\Market\MarketInstaller;
use App\Support\PackageExtractor;
use PHPUnit\Framework\TestCase;

final class MarketInstallerTest extends TestCase
{
    private string $downloadDir;

    protected function setUp(): void
    {
        $this->downloadDir = sys_get_temp_dir() . '/bb-market-dl-' . bin2hex(random_bytes(6));
        mkdir($this->downloadDir, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->downloadDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->downloadDir);
    }

    public function testHashInvalidoBloqueaLaInstalacion(): void
    {
        $scanner = new ExtensionScanner();
        $extractor = new PackageExtractor(null);
        $repository = new ExtensionRepository($this->createMock(DatabaseInterface::class));

        $installer = new MarketInstaller(
            new FakeDownloadFetcher(),
            $scanner,
            $extractor,
            $repository,
            null,
            $this->downloadDir
        );

        $result = $installer->install([
            'slug' => 'seo-audit',
            'type' => 'plugin',
            'version' => '1.0.0',
            'name' => 'Auditor SEO',
            'summary' => '',
            'zip' => 'https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip',
            'sha256' => str_repeat('0', 64),
        ]);

        self::assertFalse($result['ok']);
        self::assertSame('seo-audit', $result['slug']);
        self::assertStringContainsString('hash', $result['error']);
        self::assertSame([], glob($this->downloadDir . '/*') ?: [], 'El ZIP temporal debe borrarse.');
    }

    public function testEntradaInvalidaSeRechazaAntesDeDescargar(): void
    {
        $installer = new MarketInstaller(
            new FakeDownloadFetcher(),
            new ExtensionScanner(),
            new PackageExtractor(null),
            new ExtensionRepository($this->createMock(DatabaseInterface::class)),
            null,
            $this->downloadDir
        );

        $result = $installer->install([
            'slug' => 'Seo Audit!',
            'type' => 'plugin',
            'version' => '1.0.0',
            'zip' => 'http://example.com/a.zip',
            'sha256' => str_repeat('a', 64),
        ]);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('no es válida', $result['error']);
    }

    public function testRegistroHuerfanoNoBloqueaLaReinstalacion(): void
    {
        $slug = 'tema-huerfano-' . bin2hex(random_bytes(4));
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn([
            'id' => 7,
            'ext_type' => 'theme',
            'slug' => $slug,
            'name' => 'Tema huérfano',
            'description' => '',
            'version' => '1.0.0',
            'author' => '',
            'status' => 'installed',
            'installed_at' => '',
            'updated_at' => '',
            'config' => '',
        ]);
        $repository = new ExtensionRepository($db);

        $installer = new MarketInstaller(
            new FakeDownloadFetcher(),
            new ExtensionScanner(),
            new PackageExtractor(null),
            $repository,
            null,
            $this->downloadDir
        );

        $result = $installer->install([
            'slug' => $slug,
            'type' => 'theme',
            'version' => '1.0.0',
            'name' => 'Tema huérfano',
            'zip' => 'https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/themes/huerfano.zip',
            'sha256' => str_repeat('a', 64),
        ]);

        // El ZIP falso no coincide con el hash, pero ya no debe decir "ya instalada".
        self::assertFalse($result['ok']);
        self::assertStringNotContainsString('Ya está instalada', $result['error']);
        self::assertStringContainsString('hash', $result['error']);
    }
}
