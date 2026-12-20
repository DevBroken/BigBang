<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Repository
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Repository;

use App\Database\DatabaseInterface;

/**
 * Acciones sobre el perfil de otro usuario: seguir, bloquear, mensajes y reportes.
 */
final class ProfileActionRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    // --- Seguir ---

    public function isFollowing(int $viewerId, int $targetId): bool
    {
        return $this->db->fetch(
            'SELECT id FROM @follows WHERE user_id = :uid AND target_id = :tid AND type = \'user\'',
            ['uid' => $viewerId, 'tid' => $targetId]
        ) !== null;
    }

    public function toggleFollow(int $viewerId, int $targetId): bool
    {
        if ($this->isFollowing($viewerId, $targetId)) {
            $this->db->delete(
                'follows',
                'user_id = :uid AND target_id = :tid AND type = \'user\'',
                ['uid' => $viewerId, 'tid' => $targetId]
            );
            return false;
        }

        $this->db->insert('follows', [
            'user_id' => $viewerId,
            'target_id' => $targetId,
            'type' => 'user',
            'created_at' => time(),
        ]);
        return true;
    }

    // --- Bloqueos ---

    public function isBlocking(int $blockerId, int $blockedId): bool
    {
        return $this->db->fetch(
            'SELECT id FROM @user_blocks WHERE blocker_id = :a AND blocked_id = :b',
            ['a' => $blockerId, 'b' => $blockedId]
        ) !== null;
    }

    public function hasBlockBetween(int $a, int $b): bool
    {
        return $this->db->fetch(
            'SELECT id FROM @user_blocks
             WHERE (blocker_id = :a1 AND blocked_id = :b1)
                OR (blocker_id = :b2 AND blocked_id = :a2)
             LIMIT 1',
            ['a1' => $a, 'b1' => $b, 'b2' => $b, 'a2' => $a]
        ) !== null;
    }

    public function toggleBlock(int $blockerId, int $blockedId): bool
    {
        if ($this->isBlocking($blockerId, $blockedId)) {
            $this->db->delete(
                'user_blocks',
                'blocker_id = :a AND blocked_id = :b',
                ['a' => $blockerId, 'b' => $blockedId]
            );
            return false;
        }

        // Bloquear también elimina el seguimiento en ambas direcciones.
        $this->db->delete(
            'follows',
            '(user_id = :a1 AND target_id = :b1 AND type = \'user\')
             OR (user_id = :b2 AND target_id = :a2 AND type = \'user\')',
            ['a1' => $blockerId, 'b1' => $blockedId, 'b2' => $blockedId, 'a2' => $blockerId]
        );

        $this->db->insert('user_blocks', [
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
            'created_at' => time(),
        ]);
        return true;
    }

    /**
     * Respeta privacy_messages del destinatario: everyone, followers o nobody.
     */
    public function canMessage(int $viewerId, int $targetId): bool
    {
        $row = $this->db->fetch(
            'SELECT privacy_messages FROM @member_config WHERE user_id = :uid LIMIT 1',
            ['uid' => $targetId]
        );
        $pref = $row['privacy_messages'] ?? 'everyone';

        if ($pref === 'nobody') {
            return false;
        }
        if ($pref === 'followers') {
            return $this->isFollowing($viewerId, $targetId);
        }

        return true;
    }

    /**
     * ¿Puede $viewerId publicar un shout en el muro de $ownerId?
     * Respeta privacy_wall del dueño: everyone, followers (quienes lo
     * siguen), following (a quienes el dueño sigue) o nobody. El propio
     * dueño siempre puede; los bloqueos cortan el permiso. Sin la columna
     * (sin migrar) se asume 'everyone', el default de la migración.
     */
    public function canPostOnWall(int $viewerId, int $ownerId): bool
    {
        if ($viewerId === $ownerId) {
            return true;
        }
        if ($viewerId <= 0 || $this->hasBlockBetween($viewerId, $ownerId)) {
            return false;
        }

        try {
            $row = $this->db->fetch(
                'SELECT privacy_wall FROM @member_config WHERE user_id = :uid LIMIT 1',
                ['uid' => $ownerId]
            );
        } catch (\Throwable) {
            return true;
        }
        $pref = $row['privacy_wall'] ?? 'everyone';

        return match ($pref) {
            'nobody' => false,
            'followers' => $this->isFollowing($viewerId, $ownerId),
            'following' => $this->isFollowing($ownerId, $viewerId),
            default => true,
        };
    }

    // --- Mensajes privados ---

    /**
     * Busca la conversación privada de dos participantes o la crea.
     */
    public function startConversation(int $viewerId, int $targetId): int
    {
        $row = $this->db->fetch(
            'SELECT c.id FROM @conversations c
             INNER JOIN @conversation_participants p1 ON p1.conversation_id = c.id AND p1.user_id = :u1
             INNER JOIN @conversation_participants p2 ON p2.conversation_id = c.id AND p2.user_id = :u2
             WHERE (SELECT COUNT(*) FROM @conversation_participants x WHERE x.conversation_id = c.id) = 2
             LIMIT 1',
            ['u1' => $viewerId, 'u2' => $targetId]
        );

        if ($row !== null) {
            return (int) $row['id'];
        }

        $conversationId = $this->db->insert('conversations', [
            'subject' => null,
            'last_message_at' => time(),
            'created_at' => time(),
        ]);

        foreach ([$viewerId, $targetId] as $userId) {
            $this->db->insert('conversation_participants', [
                'conversation_id' => $conversationId,
                'user_id' => $userId,
                'last_read_at' => null,
                'is_deleted' => 0,
            ]);
        }

        return $conversationId;
    }

    public function sendMessage(int $conversationId, int $userId, string $body): int
    {
        $id = $this->db->insert('messages', [
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'body' => $body,
            'is_deleted' => 0,
            'created_at' => time(),
        ]);

        $this->db->query(
            'UPDATE @conversations SET last_message_at = :now WHERE id = :cid',
            ['now' => time(), 'cid' => $conversationId]
        );

        return $id;
    }

    // --- Reportes ---

    /**
     * @return array<int, array{slug:string,name:string}>
     */
    public function getReportReasons(): array
    {
        return $this->db->fetchAll(
            'SELECT slug, name FROM @report_reasons WHERE is_active = 1 ORDER BY sort_order ASC'
        );
    }

    public function reportUser(int $reporterId, int $targetId, string $reasonSlug, string $description): bool
    {
        $targetType = $this->db->fetch(
            'SELECT id FROM @report_target_types WHERE slug = \'user\' LIMIT 1'
        );
        $reason = $this->db->fetch(
            'SELECT id FROM @report_reasons WHERE slug = :slug AND is_active = 1 LIMIT 1',
            ['slug' => $reasonSlug]
        );

        if ($targetType === null || $reason === null) {
            return false;
        }

        $this->db->insert('reports', [
            'reporter_id' => $reporterId,
            'target_type_id' => (int) $targetType['id'],
            'target_id' => $targetId,
            'reason_id' => (int) $reason['id'],
            'description' => $description !== '' ? $description : null,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
