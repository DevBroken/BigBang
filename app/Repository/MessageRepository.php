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
 * Lectura de conversaciones y mensajes privados.
 */
final class MessageRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function isParticipant(int $conversationId, int $userId): bool
    {
        return $this->db->fetch(
            'SELECT id FROM @conversation_participants
             WHERE conversation_id = :cid AND user_id = :uid',
            ['cid' => $conversationId, 'uid' => $userId]
        ) !== null;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function getConversations(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT c.id AS conversation_id, c.subject, c.last_message_at,
                    other.id AS other_id, other.username AS other_username,
                    other.role AS other_role, mc.avatar AS other_avatar,
                    (SELECT m.body FROM @messages m
                      WHERE m.conversation_id = c.id AND m.is_deleted = 0
                      ORDER BY m.id DESC LIMIT 1) AS last_body,
                    (SELECT COUNT(*) FROM @messages m2
                      WHERE m2.conversation_id = c.id AND m2.user_id != :unread_uid
                        AND m2.is_deleted = 0
                        AND (cp.last_read_at IS NULL OR m2.created_at > cp.last_read_at)
                    ) AS unread_count,
                    (SELECT m4.user_id FROM @messages m4
                      WHERE m4.conversation_id = c.id AND m4.is_deleted = 0
                      ORDER BY m4.id DESC LIMIT 1) AS last_user_id,
                    (SELECT COUNT(*) FROM @messages m5
                      WHERE m5.conversation_id = c.id AND m5.user_id != :incoming_uid AND m5.is_deleted = 0
                    ) AS incoming_count,
                    (SELECT COUNT(*) FROM @messages m6
                      WHERE m6.conversation_id = c.id AND m6.user_id = :outgoing_uid AND m6.is_deleted = 0
                    ) AS outgoing_count
             FROM @conversation_participants cp
             INNER JOIN @conversations c ON c.id = cp.conversation_id
             INNER JOIN @conversation_participants op
                     ON op.conversation_id = c.id AND op.user_id != :other_uid
             INNER JOIN @members other ON other.id = op.user_id
             LEFT JOIN @member_config mc ON mc.user_id = other.id
             WHERE cp.user_id = :me
             ORDER BY c.last_message_at DESC',
            [
                'me' => $userId,
                'other_uid' => $userId,
                'unread_uid' => $userId,
                'incoming_uid' => $userId,
                'outgoing_uid' => $userId,
            ]
        );
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function getRecent(int $userId, int $limit = 10): array
    {
        $rows = $this->getConversations($userId);
        return array_slice($rows, 0, $limit);
    }

    public function countUnread(int $userId): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt
             FROM @messages m
             INNER JOIN @conversation_participants cp ON cp.conversation_id = m.conversation_id
             WHERE cp.user_id = :uid AND m.user_id != :uid2 AND m.is_deleted = 0
               AND (cp.last_read_at IS NULL OR m.created_at > cp.last_read_at)',
            ['uid' => $userId, 'uid2' => $userId]
        );

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function getMessages(int $conversationId, int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT m.id, m.body, m.user_id, m.created_at,
                    u.username, u.role, r.name AS rank_name, mc.avatar
             FROM @messages m
             INNER JOIN @members u ON u.id = m.user_id
             LEFT JOIN @ranks r ON r.id = u.rank_id
             LEFT JOIN @member_config mc ON mc.user_id = u.id
             WHERE m.conversation_id = :cid AND m.is_deleted = 0
             ORDER BY m.id ASC',
            ['cid' => $conversationId]
        );
    }

    /**
     * Mensajes nuevos de una conversación, para polling del hilo abierto.
     *
     * @return array<int, array<string,mixed>>
     */
    public function getSince(int $conversationId, int $afterId): array
    {
        return $this->db->fetchAll(
            'SELECT m.id, m.body, m.user_id, m.created_at, u.username, u.role
             FROM @messages m
             INNER JOIN @members u ON u.id = m.user_id
             WHERE m.conversation_id = :cid AND m.id > :after AND m.is_deleted = 0
             ORDER BY m.id ASC',
            ['cid' => $conversationId, 'after' => $afterId]
        );
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function getDrafts(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT d.id, d.conversation_id, d.recipient_id, d.body, d.updated_at,
                    u.username AS recipient_username
             FROM @message_drafts d
             LEFT JOIN @members u ON u.id = d.recipient_id
             WHERE d.user_id = :uid
             ORDER BY d.updated_at DESC',
            ['uid' => $userId]
        );
    }

    public function getDraft(int $id, int $userId): ?array
    {
        $row = $this->db->fetch(
            'SELECT id, conversation_id, recipient_id, body FROM @message_drafts
             WHERE id = :id AND user_id = :uid LIMIT 1',
            ['id' => $id, 'uid' => $userId]
        );

        return $row ?: null;
    }

    public function saveDraft(
        int $userId,
        string $body,
        ?int $conversationId = null,
        ?int $recipientId = null,
        ?int $draftId = null
    ): int {
        $now = time();
        $data = [
            'body' => $body,
            'conversation_id' => $conversationId,
            'recipient_id' => $recipientId,
            'updated_at' => $now,
        ];

        if ($draftId !== null && $this->getDraft($draftId, $userId) !== null) {
            $this->db->update('message_drafts', $data, 'id = :id', ['id' => $draftId]);
            return $draftId;
        }

        return $this->db->insert('message_drafts', $data + [
            'user_id' => $userId,
            'created_at' => $now,
        ]);
    }

    public function deleteDraft(int $id, int $userId): void
    {
        $this->db->delete('message_drafts', 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }

    /**
     * El otro participante con los datos que la vista de conversación usa
     * (subject/rol para «Sistema»/«Equipo»), no solo id y username.
     *
     * @return array{id:int,username:string,other_username:string,other_role:string,subject:string,conversation_id:int}|null
     */
    public function getOtherParticipant(int $conversationId, int $userId): ?array
    {
        $row = $this->db->fetch(
            'SELECT u.id, u.username, u.role AS other_role, c.subject
             FROM @conversation_participants cp
             INNER JOIN @members u ON u.id = cp.user_id
             LEFT JOIN @conversations c ON c.id = cp.conversation_id
             WHERE cp.conversation_id = :cid AND cp.user_id != :uid LIMIT 1',
            ['cid' => $conversationId, 'uid' => $userId]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'other_username' => (string) $row['username'],
            'other_role' => (string) ($row['other_role'] ?? ''),
            'subject' => (string) ($row['subject'] ?? ''),
            'conversation_id' => $conversationId,
        ];
    }

    public function markConversationRead(int $conversationId, int $userId): void
    {
        $this->db->query(
            'UPDATE @conversation_participants SET last_read_at = :now
             WHERE conversation_id = :cid AND user_id = :uid',
            ['now' => time(), 'cid' => $conversationId, 'uid' => $userId]
        );
    }

    public function markAllRead(int $userId): void
    {
        $this->db->query(
            'UPDATE @conversation_participants SET last_read_at = :now WHERE user_id = :uid',
            ['now' => time(), 'uid' => $userId]
        );
    }
}
