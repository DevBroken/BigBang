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

use App\Support\ThemeWhitelist;
use PHPUnit\Framework\TestCase;

final class ThemeWhitelistTest extends TestCase
{
    private const SHA = '0123456789abcdef0123456789abcdef01234567';

    private function config(): array
    {
        return [
            'whitelist' => [
                'DevBroken/ultramate' => ['refs' => ['v1.0.0', self::SHA]],
                'DevBroken/otro-repositorio' => ['refs' => ['v2.1.3-beta.1']],
                'DevBroken/sin-refs' => ['refs' => []],
                'DevBroken/solo-branch' => ['refs' => ['main']],
                'repo-invalido' => ['refs' => ['v1.0.0']],
            ],
        ];
    }

    public function testSoloAceptaTagsSemverYCommitsSha(): void
    {
        $this->assertTrue(ThemeWhitelist::isValidRef('v1.0.0'));
        $this->assertTrue(ThemeWhitelist::isValidRef('2.1.3-beta.1'));
        $this->assertTrue(ThemeWhitelist::isValidRef(self::SHA));

        $this->assertFalse(ThemeWhitelist::isValidRef('main'));
        $this->assertFalse(ThemeWhitelist::isValidRef('develop'));
        $this->assertFalse(ThemeWhitelist::isValidRef('feature/nuevo-tema'));
        $this->assertFalse(ThemeWhitelist::isValidRef('abc123'));
        $this->assertFalse(ThemeWhitelist::isValidRef(''));
        $this->assertFalse(ThemeWhitelist::isValidRef(123));
    }

    public function testNormalizeDescartaBranchesYReposInvalidos(): void
    {
        $whitelist = ThemeWhitelist::normalize($this->config());

        $this->assertSame(['v1.0.0', self::SHA], $whitelist['DevBroken/ultramate']);
        $this->assertArrayNotHasKey('DevBroken/sin-refs', $whitelist);
        $this->assertArrayNotHasKey('DevBroken/solo-branch', $whitelist);
        $this->assertArrayNotHasKey('repo-invalido', $whitelist);
    }

    public function testResolveAceptaSoloCombinacionesWhitelisteadas(): void
    {
        $config = $this->config();

        $this->assertSame(
            ['repo' => 'DevBroken/ultramate', 'ref' => 'v1.0.0'],
            ThemeWhitelist::resolve($config, 'DevBroken/ultramate|v1.0.0')
        );
        $this->assertSame(
            ['repo' => 'DevBroken/ultramate', 'ref' => self::SHA],
            ThemeWhitelist::resolve($config, 'DevBroken/ultramate|' . self::SHA)
        );
    }

    public function testResolveRechazaBranchYRefDeOtroRepo(): void
    {
        $config = $this->config();

        // Un branch nunca se acepta, aunque el repo esté en la whitelist.
        $this->assertNull(ThemeWhitelist::resolve($config, 'DevBroken/ultramate|main'));

        // El tag existe en otro repo, pero no en este.
        $this->assertNull(ThemeWhitelist::resolve($config, 'DevBroken/ultramate|v2.1.3-beta.1'));

        $this->assertNull(ThemeWhitelist::resolve($config, 'DevBroken/no-listado|v1.0.0'));
        $this->assertNull(ThemeWhitelist::resolve($config, 'DevBroken/ultramate'));
        $this->assertNull(ThemeWhitelist::resolve($config, ''));
    }

    public function testOptionsGeneraUnaOpcionPorCombinacion(): void
    {
        $options = ThemeWhitelist::options($this->config());

        $this->assertContains(
            ['value' => 'DevBroken/ultramate|v1.0.0', 'label' => 'DevBroken/ultramate — v1.0.0'],
            $options
        );
        $this->assertCount(3, $options);
    }
}
