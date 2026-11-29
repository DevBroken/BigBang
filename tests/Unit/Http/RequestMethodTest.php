<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Http;

use App\Http\Request;
use PHPUnit\Framework\TestCase;

final class RequestMethodTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $server = [];
    /** @var array<string, mixed> */
    private array $post = [];

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->post = $_POST;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = $this->post;
    }

    public function testPostWithMethodOverrideReturnsPut(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_method' => 'put'];

        self::assertSame('PUT', (new Request())->method());
    }

    public function testPostWithDeleteOverrideReturnsDelete(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_method' => 'DELETE'];

        self::assertSame('DELETE', (new Request())->method());
    }

    public function testInvalidOverrideIsIgnored(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_method' => 'TRACE'];

        self::assertSame('POST', (new Request())->method());
    }

    public function testGetIsUnchanged(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST = [];

        self::assertSame('GET', (new Request())->method());
    }
}
