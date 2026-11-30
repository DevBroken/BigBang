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
use App\Repository\SettingsRepository;
use App\Support\Market\CatalogFetcher;
use App\Support\Market\ExtensionCatalog;
use PHPUnit\Framework\TestCase;

final class ExtensionCatalogTest extends TestCase
{
    private string $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/bb-market-' . bin2hex(random_bytes(6));
        mkdir($this->cacheDir, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->cacheDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->cacheDir);
    }

    private function settings(): SettingsRepository
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);

        return new SettingsRepository($db);
    }

    private function catalog(array $overrides = []): ExtensionCatalog
    {
        $item = array_merge([
            'slug' => 'seo-audit',
            'name' => 'Auditor SEO',
            'type' => 'plugin',
            'version' => '1.0.0',
            'summary' => 'Inspector de meta-tags.',
            'requires' => ['bigbang' => '>=1.0', 'php' => '>=8.3'],
            'zip' => 'https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip',
            'sha256' => str_repeat('a', 64),
            'size' => 4525,
        ], $overrides);

        return new ExtensionCatalog(
            new FakeFetcher(json_encode(['version' => 1, 'extensions' => [$item]]) ?: '{}'),
            $this->settings(),
            null,
            $this->cacheDir
        );
    }

    public function testParseAceptaUnaEntradaValida(): void
    {
        $result = $this->catalog()->parse('{"extensions":[{"slug":"seo-audit","name":"Auditor SEO","type":"plugin","version":"1.0.0","zip":"https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip","sha256":"' . str_repeat('a', 64) . '"}]}');

        self::assertTrue($result['ok']);
        self::assertCount(1, $result['items']);
        self::assertSame('seo-audit', $result['items'][0]['slug']);
        self::assertSame('1.0.0', $result['items'][0]['version']);
    }

    public function testParseDescartaUrlHttpYHashInvalido(): void
    {
        $catalog = $this->catalog([
            'zip' => 'http://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip',
            'sha256' => 'no-es-un-hash',
        ]);
        $result = $catalog->parse('{"extensions":[' . json_encode([
            'slug' => 'seo-audit',
            'name' => 'Auditor SEO',
            'type' => 'plugin',
            'version' => '1.0.0',
            'zip' => 'http://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip',
            'sha256' => 'no-es-un-hash',
        ]) . ']}');

        self::assertFalse($result['ok']);
        self::assertSame([], $result['items']);
    }

    public function testLoadUsaLaCacheSinVolverADescargar(): void
    {
        $catalog = $this->catalog();

        $first = $catalog->load(true);
        $second = $catalog->load();

        self::assertTrue($first['ok']);
        self::assertTrue($second['ok']);
        self::assertFalse($first['from_cache']);
        self::assertTrue($second['from_cache']);
    }

    public function testLoadFallaSinRedYSinCache(): void
    {
        $catalog = new ExtensionCatalog(
            new FakeFetcher('', 'sin conexión'),
            $this->settings(),
            null,
            $this->cacheDir
        );

        $result = $catalog->load();

        self::assertFalse($result['ok']);
        self::assertSame([], $result['items']);
        self::assertStringContainsString('sin conexión', $result['error']);
    }

    public function testDecorateDetectaActualizaciones(): void
    {
        $items = $this->catalog()->parse('{"extensions":[{"slug":"seo-audit","name":"Auditor SEO","type":"plugin","version":"1.1.0","zip":"https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/plugins/seo-audit.zip","sha256":"' . str_repeat('a', 64) . '"}]}')['items'];

        $decorated = $this->catalog()->decorate($items, ['seo-audit' => '1.0.0']);

        self::assertTrue($decorated[0]['installed']);
        self::assertSame('1.0.0', $decorated[0]['installed_version']);
        self::assertTrue($decorated[0]['update_available']);
    }

    public function testFetcherSoloPermiteHttpsDeGithub(): void
    {
        self::assertTrue(CatalogFetcher::isAllowedUrl('https://raw.githubusercontent.com/x/y/main/catalog.json'));
        self::assertFalse(CatalogFetcher::isAllowedUrl('http://raw.githubusercontent.com/x/y/main/catalog.json'));
        self::assertFalse(CatalogFetcher::isAllowedUrl('https://localhost/admin'));
        self::assertFalse(CatalogFetcher::isAllowedUrl('https://user:pass@raw.githubusercontent.com/x'));
    }
}
