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
use App\Repository\ProfileActivityRepository;
use PHPUnit\Framework\TestCase;

final class ProfileActivityRepositoryTest extends TestCase
{
    public function testNormalizeFilterAliases(): void
    {
        self::assertSame('todos', ProfileActivityRepository::normalizeFilter(null));
        self::assertSame('todos', ProfileActivityRepository::normalizeFilter(''));
        self::assertSame('todos', ProfileActivityRepository::normalizeFilter('cualquier-cosa'));
        self::assertSame('posts', ProfileActivityRepository::normalizeFilter(' POST '));
        self::assertSame('comentarios', ProfileActivityRepository::normalizeFilter('comentario'));
        self::assertSame('reacciones', ProfileActivityRepository::normalizeFilter('puntos'));
        self::assertSame('reacciones', ProfileActivityRepository::normalizeFilter('favoritos'));
        self::assertSame('shouts', ProfileActivityRepository::normalizeFilter('shout'));
    }

    public function testTodosUnionsEverySourceWithDistinctParams(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params) use (&$captured): array {
                $captured = ['sql' => $sql, 'params' => $params];
                return [];
            }
        );

        (new ProfileActivityRepository($db))->getByUser(7, 'todos', 12);

        foreach (['@shouts', '@posts', '@comments', '@votes', '@favorites'] as $table) {
            self::assertStringContainsString($table, $captured['sql']);
        }
        self::assertStringContainsString('UNION ALL', $captured['sql']);
        // PDO con prepares nativos: cada rama lleva su propio placeholder.
        foreach (['uid_shout', 'uid_post', 'uid_comment', 'uid_vote_post', 'uid_vote_comment', 'uid_favorite'] as $param) {
            self::assertSame(7, $captured['params'][$param] ?? null, $param);
        }
        self::assertSame(12, $captured['params']['limit']);
    }

    public function testReaccionesOnlyIncludesVotesAndFavorites(): void
    {
        $captured = '';
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params) use (&$captured): array {
                $captured = $sql;
                return [];
            }
        );

        (new ProfileActivityRepository($db))->getByUser(7, 'puntos');

        self::assertStringContainsString("@votes v", $captured);
        self::assertStringContainsString("@favorites f", $captured);
        self::assertStringNotContainsString("FROM @posts p\n                WHERE p.user_id", $captured);
    }

    public function testShoutsFilterQueriesShoutsAndHydrates(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturn([[
            'type' => 'shout',
            'source_id' => 9,
            'created_at' => time() - 120,
            'post_title' => null,
            'post_slug' => null,
            'excerpt' => null,
            'body' => 'Nuevo video en el canal #metal',
            'post_points' => null,
            'post_comments_count' => null,
            'points_given' => null,
            'comment_id' => null,
            'attachments' => '[{"type":"image","url":"https://example.com/foto.jpg"},'
                . '{"type":"video","url":"https://youtu.be/dQw4w9WgXcQ"}]',
        ]]);

        $items = (new ProfileActivityRepository($db))->getByUser(7, 'shouts');

        self::assertCount(1, $items);
        self::assertSame('#shout-9', $items[0]['url']);
        self::assertSame('Nuevo video en el canal #metal', $items[0]['text']);
        self::assertSame('icon-megaphone', $items[0]['icon']);
        self::assertSame('Publicó un shout', $items[0]['action']);
        self::assertStringContainsString(
            '<a class="profile-shout-hashtag" href="/hashtag/metal">#metal</a>',
            $items[0]['textHtml']
        );
        self::assertSame('image', $items[0]['attachments'][0]['type']);
        self::assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            $items[0]['attachments'][1]['embedUrl']
        );
        // Interacciones por defecto (sin viewer) y permisos en falso.
        self::assertFalse($items[0]['isHidden']);
        self::assertSame(0, $items[0]['reactionsCount']);
        self::assertFalse($items[0]['reactedByViewer']);
        self::assertSame(0, $items[0]['commentsCount']);
        self::assertFalse($items[0]['canEdit']);
        self::assertFalse($items[0]['canModerate']);
    }

    public function testSharedShoutHydratesOriginalAndHidesHiddenOriginalsFromGuests(): void
    {
        $makeDb = function (int $originalHidden): DatabaseInterface {
            $db = $this->createMock(DatabaseInterface::class);
            $db->method('fetchAll')->willReturnCallback(
                static function (string $sql, array $params) use ($originalHidden): array {
                    if (str_contains($sql, 'AS type')) {
                        return [[
                            'type' => 'shout',
                            'source_id' => 10,
                            'created_at' => time() - 60,
                            'post_title' => null,
                            'post_slug' => null,
                            'excerpt' => null,
                            'body' => 'Miren esto!',
                            'post_points' => null,
                            'post_comments_count' => null,
                            'points_given' => null,
                            'comment_id' => null,
                            'attachments' => null,
                            'is_hidden' => 0,
                            'shared_shout_id' => 9,
                        ]];
                    }
                    if (str_contains($sql, '@members')) {
                        return [[
                            'id' => 9,
                            'user_id' => 1,
                            'body' => 'Original #metal',
                            'attachments' => null,
                            'is_hidden' => $originalHidden,
                            'created_at' => time() - 3600,
                            'username' => 'Miguel92',
                        ]];
                    }
                    return [];
                }
            );
            return $db;
        };

        $visible = (new ProfileActivityRepository($makeDb(0)))->getByUser(8, 'shouts', 12, 2);
        self::assertSame(9, $visible[0]['sharedId']);
        self::assertSame('Miguel92', $visible[0]['shared']['username']);
        self::assertStringContainsString('/hashtag/metal', $visible[0]['shared']['textHtml']);
        self::assertFalse($visible[0]['sharedUnavailable']);

        $hidden = (new ProfileActivityRepository($makeDb(1)))->getByUser(8, 'shouts', 12, 2);
        self::assertNull($hidden[0]['shared']);
        self::assertTrue($hidden[0]['sharedUnavailable']);
    }

    public function testHiddenShoutsFilteredUnlessViewerIsAuthorOrMod(): void
    {
        $sqls = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params) use (&$sqls): array {
                $sqls[] = $sql;
                return [];
            }
        );
        $repo = new ProfileActivityRepository($db);

        $repo->getByUser(7, 'shouts'); // visitante
        self::assertStringContainsString('AND s.is_hidden = 0', $sqls[0]);

        $repo->getByUser(7, 'shouts', 12, 7); // autor
        self::assertStringNotContainsString('AND s.is_hidden = 0', $sqls[1]);

        $repo->getByUser(7, 'shouts', 12, 99, true); // moderador ajeno
        self::assertStringNotContainsString('AND s.is_hidden = 0', $sqls[2]);
    }

    public function testMissingShoutsTableFallsBackWithoutShoutBranch(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params): array {
                if (str_contains($sql, '@shouts')) {
                    throw new \RuntimeException('Tabla shouts no existe');
                }
                return [];
            }
        );

        // Instalación sin migrar: el feed sigue funcionando sin shouts.
        self::assertSame([], (new ProfileActivityRepository($db))->getByUser(7, 'todos'));
        self::assertSame([], (new ProfileActivityRepository($db))->getByUser(7, 'shouts'));
    }

    public function testMissingAttachmentsColumnFallsBackToShoutsWithoutAttachments(): void
    {
        $calls = 0;
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params) use (&$calls): array {
                $calls++;
                if (str_contains($sql, 's.attachments')) {
                    throw new \RuntimeException('Columna attachments no existe');
                }
                return [];
            }
        );

        // Segundo intento sin la columna: la rama de shouts se mantiene.
        self::assertSame([], (new ProfileActivityRepository($db))->getByUser(7, 'shouts'));
        self::assertSame(2, $calls);
    }

    public function testHydratesCommentActivityWithAnchorUrl(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturn([[
            'type' => 'comment',
            'source_id' => 42,
            'created_at' => time() - 3600,
            'post_title' => 'Bienvenido a BigBang',
            'post_slug' => 'bienvenido-a-bigbang',
            'excerpt' => null,
            'body' => 'Gran post, gracias por compartir.',
            'post_points' => null,
            'post_comments_count' => null,
            'points_given' => null,
            'comment_id' => 42,
        ]]);

        $items = (new ProfileActivityRepository($db))->getByUser(7, 'comentarios');

        self::assertCount(1, $items);
        self::assertSame('/posts/bienvenido-a-bigbang#comment-42', $items[0]['url']);
        self::assertSame('Gran post, gracias por compartir.', $items[0]['text']);
        self::assertSame('icon-message-circle', $items[0]['icon']);
        self::assertSame('1 h', $items[0]['timeAgo']);
    }

    public function testCountsByUserSumsReacciones(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static fn (string $sql, array $params = []): array => str_contains($sql, '@shouts')
                ? ['cnt' => 2]
                : [
                    'posts_count' => 3,
                    'comments_count' => 5,
                    'votes_count' => 4,
                    'favorites_count' => 2,
                ]
        );

        $counts = (new ProfileActivityRepository($db))->countsByUser(7);

        self::assertSame([
            'todos' => 16,
            'shouts' => 2,
            'posts' => 3,
            'comentarios' => 5,
            'reacciones' => 6,
        ], $counts);
    }

    public function testCountsExcludeHiddenShoutsForOtherViewers(): void
    {
        $shoutSqls = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static function (string $sql, array $params = []) use (&$shoutSqls): array {
                if (str_contains($sql, '@shouts')) {
                    $shoutSqls[] = $sql;
                    return ['cnt' => 1];
                }
                return [
                    'posts_count' => 0,
                    'comments_count' => 0,
                    'votes_count' => 0,
                    'favorites_count' => 0,
                ];
            }
        );
        $repo = new ProfileActivityRepository($db);

        $repo->countsByUser(7, 99);
        self::assertStringContainsString('is_hidden = 0', $shoutSqls[0]);

        $repo->countsByUser(7, 7);
        self::assertStringNotContainsString('is_hidden = 0', $shoutSqls[1]);
    }

    public function testGroupedByUserLabelsToday(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturn([[
            'type' => 'post',
            'source_id' => 1,
            'created_at' => time(),
            'post_title' => 'Hola mundo',
            'post_slug' => 'hola-mundo',
            'excerpt' => 'Primer post',
            'body' => 'Primer post',
            'post_points' => 2,
            'post_comments_count' => 1,
            'points_given' => null,
            'comment_id' => null,
        ]]);

        $groups = (new ProfileActivityRepository($db))->getGroupedByUser(7, 'posts');

        self::assertSame('Hoy', $groups[0]['label']);
        self::assertCount(1, $groups[0]['items']);
        self::assertSame('/posts/hola-mundo', $groups[0]['items'][0]['url']);
    }
}
