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
use App\Repository\ShoutRepository;
use PHPUnit\Framework\TestCase;

final class ShoutRepositoryTest extends TestCase
{
    public function testCreateTrimsBodyAndReturnsId(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$captured): int {
                $captured = ['table' => $table, 'data' => $data];
                return 123;
            }
        );

        $before = time();
        $id = (new ShoutRepository($db))->create(7, '  Hola comunidad  ');

        self::assertSame(123, $id);
        self::assertSame('shouts', $captured['table']);
        self::assertSame(7, $captured['data']['user_id']);
        self::assertSame('Hola comunidad', $captured['data']['body']);
        self::assertGreaterThanOrEqual($before, $captured['data']['created_at']);
        self::assertSame(280, ShoutRepository::MAX_LENGTH);
        self::assertNull($captured['data']['attachments']);
    }

    public function testCreateStoresAttachmentsAsJson(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$captured): int {
                $captured = $data;
                return 5;
            }
        );

        (new ShoutRepository($db))->create(7, 'Mirá esto', [
            ['type' => 'image', 'url' => 'https://example.com/foto.jpg'],
            ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ]);

        self::assertSame(
            [
                ['type' => 'image', 'url' => 'https://example.com/foto.jpg'],
                ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            ],
            json_decode((string) $captured['attachments'], true)
        );
    }

    public function testNormalizeAttachmentsAcceptsUploadedPathAndJsonString(): void
    {
        $normalized = ShoutRepository::normalizeAttachments(
            '[{"type":"image","url":"/uploads/photos/shouts/2026/12/abc.png"},'
            . '{"type":"link","url":"https://example.com/nota"}]'
        );

        self::assertSame([
            ['type' => 'image', 'url' => '/uploads/photos/shouts/2026/12/abc.png'],
            ['type' => 'link', 'url' => 'https://example.com/nota'],
        ], $normalized);
    }

    public function testNormalizeAttachmentsRejectsDangerousUrlsAndExcess(): void
    {
        try {
            ShoutRepository::normalizeAttachments([['type' => 'link', 'url' => 'javascript:alert(1)']]);
            self::fail('Esperaba InvalidArgumentException para javascript:');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('http(s)', $e->getMessage());
        }

        $this->expectException(\InvalidArgumentException::class);
        ShoutRepository::normalizeAttachments([
            ['type' => 'image', 'url' => 'https://example.com/1.jpg'],
            ['type' => 'image', 'url' => 'https://example.com/2.jpg'],
            ['type' => 'image', 'url' => 'https://example.com/3.jpg'],
            ['type' => 'image', 'url' => 'https://example.com/4.jpg'],
            ['type' => 'image', 'url' => 'https://example.com/5.jpg'],
        ]);
    }

    public function testVideoEmbedUrlKnownPlatforms(): void
    {
        $youtube = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ';
        self::assertSame($youtube, ShoutRepository::videoEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        self::assertSame($youtube, ShoutRepository::videoEmbedUrl('https://youtu.be/dQw4w9WgXcQ'));
        self::assertSame($youtube, ShoutRepository::videoEmbedUrl('https://www.youtube.com/shorts/dQw4w9WgXcQ'));
        self::assertSame(
            'https://player.vimeo.com/video/123456789',
            ShoutRepository::videoEmbedUrl('https://vimeo.com/123456789')
        );
        self::assertSame(
            'https://www.dailymotion.com/embed/video/x8abc12',
            ShoutRepository::videoEmbedUrl('https://www.dailymotion.com/video/x8abc12_titulo')
        );
        self::assertNull(ShoutRepository::videoEmbedUrl('https://www.twitch.tv/alguien'));
    }

    public function testLinkifyEscapesAndLinksHashtagsAndUrls(): void
    {
        $html = ShoutRepository::linkify('<b>Hola #Metal</b> mirá https://example.com/a?x=1&y=2.');

        self::assertStringContainsString('&lt;b&gt;Hola', $html);
        self::assertStringContainsString(
            '<a class="profile-shout-hashtag" href="/hashtag/Metal">#Metal</a>',
            $html
        );
        self::assertStringContainsString(
            '<a href="https://example.com/a?x=1&amp;y=2"',
            $html
        );
        self::assertStringEndsWith('</a>.', $html);
    }

    public function testDecodeAttachmentsAddsEmbedAndHost(): void
    {
        $decoded = ShoutRepository::decodeAttachments(
            '[{"type":"video","url":"https://youtu.be/dQw4w9WgXcQ"},'
            . '{"type":"link","url":"https://example.com/nota"}]'
        );

        self::assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $decoded[0]['embedUrl']);
        self::assertSame('youtu.be', $decoded[0]['host']);
        self::assertNull($decoded[1]['embedUrl']);
        self::assertSame('example.com', $decoded[1]['host']);
        self::assertSame([], ShoutRepository::decodeAttachments('no-es-json'));
    }

    public function testByHashtagMatchesWithWordBoundary(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params) use (&$captured): array {
                if (str_contains($sql, 'REGEXP')) {
                    $captured = ['sql' => $sql, 'params' => $params];
                    return [[
                        'id' => 3,
                        'user_id' => 1,
                        'body' => 'Aguante el #metal',
                        'attachments' => null,
                        'is_hidden' => 0,
                        'created_at' => 1700000000,
                        'username' => 'Miguel92',
                        'avatar' => null,
                    ]];
                }
                return [];
            }
        );

        $rows = (new ShoutRepository($db))->byHashtag('#Metal', 20);

        self::assertStringContainsString('#metal', $captured['params']['pattern']);
        // Sin privilegios, los ocultos se filtran en la consulta.
        self::assertStringContainsString('s.is_hidden = 0', $captured['sql']);
        self::assertSame('/perfil/Miguel92', $rows[0]['profileUrl']);
        self::assertStringContainsString('/hashtag/metal', $rows[0]['textHtml']);
        self::assertSame(0, $rows[0]['reactionsCount']);
        self::assertFalse($rows[0]['canEdit']);
    }

    public function testToggleReactionInsertsWhenNotReacted(): void
    {
        $inserted = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static fn (string $sql, array $params = []): ?array => str_contains($sql, 'COUNT(*@shout_reactions')
                || str_contains($sql, 'COUNT(*) AS cnt FROM @shout_reactions')
                ? ['cnt' => 4]
                : null
        );
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$inserted): int {
                $inserted = ['table' => $table, 'data' => $data];
                return 11;
            }
        );

        $result = (new ShoutRepository($db))->toggleReaction(9, 7);

        self::assertTrue($result['reacted']);
        self::assertSame(4, $result['count']);
        self::assertSame('shout_reactions', $inserted['table']);
        self::assertSame(9, $inserted['data']['shout_id']);
    }

    public function testToggleReactionDeletesWhenAlreadyReacted(): void
    {
        $deleted = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static fn (string $sql, array $params = []): array => str_contains($sql, 'COUNT(*)')
                ? ['cnt' => 2]
                : ['id' => 5]
        );
        $db->method('delete')->willReturnCallback(
            static function (string $table, string $where, array $params = []) use (&$deleted): int {
                $deleted = ['table' => $table, 'where' => $where, 'params' => $params];
                return 1;
            }
        );

        $result = (new ShoutRepository($db))->toggleReaction(9, 7);

        self::assertFalse($result['reacted']);
        self::assertSame(2, $result['count']);
        self::assertSame('shout_reactions', $deleted['table']);
        self::assertSame(['sid' => 9, 'uid' => 7], $deleted['params']);
    }

    public function testInteractionCountsMergesReactionsCommentsAndViewerFlag(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturnCallback(
            static function (string $sql, array $params): array {
                if (str_contains($sql, '@shout_comments')) {
                    return [['shout_id' => 9, 'cnt' => 6]];
                }
                if (str_contains($sql, 'ic_viewer')) {
                    return [['shout_id' => 9]];
                }
                return [['shout_id' => 9, 'cnt' => 3]];
            }
        );

        $counts = (new ShoutRepository($db))->interactionCounts([9, 10], 7);

        self::assertSame(['reactions' => 3, 'reacted' => true, 'comments' => 6], $counts[9]);
        self::assertSame(['reactions' => 0, 'reacted' => false, 'comments' => 0], $counts[10]);
    }

    public function testReportShoutInsertsPendingReportWithShoutTargetType(): void
    {
        $inserted = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturnCallback(
            static fn (string $sql, array $params = []): array => str_contains($sql, 'report_target_types')
                ? ['id' => 5]
                : ['id' => 2]
        );
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$inserted): int {
                $inserted = ['table' => $table, 'data' => $data];
                return 21;
            }
        );

        self::assertSame(21, (new ShoutRepository($db))->reportShout(7, 9, 'spam', 'detalle'));

        self::assertSame('reports', $inserted['table']);
        self::assertSame(5, $inserted['data']['target_type_id']);
        self::assertSame(9, $inserted['data']['target_id']);
        self::assertSame('pending', $inserted['data']['status']);
    }

    public function testCreateSharingStoresSharedShoutId(): void
    {
        $captured = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$captured): int {
                $captured = $data;
                return 31;
            }
        );

        $id = (new ShoutRepository($db))->createSharing(7, '  Miren esto  ', 9);

        self::assertSame(31, $id);
        self::assertSame('Miren esto', $captured['body']);
        self::assertSame(9, $captured['shared_shout_id']);
        self::assertNull($captured['attachments']);
    }

    public function testFindShareByUserReturnsExistingIdOrNull(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetch')->willReturn(['id' => 31]);
        self::assertSame(31, (new ShoutRepository($db))->findShareByUser(7, 9));

        $db2 = $this->createMock(DatabaseInterface::class);
        $db2->method('fetch')->willReturn(null);
        self::assertNull((new ShoutRepository($db2))->findShareByUser(7, 9));
    }

    public function testSharedOriginalsMapsRowsWithTextHtmlAndAttachments(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('fetchAll')->willReturn([[
            'id' => 9,
            'user_id' => 1,
            'body' => 'Hola #metal',
            'attachments' => '[{"type":"image","url":"https://example.com/foto.jpg"}]',
            'is_hidden' => 0,
            'created_at' => 1700000000,
            'username' => 'Miguel92',
        ]]);

        $originals = (new ShoutRepository($db))->sharedOriginals([9]);

        self::assertSame('Miguel92', $originals[9]['username']);
        self::assertSame('/perfil/Miguel92', $originals[9]['profileUrl']);
        self::assertStringContainsString('/hashtag/metal', $originals[9]['textHtml']);
        self::assertSame('image', $originals[9]['attachments'][0]['type']);
        self::assertFalse($originals[9]['isHidden']);
        self::assertSame([], (new ShoutRepository($db))->sharedOriginals([]));
    }

    public function testEditHideDeleteWriteToShoutsTable(): void
    {
        $updates = [];
        $deleted = [];
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('update')->willReturnCallback(
            static function (string $table, array $data, string $where, array $whereParams = []) use (&$updates): int {
                $updates[] = ['table' => $table, 'data' => $data, 'params' => $whereParams];
                return 1;
            }
        );
        $db->method('delete')->willReturnCallback(
            static function (string $table, string $where, array $params = []) use (&$deleted): int {
                $deleted = ['table' => $table, 'params' => $params];
                return 1;
            }
        );

        $repo = new ShoutRepository($db);
        $repo->updateBody(9, '  Nuevo texto  ');
        $repo->setHidden(9, true);
        $repo->deleteShout(9);

        self::assertSame(['body' => 'Nuevo texto'], $updates[0]['data']);
        self::assertSame(['is_hidden' => 1], $updates[1]['data']);
        self::assertSame('shouts', $deleted['table']);
        self::assertSame(['id' => 9], $deleted['params']);
    }
}
