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

use App\Auth\Password;
use PHPUnit\Framework\TestCase;

final class PasswordTest extends TestCase
{
    private Password $password;

    protected function setUp(): void
    {
        $this->password = new Password();
    }

    public function testCreateAndVerify(): void
    {
        $hash = $this->password->create('Secret123!');

        $this->assertNotSame('Secret123!', $hash);
        $this->assertTrue($this->password->verify('Secret123!', $hash));
        $this->assertFalse($this->password->verify('wrong', $hash));
    }

    public function testVerifyRejectsEmptyValues(): void
    {
        $this->assertFalse($this->password->verify('', 'hash'));
        $this->assertFalse($this->password->verify('password', ''));
    }

    public function testNeedsRehashReturnsBool(): void
    {
        $hash = $this->password->create('Secret123!');

        $this->assertIsBool($this->password->needsRehash($hash));
    }

    public function testIsStrong(): void
    {
        $this->assertTrue($this->password->isStrong('Secret123!'));
        $this->assertFalse($this->password->isStrong('short'));
        $this->assertFalse($this->password->isStrong('secret123'));
        $this->assertFalse($this->password->isStrong('PASSWORD123'));
        $this->assertFalse($this->password->isStrong('Secret1'));
        $this->assertFalse($this->password->isStrong('password'));
    }

    public function testGenerateHasRequestedLength(): void
    {
        $generated = $this->password->generate(24);

        $this->assertSame(24, strlen($generated));
    }
}