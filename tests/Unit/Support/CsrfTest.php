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

use App\Auth\Session;
use App\Support\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    private Session $session;
    private Csrf $csrf;

    protected function setUp(): void
    {
        unset($_SESSION);
        $this->session = new Session();
        $this->csrf = new Csrf($this->session);
    }

    protected function tearDown(): void
    {
        unset($_SESSION);
    }

    public function testGenerateReturnsToken(): void
    {
        $token = $this->csrf->generate();

        $this->assertNotSame('', $token);
        $this->assertSame($token, $this->csrf->generate());
    }

    public function testValidate(): void
    {
        $token = $this->csrf->generate();

        $this->assertTrue($this->csrf->validate($token));
        $this->assertFalse($this->csrf->validate('invalid'));
        $this->assertFalse($this->csrf->validate(''));
    }

    public function testRegenerateChangesToken(): void
    {
        $first = $this->csrf->generate();
        $second = $this->csrf->regenerate();

        $this->assertNotSame($first, $second);
        $this->assertFalse($this->csrf->validate($first));
        $this->assertTrue($this->csrf->validate($second));
    }

    public function testClearRemovesToken(): void
    {
        $token = $this->csrf->generate();

        $this->csrf->clear();

        $this->assertFalse($this->csrf->validate($token));
    }

    public function testFieldContainsToken(): void
    {
        $token = $this->csrf->generate();

        $this->assertStringContainsString($token, $this->csrf->field());
        $this->assertStringContainsString('name="_token"', $this->csrf->field());
    }
}