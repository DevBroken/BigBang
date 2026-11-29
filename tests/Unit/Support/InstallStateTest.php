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

use App\Support\InstallState;
use PHPUnit\Framework\TestCase;

final class InstallStateTest extends TestCase
{
    private const KEYS = ['DB_DRIVER', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'APP_URL'];

    /** @var array<string, mixed> */
    private array $backup = [];

    protected function setUp(): void
    {
        foreach (self::KEYS as $key) {
            $this->backup[$key] = $_ENV[$key] ?? null;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->backup as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $value;
            }
        }
    }

    public function testDetectaPlaceholdersDelInstalador(): void
    {
        foreach (self::KEYS as $key) {
            $_ENV[$key] = $key === 'APP_URL' ? '@APP_URL' : '@DRIVER';
        }

        self::assertTrue(InstallState::hasPlaceholders());
    }

    public function testValoresRealesNoSeConsideranPlaceholders(): void
    {
        $_ENV['DB_DRIVER'] = 'mysql';
        $_ENV['DB_HOST'] = 'localhost';
        $_ENV['DB_DATABASE'] = 'bigbang';
        $_ENV['DB_USERNAME'] = 'root';
        $_ENV['APP_URL'] = 'https://bigbang.test';

        self::assertFalse(InstallState::hasPlaceholders());
    }
}
