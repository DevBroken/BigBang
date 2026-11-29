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

use App\Domain\Entities\Notification;
use App\Support\LiveNotificationFormatter;
use PHPUnit\Framework\TestCase;

final class LiveNotificationFormatterTest extends TestCase
{
    private function notification(string $type, array $data = [], int $age = 0): Notification
    {
        $n = new Notification();
        $n->id = 42;
        $n->userId = 7;
        $n->fromUserId = 3;
        $n->type = $type;
        $n->targetType = 'post';
        $n->targetId = 12;
        $n->data = $data;
        $n->fromUsername = 'Usuario3';
        $n->createdAt = time() - $age;

        return $n;
    }

    public function testIncluyeTituloDelPost(): void
    {
        $n = $this->notification('post_commented', ['target_title' => 'La pura infinita']);

        $this->assertSame(
            'Usuario3 comentó tu post «La pura infinita»',
            $n->getText()
        );

        $n->data['target_slug'] = 'la-pura-infinita';
        $this->assertSame('/posts/la-pura-infinita', $n->getUrl());
    }

    public function testAgrupacionSeReflejaEnElTexto(): void
    {
        $n = $this->notification('post_commented', [
            'target_title' => 'Nocturne',
            'count' => 3,
        ]);

        $this->assertSame(
            'Usuario3 y 2 más comentaron tu post «Nocturne»',
            $n->getText()
        );
    }

    public function testFormatoParaCliente(): void
    {
        $payload = LiveNotificationFormatter::format($this->notification(
            'user_followed',
            ['count' => 1],
            20
        ));

        $this->assertSame(42, $payload['id']);
        $this->assertSame('user_followed', $payload['type']);
        $this->assertSame('Usuario3', $payload['sender']);
        $this->assertSame('Usuario3 te está siguiendo', $payload['text']);
        $this->assertSame('hace unos segundos', $payload['time']);
        $this->assertSame(1, $payload['count']);
        $this->assertArrayHasKey('url', $payload);
        $this->assertArrayHasKey('icon', $payload);
    }

    public function testNotificacionesDeComunidades(): void
    {
        $n = $this->notification('community_topic_replied', [
            'community' => 'Cine',
            'community_slug' => 'cine',
            'topic' => 'Mejor película del 2025',
            'topic_slug' => 'mejor-pelicula-del-2025',
            'count' => 3,
        ]);
        $n->targetType = 'community_topic';

        $this->assertSame(
            'Usuario3 y 2 más respondieron a tu tema «Mejor película del 2025»',
            $n->getText()
        );
        $this->assertSame(
            '/comunidades/cine/mejor-pelicula-del-2025',
            $n->getUrl()
        );

        $joined = $this->notification('community_joined', [
            'community' => 'Cine',
            'community_slug' => 'cine',
        ]);
        $joined->targetType = 'community';
        $this->assertSame('Usuario3 se unió a tu comunidad «Cine»', $joined->getText());
        $this->assertSame('/comunidades/cine', $joined->getUrl());
    }

    public function testTiempoRelativo(): void
    {
        $now = time();
        $this->assertSame('hace instantes', LiveNotificationFormatter::relativeTime($now));
        $this->assertSame('hace unos segundos', LiveNotificationFormatter::relativeTime($now - 30));
        $this->assertStringStartsWith('hace 1 minuto', LiveNotificationFormatter::relativeTime($now - 90));
        $this->assertStringStartsWith('hace 2 horas', LiveNotificationFormatter::relativeTime($now - 7200));
        $this->assertStringStartsWith('hace 1 día', LiveNotificationFormatter::relativeTime($now - 90000));
    }
}
