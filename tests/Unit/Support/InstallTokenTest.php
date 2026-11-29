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

use App\Support\InstallToken;
use PHPUnit\Framework\TestCase;

final class InstallTokenTest extends TestCase
{
    private string $dir;
    private string $path;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/bb_install_token_' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0700, true);
        $this->path = $this->dir . '/install.token';
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            @unlink($this->path);
        }
        if (is_dir($this->dir)) {
            @rmdir($this->dir);
        }
    }

    public function testSinArchivoElTokenNoEsObligatorio(): void
    {
        $token = new InstallToken($this->path);

        self::assertFalse($token->required());
        self::assertTrue($token->isValid('cualquier cosa'));
    }

    public function testTokenCreadoSeValidaYSeConsume(): void
    {
        $token = new InstallToken($this->path);
        $value = $token->create();

        self::assertSame(64, strlen($value));
        self::assertTrue($token->required());
        self::assertTrue($token->isValid($value));
        self::assertTrue($token->isValid('  ' . $value . '  '));
        self::assertFalse($token->isValid('otro-token'));

        $token->consume();

        self::assertFalse($token->required());
        self::assertFileDoesNotExist($this->path);
    }
}
