<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Database;

/**
 * Abstract Migration class
 */
abstract class Migration
{
    protected DatabaseInterface $db;

    /**
     * Set the database connection (called by the migration runner)
     */
    public function setDatabase(DatabaseInterface $db): void
    {
        $this->db = $db;
    }

    abstract public function up(): void;
    abstract public function down(): void;

    protected function table(string $name): string
    {
        return $this->db->table($name);
    }

    protected function createTable(string $name, callable $callback): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table($name)} (";
        $sql .= $callback();
        $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $this->db->query($sql);
    }

    protected function dropTable(string $name): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table($name)}");
    }

    protected function addColumn(string $table, string $column, string $type): void
    {
        $this->db->query("ALTER TABLE {$this->table($table)} ADD COLUMN {$column} {$type}");
    }

    protected function dropColumn(string $table, string $column): void
    {
        $this->db->query("ALTER TABLE {$this->table($table)} DROP COLUMN {$column}");
    }

    protected function addIndex(string $table, string $column, string $type = 'INDEX'): void
    {
        $indexName = "idx_{$table}_{$column}";
        $this->db->query("CREATE {$type} {$indexName} ON {$this->table($table)} ({$column})");
    }

    protected function dropIndex(string $table, string $column): void
    {
        $indexName = "idx_{$table}_{$column}";
        $this->db->query("DROP INDEX IF EXISTS {$indexName}");
    }

    /**
     * Idempotencia: permite re-ejecutar migraciones cuyo ALTER ya se aplicó a
     * mano en phpMyAdmin pero no quedó registrado en la tabla `migrations`.
     */
    protected function columnExists(string $table, string $column): bool
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c',
            ['t' => $this->table($table), 'c' => $column]
        );

        return (int) ($row['cnt'] ?? 0) > 0;
    }

    protected function indexExists(string $table, string $index): bool
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = :i',
            ['t' => $this->table($table), 'i' => $index]
        );

        return (int) ($row['cnt'] ?? 0) > 0;
    }
}
