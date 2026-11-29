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

use App\Support\DefaultMenu;
use PHPUnit\Framework\TestCase;

final class DefaultMenuTest extends TestCase
{
    public function testEveryChildPointsToAnExistingParent(): void
    {
        $urls = array_column(DefaultMenu::parents(), 'url');

        foreach (DefaultMenu::children() as $child) {
            self::assertContains($child['parent_url'], $urls);
            self::assertStringStartsWith('/', $child['url']);
        }
    }

    public function testUrlsAreUniqueAndPositionsDoNotClashPerParent(): void
    {
        $all = array_merge(DefaultMenu::parents(), DefaultMenu::children());
        $urls = array_column($all, 'url');
        self::assertCount(count($urls), array_unique($urls));

        $positions = [];
        foreach (DefaultMenu::children() as $child) {
            $key = $child['parent_url'];
            self::assertNotContains($child['position'], $positions[$key] ?? [], 'Posición duplicada en ' . $key);
            $positions[$key][] = $child['position'];
        }
    }

    public function testPostsHasCreateChildAndAdminHasManagementChildren(): void
    {
        $byParent = [];
        foreach (DefaultMenu::children() as $child) {
            $byParent[$child['parent_url']][] = $child['url'];
        }

        self::assertContains('/posts/create', $byParent['/posts']);
        self::assertContains('/admin/users', $byParent['/admin']);
        self::assertContains('/admin/settings', $byParent['/admin']);
    }
}
