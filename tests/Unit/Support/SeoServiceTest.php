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
use App\Http\Request;
use App\Repository\SettingsRepository;
use App\Support\SeoService;
use PHPUnit\Framework\TestCase;

final class SeoServiceTest extends TestCase
{
    /** @var array<string, string> */
    private array $server = [];
    private string $appUrl = '';

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->appUrl = (string) ($_ENV['APP_URL'] ?? '');
        $_SERVER['HTTP_HOST'] = 'sitio.test';
        $_SERVER['HTTPS'] = 'off';
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_ENV['APP_URL'] = $this->appUrl;
    }

    public function testRobotsUsesRequestHostAndSanitizesPaths(): void
    {
        $seo = $this->service([
            'robots_disallow' => "/admin\njavascript:alert(1)\n/ok\nhttps://evil.test/x\n/<script>",
        ]);

        $robots = $seo->robots($this->request());

        self::assertNotNull($robots);
        self::assertStringContainsString('Disallow: /admin', $robots);
        self::assertStringContainsString('Disallow: /ok', $robots);
        self::assertStringContainsString('Sitemap: http://sitio.test/sitemap.xml', $robots);
        self::assertStringNotContainsString('javascript:', $robots);
        self::assertStringNotContainsString('evil.test', $robots);
        self::assertStringNotContainsString('<script>', $robots);
    }

    public function testRobotsDisabledReturnsNull(): void
    {
        $seo = $this->service(['robots_enabled' => '0']);

        self::assertNull($seo->robots($this->request()));
    }

    public function testSitemapIncludesPublishedPostsWithRequestHost(): void
    {
        $seo = $this->service([], [
            ['slug' => 'hola-mundo', 'published_at' => 1764288000, 'updated_at' => 1764288000],
            ['slug' => 'mal slug!', 'published_at' => 1764288000, 'updated_at' => 1764288000],
        ]);

        $xml = $seo->sitemap($this->request());

        self::assertNotNull($xml);
        self::assertStringContainsString('<loc>http://sitio.test/</loc>', $xml);
        self::assertStringContainsString('<loc>http://sitio.test/posts/hola-mundo</loc>', $xml);
        self::assertStringContainsString('<lastmod>2025-11-28</lastmod>', $xml);
        self::assertStringNotContainsString('mal slug', $xml);
    }

    public function testSitemapHonoursBaseUrlOverrideAndDropsForeignUrls(): void
    {
        $seo = $this->service([
            'base_url' => 'https://canonico.test/',
            'sitemap_extra_urls' => "/extra\nhttps://evil.test/x\njavascript:alert(1)",
        ]);

        $xml = $seo->sitemap($this->request());

        self::assertNotNull($xml);
        self::assertStringContainsString('<loc>https://canonico.test/extra</loc>', $xml);
        self::assertStringNotContainsString('sitio.test', $xml);
        self::assertStringNotContainsString('evil.test', $xml);
        self::assertStringNotContainsString('canonico.test/x', $xml);
        self::assertStringNotContainsString('javascript:', $xml);
    }

    public function testSitemapDisabledReturnsNull(): void
    {
        $seo = $this->service(['sitemap_enabled' => 'false']);

        self::assertNull($seo->sitemap($this->request()));
    }

    public function testBaseUrlUsesForwardedProtoAndPort(): void
    {
        $_SERVER['HTTP_HOST'] = 'sitio.test:8443';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';

        self::assertSame('https://sitio.test:8443', $this->service([])->baseUrl($this->request()));
    }

    public function testRobotsUsesDefaultDisallowWhenSettingMissing(): void
    {
        $robots = $this->service([])->robots($this->request());

        self::assertNotNull($robots);
        self::assertStringContainsString('Disallow: /admin', $robots);
        self::assertStringContainsString('Disallow: /api/', $robots);
    }

    public function testVerificationTagsAreParsedAndSanitized(): void
    {
        $seo = $this->service([
            'verification_tags' => implode("\n", [
                '# Search Console',
                'google-site-verification=abc123_XYZ',
                'msvalidate.01=token-con-puntos',
                'malo=<script>alert(1)</script>',
                'sin-igual',
                'otro=nombre="valor"',
            ]),
        ]);

        self::assertSame([
            ['name' => 'google-site-verification', 'content' => 'abc123_XYZ'],
            ['name' => 'msvalidate.01', 'content' => 'token-con-puntos'],
        ], $seo->verificationTags());
    }

    public function testVerificationTagsEmptyByDefault(): void
    {
        self::assertSame([], $this->service([])->verificationTags());
    }

    public function testInvalidHostFallsBackToAppUrl(): void
    {
        $_ENV['APP_URL'] = 'https://respaldo.test';
        $_SERVER['HTTP_HOST'] = "evil.test\r\nX-Injected: 1";
        $seo = $this->service([]);

        self::assertSame('https://respaldo.test', $seo->baseUrl($this->request()));
    }

    /**
     * @param array<string, string> $settings
     * @param array<int, array<string, int|string>> $posts
     */
    private function service(array $settings, array $posts = []): SeoService
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params) use ($settings): ?array {
                $key = (string) ($params['k'] ?? '');
                return array_key_exists($key, $settings) ? ['value' => $settings[$key]] : null;
            }
        );
        $db->method('fetchAll')->willReturn($posts);

        return new SeoService(new SettingsRepository($db), $db);
    }

    private function request(): Request
    {
        return new Request();
    }
}
