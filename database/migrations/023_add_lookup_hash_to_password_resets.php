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
 * Migration: add a lookup hash to password_resets so tokens can be queried
 * directly instead of comparing against the newest row in the whole table.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = $this->table('password_resets');

        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = \'lookup_hash\'',
            ['t' => $table]
        );
        if ((int) ($row['cnt'] ?? 0) === 0) {
            $this->db->query("ALTER TABLE {$table} ADD COLUMN lookup_hash VARCHAR(64) NULL AFTER token");
        }

        $idx = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = \'idx_password_resets_lookup\'',
            ['t' => $table]
        );
        if ((int) ($idx['cnt'] ?? 0) === 0) {
            $this->db->query("CREATE INDEX idx_password_resets_lookup ON {$table} (lookup_hash)");
        }
    }

    public function down(): void
    {
        $this->db->query(
            "DROP INDEX idx_password_resets_lookup ON {$this->table('password_resets')}"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('password_resets')} DROP COLUMN lookup_hash"
        );
    }
};
