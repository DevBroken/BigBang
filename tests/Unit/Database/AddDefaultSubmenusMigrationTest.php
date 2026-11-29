<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Database
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Database;

use App\Database\DatabaseInterface;
use App\Support\DefaultMenu;
use PHPUnit\Framework\TestCase;

final class AddDefaultSubmenusMigrationTest extends TestCase
{
    public function testInsertsMissingParentsAndChildrenOnly(): void
    {
        $inserted = [];
        $nextId = 100;
        $existingChild = '/posts/create|2';

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params) use ($existingChild): ?array {
                if (str_contains($sql, 'parent_id')) {
                    return ($params['u'] . '|' . $params['p']) === $existingChild ? ['id' => 77] : null;
                }

                return $params['u'] === '/posts' ? ['id' => 2] : null;
            }
        );
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$inserted, &$nextId): int {
                $inserted[] = $data;
                return $nextId++;
            }
        );

        $migration = require BASE_PATH . '/database/migrations/031_add_default_submenus.php';
        $migration->setDatabase($db);
        $migration->up();

        $children = array_filter($inserted, static fn (array $row): bool => $row['parent_id'] !== null);
        $parents = array_filter($inserted, static fn (array $row): bool => $row['parent_id'] === null);

        self::assertCount(count(DefaultMenu::children()) - 1, $children);
        self::assertCount(count(DefaultMenu::parents()) - 1, $parents);

        $urls = array_column($inserted, 'url');
        self::assertNotContains('/posts', $urls, 'El padre /posts ya existía: no debe duplicarse');
        self::assertNotContains('/posts/create', $urls, 'El hijo ya existía: no debe duplicarse');
        self::assertContains('/admin/users', $urls);
        self::assertContains('/admin/settings', $urls);
    }
}
