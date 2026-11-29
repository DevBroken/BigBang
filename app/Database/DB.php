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

use Psr\Container\ContainerInterface;

/**
 * Database Facade - Static proxy to DatabaseInterface
 *
 * Usage:
 *   DB::fetch("SELECT * FROM users WHERE id = :id", ['id' => 1]);
 *   DB::insert('users', ['name' => 'John']);
 *   DB::update('users', ['name' => 'Jane'], 'id = :id', ['id' => 1]);
 *   DB::delete('users', 'id = :id', ['id' => 1]);
 */
final class DB
{
    private static ?DatabaseInterface $instance = null;
    private static ?ContainerInterface $container = null;

    private function __construct() {}

    /**
     * Set the container for dependency resolution
     */
    public static function setContainer(ContainerInterface $container): void
    {
        self::$container = $container;
    }

    private static function db(): DatabaseInterface
    {
        if (self::$instance === null) {
            if (self::$container === null) {
                throw new \RuntimeException('Container not set. Call DB::setContainer() first.');
            }
            self::$instance = self::$container->get(DatabaseInterface::class);
        }
        return self::$instance;
    }

    /**
     * Get the underlying database instance
     */
    public static function getConnection(): DatabaseInterface
    {
        return self::db();
    }

    /**
     * Execute a query and fetch a single row
     */
    public static function fetch(string $sql, array $params = []): ?array
    {
        return self::db()->fetch($sql, $params);
    }

    /**
     * Execute a query and fetch all rows
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::db()->fetchAll($sql, $params);
    }

    /**
     * Execute a query and return a single value
     */
    public static function value(string $sql, array $params = []): mixed
    {
        $row = self::db()->fetch($sql, $params);
        return $row ? reset($row) : null;
    }

    /**
     * Execute a query and return a column of values
     */
    public static function column(string $sql, array $params = []): array
    {
        $results = self::db()->fetchAll($sql, $params);
        return array_column($results, array_key_first($results[0] ?? []));
    }

    /**
     * Check if a row exists
     */
    public static function exists(string $sql, array $params = []): bool
    {
        return self::db()->fetch($sql, $params) !== null;
    }

    /**
     * Execute a query (INSERT, UPDATE, DELETE, etc.)
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        return self::db()->query($sql, $params);
    }

    /**
     * Insert a row and return the new ID
     */
    public static function insert(string $table, array $data): int
    {
        return self::db()->insert($table, $data);
    }

    /**
     * Update rows and return affected count
     */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        return self::db()->update($table, $data, $where, $whereParams);
    }

    /**
     * Delete rows and return affected count
     */
    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::db()->delete($table, $where, $params);
    }

    /**
     * Count rows in a table
     */
    public static function count(string $table, string $where = '', array $params = []): int
    {
        return self::db()->count($table, $where, $params);
    }

    /**
     * Increment a column value
     */
    public static function increment(string $table, string $column, string $where, array $params = []): int
    {
        $sql = "UPDATE " . self::db()->table($table) . " SET {$column} = {$column} + 1 WHERE {$where}";
        return self::db()->query($sql, $params)->rowCount();
    }

    /**
     * Decrement a column value (minimum 0)
     */
    public static function decrement(string $table, string $column, string $where, array $params = []): int
    {
        $sql = "UPDATE " . self::db()->table($table) . " SET {$column} = GREATEST({$column} - 1, 0) WHERE {$where}";
        return self::db()->query($sql, $params)->rowCount();
    }

    /**
     * Begin a transaction
     */
    public static function begin(): void
    {
        self::db()->begin();
    }

    /**
     * Commit a transaction
     */
    public static function commit(): void
    {
        self::db()->commit();
    }

    /**
     * Rollback a transaction
     */
    public static function rollback(): void
    {
        self::db()->rollback();
    }

    /**
     * Check if in transaction
     */
    public static function inTransaction(): bool
    {
        return self::db()->inTransaction();
    }

    /**
     * Get the last insert ID
     */
    public static function lastInsertId(): int
    {
        return self::db()->lastInsertId();
    }

    /**
     * Get the table prefix
     */
    public static function prefix(): string
    {
        return self::db()->prefix();
    }

    /**
     * Get the full table name with prefix
     */
    public static function table(string $name): string
    {
        return self::db()->table($name);
    }

    /**
     * Execute raw SQL (use with caution)
     */
    public static function raw(string $sql, array $params = []): \PDOStatement
    {
        return self::db()->query($sql, $params);
    }

    /**
     * Replace @tablename placeholders with prefixed table names
     */
    public static function prepare(string $sql): string
    {
        return self::db()->replacePrefix($sql);
    }
}
