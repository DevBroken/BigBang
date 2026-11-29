<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Repository
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Repository;

use App\Database\DatabaseInterface;
use App\Repository\MenuRepository;
use PHPUnit\Framework\TestCase;

final class MenuRepositoryTest extends TestCase
{
    public function testCreateConvertsEmptySelectValuesToNull(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$captured): int {
                $captured = $data;
                return 1;
            }
        );

        $repo = new MenuRepository($db);
        $repo->create([
            'label' => 'Página demo',
            'url' => '/pagina-demo',
            'parent_id' => '',
            'position' => 3,
            'visibility' => 'public',
            'min_rank_id' => '',
            'is_active' => 1,
        ]);

        self::assertNull($captured['min_rank_id']);
        self::assertNull($captured['parent_id']);
        self::assertSame(3, $captured['position']);
    }

    public function testCreateKeepsValidIntegerIds(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$captured): int {
                $captured = $data;
                return 1;
            }
        );

        (new MenuRepository($db))->create([
            'label' => 'VIP',
            'url' => '/vip',
            'parent_id' => '4',
            'min_rank_id' => '10',
        ]);

        self::assertSame(4, $captured['parent_id']);
        self::assertSame(10, $captured['min_rank_id']);
    }
}
