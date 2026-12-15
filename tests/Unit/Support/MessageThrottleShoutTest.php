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

use App\Database\DatabaseInterface;
use App\Repository\SettingsRepository;
use App\Support\MessageThrottle;
use PHPUnit\Framework\TestCase;

final class MessageThrottleShoutTest extends TestCase
{
    public function testAllowShoutUsesItsOwnScopes(): void
    {
        $scopes = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$scopes): int {
                $scopes[] = $data['scope'];
                return 1;
            }
        );

        $settings = new SettingsRepository($db);
        $throttle = new MessageThrottle($db, $settings);

        $result = $throttle->allowShout(7, '127.0.0.1');

        self::assertTrue($result['ok']);
        self::assertSame(['shout_user', 'shout_ip'], $scopes);
    }

    public function testAllowMessagesKeepsMessageScopes(): void
    {
        $scopes = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$scopes): int {
                $scopes[] = $data['scope'];
                return 1;
            }
        );

        $settings = new SettingsRepository($db);
        $throttle = new MessageThrottle($db, $settings);

        $result = $throttle->allow(7, '127.0.0.1');

        self::assertTrue($result['ok']);
        self::assertSame(['message_user', 'message_ip'], $scopes);
    }

    public function testAllowShoutUploadUsesItsOwnScopes(): void
    {
        $scopes = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$scopes): int {
                $scopes[] = $data['scope'];
                return 1;
            }
        );

        $settings = new SettingsRepository($db);
        $throttle = new MessageThrottle($db, $settings);

        $result = $throttle->allowShoutUpload(7, '127.0.0.1');

        self::assertTrue($result['ok']);
        self::assertSame(['shout_upload_user', 'shout_upload_ip'], $scopes);
    }

    public function testAllowShoutCommentUsesItsOwnScopes(): void
    {
        $scopes = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$scopes): int {
                $scopes[] = $data['scope'];
                return 1;
            }
        );

        $throttle = new MessageThrottle($db, new SettingsRepository($db));

        self::assertTrue($throttle->allowShoutComment(7, '127.0.0.1')['ok']);
        self::assertSame(['shout_comment_user', 'shout_comment_ip'], $scopes);
    }

    public function testAllowShoutReportUsesItsOwnScopes(): void
    {
        $scopes = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(null);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$scopes): int {
                $scopes[] = $data['scope'];
                return 1;
            }
        );

        $throttle = new MessageThrottle($db, new SettingsRepository($db));

        self::assertTrue($throttle->allowShoutReport(7, '127.0.0.1')['ok']);
        self::assertSame(['shout_report_user', 'shout_report_ip'], $scopes);
    }
}
