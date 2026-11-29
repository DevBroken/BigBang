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
 * Migration: Add settings fields to member_config (privacy, 2FA)
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = $this->table('member_config');
        $add = [];

        $columns = [
            'privacy_profile' => "ENUM('public','followers','private') NOT NULL DEFAULT 'public'",
            'privacy_posts' => "ENUM('public','followers','private') NOT NULL DEFAULT 'public'",
            'privacy_comments' => "ENUM('public','followers','private') NOT NULL DEFAULT 'public'",
            'two_factor_enabled' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'two_factor_secret' => 'VARCHAR(255) NULL',
            'two_factor_backup_codes' => 'TEXT NULL',
        ];

        foreach ($columns as $name => $definition) {
            $row = $this->db->fetch(
                'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c',
                ['t' => $table, 'c' => $name]
            );
            if ((int) ($row['cnt'] ?? 0) === 0) {
                $add[] = "ADD COLUMN {$name} {$definition}";
            }
        }

        if ($add !== []) {
            $this->db->query("ALTER TABLE {$table} " . implode(', ', $add));
        }
    }

    public function down(): void
    {
        $table = $this->table('member_config');

        $this->db->query(
            "ALTER TABLE {$table}
             DROP COLUMN privacy_profile,
             DROP COLUMN privacy_posts,
             DROP COLUMN privacy_comments,
             DROP COLUMN two_factor_enabled,
             DROP COLUMN two_factor_secret,
             DROP COLUMN two_factor_backup_codes"
        );
    }
};
