<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Entities
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Entities;

use App\Domain\Entity;

/**
 * Notification entity
 *
 * Unified system for activity feed + notifications received.
 * A single record serves both purposes:
 *   - "My activity" = from_user_id = me
 *   - "My notifications" = user_id = me
 */
final class Notification extends Entity
{
    public int $id = 0;
    public int $userId = 0;
    public ?int $fromUserId = null;
    public string $type = '';
    public ?string $targetType = null;
    public ?int $targetId = null;
    public ?array $data = null;
    public bool $isRead = false;
    public int $createdAt = 0;

    // From JOINs
    public ?string $fromUsername = null;
    public ?string $fromAvatar = null;
    public ?string $targetTitle = null;

    public function isUnread(): bool
    {
        return !$this->isRead;
    }

    /**
     * Get human-readable text for this notification.
     */
    public function getText(): string
    {
        $from = $this->fromUsername ?? 'Alguien';
        $extra = $this->data ?? [];
        $count = $extra['count'] ?? 1;

        $text = match ($this->type) {
            // Alias legacy (datos de prueba / versiones anteriores)
            'comment'              => "{$from} comentó tu post",
            'vote'                 => "{$from} votó tu post",
            'like'                 => "{$from} le gustó tu post",
            'follow'               => "{$from} te está siguiendo",

            // Posts
            'post_created'         => "{$from} publicó un post",
            'post_favorited'       => "{$from} guardó tu post en favoritos",
            'post_points'          => "{$from} dejó " . ($extra['points'] ?? '') . " puntos en tu post",
            'post_recommended'     => "{$from} te recomendó un post",
            'post_commented'       => $count > 1
                ? "{$from} y " . ($count - 1) . " más comentaron tu post"
                : "{$from} comentó tu post",
            'post_comment_voted'   => "{$from} votó tu comentario",
            'post_followed'        => "{$from} está siguiendo tu post",
            'post_shared'          => "{$from} compartió tu post",
            'post_comment_replied' => "{$from} respondió a tu comentario",
            'post_follow_comment'  => "{$from} comentó en un post que sigues",

            // Photos
            'photo_created'         => "{$from} subió una nueva foto",
            'photo_favorited'       => "{$from} guardó tu foto en favoritos",
            'photo_commented'       => "{$from} comentó tu foto",
            'photo_liked'           => "{$from} le gustó tu foto",
            'photo_followed'        => "{$from} está siguiendo tu foto",
            'photo_comment_replied' => "{$from} respondió a tu comentario en foto",

            // Moderación
            'report_created'        => "{$from} envió una nueva denuncia",

            // Follow
            'message_received' => "{$from} te envió un mensaje privado",
            'user_followed'   => "{$from} te está siguiendo",
            'user_unfollowed' => "{$from} dejó de seguirte",

            // Wall
            'wall_post'           => "{$from} publicó en tu muro",
            'wall_comment'        => "{$from} comentó en tu muro",
            'wall_comment_reply'  => "{$from} respondió a tu comentario en el muro",
            'wall_like'           => "{$from} le gustó tu publicación en el muro",

            // Medals
            'medal_received' => "Recibiste una medalla: " . ($extra['medal_name'] ?? ''),
            'medal_post'     => "Tu post recibió una medalla: " . ($extra['medal_name'] ?? ''),
            'medal_photo'    => "Tu foto recibió una medalla: " . ($extra['medal_name'] ?? ''),

            // System
            'system_announcement' => $extra['text'] ?? 'Anuncio del sistema',
            'system_warning'      => $extra['text'] ?? 'Tu cuenta tiene una advertencia',
            'system_rankup'       => "Subiste de rango: " . ($extra['rank_name'] ?? ''),

            // Las páginas instalables aportan su propio texto en data['text']
            // (o data['message']). El core no necesita conocer sus tipos.
            default => is_string($extra['text'] ?? null) ? $extra['text']
                : (is_string($extra['message'] ?? null) ? $extra['message']
                : ucwords(str_replace('_', ' ', $this->type))),
        };

        // Los productores guardan el título del post en data['target_title'].
        // Así el toast puede mostrar "comentó tu post «Título»" sin depender
        // de un JOIN extra en cada consulta en vivo.
        if (str_starts_with($this->type, 'post_') || str_starts_with($this->type, 'photo_')) {
            $title = $extra['target_title'] ?? null;
            if (is_string($title) && $title !== '') {
                $text .= ' «' . $title . '»';
            }
        }

        return $text;
    }

    /**
     * Get the URL this notification links to.
     */
    public function getUrl(): string
    {
        return match ($this->targetType) {
            'post'    => $this->postUrl(),
            'comment' => $this->postUrl(),
            'photo'   => '/fotos/' . ($this->targetId ?? ''),
            'report'  => '/admin/reports',
            'user'    => '/@' . ($this->data['username'] ?? ''),
            'message' => '/mensajes/' . ($this->data['conversation_id'] ?? ''),
            'wall'    => '/@' . ($this->data['username'] ?? '') . '/' . ($this->targetId ?? ''),
            default   => $this->extensionUrl(),
        };
    }

    /**
     * URL aportada por una página instalable. Solo se aceptan rutas relativas
     * internas para que `data` no pueda inyectar un esquema `javascript:` o un
     * protocol-relative que salga del sitio.
     */
    private function extensionUrl(): string
    {
        $url = $this->data['url'] ?? null;

        return is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//')
            ? $url
            : '/notifications';
    }

    /**
     * Fecha legible de la notificación. La plantilla /notifications la usa
     * igual que Post::getCreatedAtDate().
     */
    public function getCreatedAtDate(string $format = 'd/m/y H:i'): string
    {
        return date($format, $this->createdAt) . ($format === 'd/m/y H:i' ? ' hs' : '');
    }

    /**
     * URL de un post usando el slug guardado por el productor. Se mantiene el
     * ID como fallback para notificaciones antiguas que no lo tenían.
     */
    private function postUrl(): string
    {
        $slug = $this->data['target_slug'] ?? null;
        if (is_string($slug) && $slug !== '') {
            return '/posts/' . $slug;
        }

        return '/posts/' . ($this->targetId ?? '');
    }

    /**
     * Get the CSS icon class for this notification type.
     */
    public function getIconClass(): string
    {
        return match (true) {
            str_starts_with($this->type, 'post_comment')  => 'icon-message-circle',
            str_starts_with($this->type, 'post_follow')   => 'icon-eye',
            str_starts_with($this->type, 'post_favorit')  => 'icon-star',
            str_starts_with($this->type, 'post_points')   => 'icon-award',
            str_starts_with($this->type, 'post_recomme')  => 'icon-share',
            str_starts_with($this->type, 'post_shared')   => 'icon-share-2',
            str_starts_with($this->type, 'post_created')  => 'icon-file-text',
            str_starts_with($this->type, 'photo_created') => 'icon-camera',
            str_starts_with($this->type, 'photo_like')    => 'icon-heart',
            str_starts_with($this->type, 'photo_comment') => 'icon-message-circle',
            str_starts_with($this->type, 'photo_follow')  => 'icon-eye',
            str_starts_with($this->type, 'report_')       => 'icon-flag',
            str_starts_with($this->type, 'message_')    => 'icon-mail',
            str_starts_with($this->type, 'user_followed') => 'icon-user-plus',
            str_starts_with($this->type, 'user_unfollowed') => 'icon-user-minus',
            str_starts_with($this->type, 'wall_')         => 'icon-message-square',
            str_starts_with($this->type, 'medal_')        => 'icon-award',
            str_starts_with($this->type, 'system_')       => 'icon-bell',
            default => 'icon-bell',
        };
    }

    /**
     * Get the CSS color class for this notification type.
     */
    public function getColorClass(): string
    {
        return match (true) {
            str_starts_with($this->type, 'post_comment')  => 'text-blue',
            str_starts_with($this->type, 'post_follow')   => 'text-green',
            str_starts_with($this->type, 'post_favorit')  => 'text-yellow',
            str_starts_with($this->type, 'post_points')   => 'text-purple',
            str_starts_with($this->type, 'post_recomme')  => 'text-cyan',
            str_starts_with($this->type, 'post_created')  => 'text-blue',
            str_starts_with($this->type, 'photo_created') => 'text-pink',
            str_starts_with($this->type, 'photo_like')    => 'text-red',
            str_starts_with($this->type, 'report_')       => 'text-red',
            str_starts_with($this->type, 'message_')    => 'text-blue',
            str_starts_with($this->type, 'user_followed') => 'text-green',
            str_starts_with($this->type, 'user_unfollowed') => 'text-gray',
            str_starts_with($this->type, 'wall_like')     => 'text-red',
            str_starts_with($this->type, 'wall_')         => 'text-blue',
            str_starts_with($this->type, 'medal_')        => 'text-yellow',
            str_starts_with($this->type, 'system_')       => 'text-orange',
            default => 'text-gray',
        };
    }
}
