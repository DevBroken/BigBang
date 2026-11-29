<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Migrations
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Database\Migration;

/**
 * Migration: Create messages table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('conversations', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                subject         VARCHAR(255) NULL,
                last_message_at INT UNSIGNED NOT NULL,
                created_at      INT UNSIGNED NOT NULL,
                INDEX idx_conversations_last_message (last_message_at)
            SQL;
        });

        $this->createTable('conversation_participants', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                conversation_id BIGINT UNSIGNED NOT NULL,
                user_id         BIGINT UNSIGNED NOT NULL,
                last_read_at    INT UNSIGNED NULL,
                is_deleted      TINYINT(1) NOT NULL DEFAULT 0,
                UNIQUE KEY uk_participants_unique (conversation_id, user_id),
                INDEX idx_participants_user (user_id)
            SQL;
        });

        $this->createTable('messages', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                conversation_id BIGINT UNSIGNED NOT NULL,
                user_id         BIGINT UNSIGNED NOT NULL,
                body            TEXT NOT NULL,
                is_deleted      TINYINT(1) NOT NULL DEFAULT 0,
                created_at      INT UNSIGNED NOT NULL,
                INDEX idx_messages_conversation (conversation_id),
                INDEX idx_messages_user (user_id),
                INDEX idx_messages_created (created_at)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('conversation_participants')} ADD CONSTRAINT fk_participants_conversation FOREIGN KEY (conversation_id) REFERENCES {$this->table('conversations')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('conversation_participants')} ADD CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('messages')} ADD CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES {$this->table('conversations')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('messages')} ADD CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->dropTable('messages');
        $this->dropTable('conversation_participants');
        $this->dropTable('conversations');
    }
};
