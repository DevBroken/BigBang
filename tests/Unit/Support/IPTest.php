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

use App\Support\IP;
use PHPUnit\Framework\TestCase;

final class IPTest extends TestCase
{
    private IP $ip;

    protected function setUp(): void
    {
        $this->ip = new IP();
    }

    public function testIsValid(): void
    {
        $this->assertTrue($this->ip->isValid('127.0.0.1'));
        $this->assertTrue($this->ip->isValid('::1'));
        $this->assertFalse($this->ip->isValid('not-an-ip'));
    }

    public function testIsIPv4(): void
    {
        $this->assertTrue($this->ip->isIPv4('127.0.0.1'));
        $this->assertFalse($this->ip->isIPv4('::1'));
    }

    public function testToBinaryAndFromBinary(): void
    {
        $binary = $this->ip->toBinary('127.0.0.1');

        $this->assertNotSame('', $binary);
        $this->assertSame('127.0.0.1', $this->ip->fromBinary($binary));
    }

    public function testFromBinaryReturnsFallbackForEmpty(): void
    {
        $this->assertSame('0.0.0.0', $this->ip->fromBinary(''));
    }

    public function testGetIPUsesRemoteAddr(): void
    {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.5';

        $this->assertSame('10.0.0.5', $this->ip->getIP());
    }
}