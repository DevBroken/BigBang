<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Smarty
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Smarty;

use PHPUnit\Framework\TestCase;

/**
 * El CSS/JS de una página instalable se sirve desde su propia carpeta.
 */
final class PageAssetsTest extends TestCase
{
    private string $cssFile;
    private ?string $previous = null;

    protected function setUp(): void
    {
        require_once BASE_PATH . '/tests/bootstrap.php';

        $this->cssFile = BASE_PATH . '/extends/pages/page-fixture/assets/css/page-fixture.css';
        if (!is_dir(dirname($this->cssFile))) {
            mkdir(dirname($this->cssFile), 0775, true);
        }
        if (is_file($this->cssFile)) {
            $this->previous = (string) file_get_contents($this->cssFile);
        }
        file_put_contents($this->cssFile, '/* test */' . "\n");
    }

    protected function tearDown(): void
    {
        if ($this->previous === null) {
            @unlink($this->cssFile);
            @rmdir(dirname($this->cssFile));
            @rmdir(dirname(dirname($this->cssFile)));
            @rmdir(dirname(dirname(dirname($this->cssFile))));
        } else {
            file_put_contents($this->cssFile, $this->previous);
        }

        // bootstrap/app.php registró un error y un exception handler: se
        // descartan para devolverle a PHPUnit los suyos.
        restore_error_handler();
        restore_exception_handler();
    }

    public function testPageCssWinsOverThemeCss(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        $html = $container->get(\App\Http\View::class)->render('layout/base-head.tpl', [
            'currentPage' => 'page-fixture',
            'active_theme' => 'default',
            'csrf_token' => '',
        ]);

        self::assertStringContainsString('/pages/page-fixture/css/page-fixture.css', $html);
    }

    public function testInvalidPageSlugDoesNotUsePageAssets(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        $html = $container->get(\App\Http\View::class)->render('layout/base-head.tpl', [
            'currentPage' => '../page-fixture',
            'active_theme' => 'default',
            'csrf_token' => '',
        ]);

        self::assertStringNotContainsString('/pages/../page-fixture/css', $html);
    }
}
