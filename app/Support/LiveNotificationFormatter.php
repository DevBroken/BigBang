<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

use App\Domain\Entities\Notification;

/**
 * Convierte una Notification en el payload usado por el canal en vivo.
 *
 * Un mismo formateador para SSE y polling evita que los dos caminos pinten
 * textos distintos. Todo lo que llega al navegador se trata como texto plano:
 * el JS usa textContent, nunca innerHTML.
 */
final class LiveNotificationFormatter
{
    /**
     * @return array{
     *     id:int, type:string, sender:string, avatar:?string, text:string,
     *     url:string, icon:string, count:int, created_at:int, time:string, read:bool
     * }
     */
    public static function format(Notification $n): array
    {
        $data = $n->data ?? [];

        return [
            'id' => $n->id,
            'type' => $n->type,
            'sender' => $n->fromUsername ?? 'Alguien',
            'avatar' => isset($data['avatar']) && is_string($data['avatar']) ? $data['avatar'] : null,
            'text' => $n->getText(),
            'url' => $n->getUrl(),
            'icon' => $n->getIconClass(),
            'count' => max(1, (int) ($data['count'] ?? 1)),
            'created_at' => $n->createdAt,
            'time' => self::relativeTime($n->createdAt),
            'read' => $n->isRead,
        ];
    }

    public static function relativeTime(int $timestamp): string
    {
        $diff = max(0, time() - $timestamp);

        return match (true) {
            $diff < 10    => 'hace instantes',
            $diff < 60    => 'hace unos segundos',
            $diff < 3600  => 'hace ' . intdiv($diff, 60) . ' minuto' . (intdiv($diff, 60) === 1 ? '' : 's'),
            $diff < 86400 => 'hace ' . intdiv($diff, 3600) . ' hora' . (intdiv($diff, 3600) === 1 ? '' : 's'),
            default       => 'hace ' . intdiv($diff, 86400) . ' día' . (intdiv($diff, 86400) === 1 ? '' : 's'),
        };
    }
}
