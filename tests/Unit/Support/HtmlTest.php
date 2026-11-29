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

use App\Support\Html;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_ENV['ACTIVE_THEME'] = 'default';
    }

    public function testEscape(): void
    {
        $html = new Html();

        $this->assertSame('&lt;script&gt;', $html->e('<script>'));
        $this->assertSame('a&amp;b', $html->e('a&b'));
    }

    public function testUrl(): void
    {
        $html = new Html();

        $this->assertSame('/posts', $html->url('posts'));
        $this->assertSame('/posts', $html->url('/posts'));
    }

    public function testRawReturnsValueUnchanged(): void
    {
        $html = new Html();

        $this->assertSame('<b>bold</b>', $html->raw('<b>bold</b>'));
    }

    public function testAssetFallsBackWhenFileMissing(): void
    {
        $html = new Html();

        $this->assertSame('/does-not-exist.css', $html->asset('does-not-exist.css'));
    }
}