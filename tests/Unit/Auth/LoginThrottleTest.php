<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Auth;

use App\Auth\LoginThrottle;
use App\Database\DatabaseInterface;
use App\Repository\SettingsRepository;
use PHPUnit\Framework\TestCase;

final class LoginThrottleTest extends TestCase
{
    private array $state = [];
    private LoginThrottle $throttle;

    protected function setUp(): void
    {
        $this->state = [];

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(function (string $sql, array $params): ?array {
            if (str_contains($sql, '@settings')) {
                return match ($params['k'] ?? '') {
                    'login_attempts' => ['value' => '5'],
                    'lockout_duration' => ['value' => '30'],
                    default => null,
                };
            }
            if (str_contains($sql, '@login_attempts')) {
                return $this->state[$params['k'] ?? ''] ?? null;
            }
            return null;
        });
        $db->method('insert')->willReturnCallback(function (string $table, array $data): int {
            $this->state[$data['attempt_key']] = $data;
            return 1;
        });
        $db->method('update')->willReturnCallback(
            function (string $table, array $data, string $where, array $params): int {
                $key = $params['k'] ?? '';
                $this->state[$key] = array_merge($this->state[$key] ?? [], $data);
                return 1;
            }
        );
        $db->method('delete')->willReturnCallback(
            function (string $table, string $where, array $params): int {
                unset($this->state[$params['k'] ?? '']);
                return 1;
            }
        );

        $this->throttle = new LoginThrottle($db, new SettingsRepository($db));
    }

    public function testLocksAfterConfiguredNumberOfFailures(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->throttle->recordFailure('login', 'usuario|127.0.0.1');
        }
        $this->assertFalse($this->throttle->isLocked('login', 'usuario|127.0.0.1'));

        $this->throttle->recordFailure('login', 'usuario|127.0.0.1');
        $this->assertTrue($this->throttle->isLocked('login', 'usuario|127.0.0.1'));
    }

    public function testScopesAreIndependent(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->throttle->recordFailure('2fa', '7|127.0.0.1');
        }
        $this->assertTrue($this->throttle->isLocked('2fa', '7|127.0.0.1'));
        $this->assertFalse($this->throttle->isLocked('login', '7|127.0.0.1'));
    }

    public function testClearReleasesTheLock(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->throttle->recordFailure('login', 'usuario|127.0.0.1');
        }
        $this->assertTrue($this->throttle->isLocked('login', 'usuario|127.0.0.1'));

        $this->throttle->clear('login', 'usuario|127.0.0.1');
        $this->assertFalse($this->throttle->isLocked('login', 'usuario|127.0.0.1'));
    }

    public function testLookupScopeAllowsMoreVolumeThanLogin(): void
    {
        for ($i = 0; $i < 29; $i++) {
            $this->throttle->recordFailure('lookup', '127.0.0.1');
        }
        $this->assertFalse($this->throttle->isLocked('lookup', '127.0.0.1'));

        $this->throttle->recordFailure('lookup', '127.0.0.1');
        $this->assertTrue($this->throttle->isLocked('lookup', '127.0.0.1'));
    }

    public function testKeysDoNotContainRawSubject(): void
    {
        $this->throttle->recordFailure('login', 'usuario|127.0.0.1');
        $keys = implode('', array_keys($this->state));

        $this->assertStringNotContainsString('usuario', $keys);
        $this->assertStringNotContainsString('127.0.0.1', $keys);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $keys);
    }
}
