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

use App\Support\SettingsTabs;
use PHPUnit\Framework\TestCase;

final class SettingsTabsTest extends TestCase
{
    public function testAllTabsAreDeclaredInOrder(): void
    {
        self::assertSame([
            'general' => 'General',
            'seo' => 'SEO',
            'registro' => 'Registro',
            'security' => 'Seguridad',
            'points' => 'Puntos',
            'home' => 'Home',
            'fotos' => 'Fotos',
            'mantenimiento' => 'Mantenimiento',
        ], SettingsTabs::all());
    }

    public function testGeneralUsesTheBaseUrlAndTheOthersUseSegments(): void
    {
        self::assertSame('/admin/settings', SettingsTabs::url('general'));
        self::assertSame('/admin/settings/seo', SettingsTabs::url('seo'));
        self::assertSame('/admin/settings/mantenimiento', SettingsTabs::url('mantenimiento'));
    }

    public function testUnknownTabFallsBackToGeneral(): void
    {
        self::assertFalse(SettingsTabs::isValid('../../admin'));
        self::assertFalse(SettingsTabs::isValid(''));
        self::assertSame('/admin/settings', SettingsTabs::url('../../admin'));
    }
}
