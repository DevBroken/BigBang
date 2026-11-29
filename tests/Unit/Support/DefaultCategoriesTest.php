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
use App\Support\DefaultCategories;
use PHPUnit\Framework\TestCase;

final class DefaultCategoriesTest extends TestCase
{
    public function testSeedIsCompleteAndConsistent(): void
    {
        $rows = DefaultCategories::all();
        $slugs = array_column($rows, 'slug');

        self::assertCount(7, $rows);
        self::assertCount(count($slugs), array_unique($slugs));
        self::assertContains('tecnologia', $slugs);
        self::assertContains('php', $slugs);

        foreach ($rows as $row) {
            if ($row['parent'] !== null) {
                self::assertContains($row['parent'], $slugs);
            }
            self::assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', (string) $row['color']);
        }
    }

    public function testMigrationInsertsOnlyMissingCategoriesAndResolvesParents(): void
    {
        $inserted = [];
        $nextId = 100;

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params): ?array {
                $slug = (string) ($params['s'] ?? '');

                return match ($slug) {
                    'tecnologia' => ['id' => 2],
                    'programacion' => ['id' => 6],
                    default => null,
                };
            }
        );
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$inserted, &$nextId): int {
                $inserted[] = $data;
                return $nextId++;
            }
        );

        $migration = require BASE_PATH . '/database/migrations/039_seed_default_categories.php';
        $migration->setDatabase($db);
        $migration->up();

        $slugs = array_column($inserted, 'slug');
        self::assertCount(count(DefaultCategories::all()) - 2, $inserted);
        self::assertNotContains('tecnologia', $slugs, 'Ya existía: no debe duplicarse');
        self::assertNotContains('programacion', $slugs, 'Ya existía: no debe duplicarse');

        $php = null;
        foreach ($inserted as $row) {
            if ($row['slug'] === 'php') {
                $php = $row;
            }
        }
        self::assertNotNull($php);
        self::assertIsInt($php['parent_id'], 'PHP debe colgar de Programación');
        self::assertGreaterThan(0, $php['parent_id']);
    }
}
