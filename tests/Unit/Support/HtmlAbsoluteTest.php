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

use App\Database\DB;
use App\Http\View;
use App\Support\Html;
use PHPUnit\Framework\TestCase;

/**
 * Las imágenes sociales se publican con URL absoluta, no relativa.
 */
final class HtmlAbsoluteTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $backup = [];

    protected function setUp(): void
    {
        $this->backup = [
            'APP_URL' => $_ENV['APP_URL'] ?? null,
            'HTTPS' => $_SERVER['HTTPS'] ?? null,
            'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? null,
            'X_FORWARDED_PROTO' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null,
        ];

        unset($_ENV['APP_URL']);
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['HTTP_HOST'] = 'bigbang.test';
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
    }

    protected function tearDown(): void
    {
        foreach ($this->backup as $key => $value) {
            if ($value === null) {
                if ($key === 'APP_URL') {
                    unset($_ENV['APP_URL']);
                } else {
                    unset($_SERVER[$key]);
                }
            } elseif ($key === 'APP_URL') {
                $_ENV['APP_URL'] = $value;
            } else {
                $_SERVER[$key] = $value;
            }
        }
    }

    public function testRutasInternasSeVuelvenAbsolutas(): void
    {
        self::assertSame(
            'https://bigbang.test/assets/images/brand/Logo-cover.png',
            Html::absolute('assets/images/brand/Logo-cover.png')
        );
        self::assertSame(
            'https://bigbang.test/assets/images/brand/Logo-cover.png',
            Html::absolute('/assets/images/brand/Logo-cover.png')
        );
        self::assertSame(
            'https://cdn.example.com/social.png',
            Html::absolute('https://cdn.example.com/social.png')
        );
        self::assertSame(
            'https://cdn.example.com/social.png',
            Html::absolute('//cdn.example.com/social.png')
        );
    }

    public function testBaseHeadEmiteImagenesAbsolutas(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        try {
            $html = $container->get(View::class)->render('layout/base-head.tpl', [
                'title' => 'BigBang',
                'meta_description' => 'Descripción de prueba',
                'canonical_url' => '/',
                'site_url' => '/',
                'site_name' => 'BigBang',
                'active_theme' => 'default',
                'currentPage' => 'home',
                'csrf_token' => '',
                'verification_tags' => [],
                'google_analytics_id' => '',
            ]);

            self::assertStringContainsString(
                'https://bigbang.test/assets/images/brand/Logo-cover.png',
                $html
            );
            self::assertSame(2, substr_count($html, 'https://bigbang.test/assets/images/brand/Logo-cover.png'));
            self::assertStringContainsString('content="https://bigbang.test/"', $html);
            self::assertStringContainsString('href="https://bigbang.test/"', $html);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
