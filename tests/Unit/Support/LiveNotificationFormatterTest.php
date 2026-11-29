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

    public function testNotificacionesDePaginasInstalables(): void
    {
        $n = $this->notification('page_custom_event', [
            'text' => 'Alguien creó un tema en «Cine»',
            'url' => '/mi-pagina/tema-1',
            'count' => 3,
        ]);
        $n->targetType = 'page';

        $payload = LiveNotificationFormatter::format($n);

        $this->assertSame('Alguien creó un tema en «Cine»', $payload['text']);
        $this->assertSame('/mi-pagina/tema-1', $payload['url']);
        $this->assertSame(3, $payload['count']);
        $this->assertSame('icon-bell', $payload['icon']);
    }

    public function testUrlDeExtensionSoloAceptaRutasInternas(): void
    {
        $externa = $this->notification('page_custom_event', ['url' => '//ejemplo.com']);
        $externa->targetType = 'page';
        $this->assertSame('/notifications', $externa->getUrl());

        $esquema = $this->notification('page_custom_event', ['url' => 'javascript:alert(1)']);
        $esquema->targetType = 'page';
        $this->assertSame('/notifications', $esquema->getUrl());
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
