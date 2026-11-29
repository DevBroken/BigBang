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

use App\Support\Mailer;
use PHPUnit\Framework\TestCase;

final class MailerTest extends TestCase
{
    private array $original = [];

    protected function setUp(): void
    {
        foreach (['MAIL_HOST', 'MAIL_USERNAME'] as $key) {
            $this->original[$key] = $_ENV[$key] ?? null;
            unset($_ENV[$key]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->original as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $value;
            }
        }
    }

    public function testReturnsFalseWithoutAttemptingConnectionWhenSmtpIsUnconfigured(): void
    {
        $mailer = new Mailer();
        $this->assertFalse($mailer->send('user@example.com', 'User', 'Test', '<p>Test</p>'));
    }
}
