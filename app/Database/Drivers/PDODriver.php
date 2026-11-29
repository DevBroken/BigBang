<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Drivers
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Database\Drivers;

use App\Database\DatabaseInterface;

/**
 * Generic PDO Database Driver
 */
final class PDODriver implements DatabaseInterface
{
    private ?\PDO $connection = null;
    private array $config;
    private string $prefix;
    private int $transactionLevel = 0;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->prefix = $config['prefix'] ?? '';
    }

    public function connect(): void
    {
        if ($this->connection !== null) {
            return;
        }

        $driver = $this->config['pdo_driver'] ?? 'pgsql';

        $dsn = match ($driver) {
            'pgsql' => sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $this->config['host'] ?? '127.0.0.1',
                $this->config['port'] ?? 5432,
                $this->config['database'] ?? ''
            ),
            'mysql' => sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $this->config['host'] ?? '127.0.0.1',
                $this->config['port'] ?? 3306,
                $this->config['database'] ?? '',
                $this->config['charset'] ?? 'utf8mb4'
            ),
            default => $this->config['dsn'] ?? throw new \RuntimeException("PDO driver '{$driver}' requires 'dsn' config"),
        };

        $options = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => $this->config['options']['emulate_prepares'] ?? false,
        ];

        try {
            $this->connection = new \PDO(
                $dsn,
                $this->config['username'] ?? null,
                $this->config['password'] ?? null,
                $options
            );
        } catch (\PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function disconnect(): void
    {
        $this->connection = null;
    }

    private function ensureConnection(): void
    {
        if ($this->connection === null) {
            $this->connect();
        }
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $this->ensureConnection();
        $sql = $this->replacePrefix($sql);
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = ':' . implode(', :', $columns);

        $sql = "INSERT INTO {$this->table($table)} (" . implode(', ', $columns) . ") VALUES ({$placeholders})";

        $this->query($sql, $data);
        return $this->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = [];
        $params = [];

        foreach ($data as $column => $value) {
            $set[] = "{$column} = :set_{$column}";
            $params["set_{$column}"] = $value;
        }

        $sql = "UPDATE {$this->table($table)} SET " . implode(', ', $set) . " WHERE {$where}";
        $params = array_merge($params, $whereParams);

        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        $sql = "DELETE FROM {$this->table($table)} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function count(string $table, string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table($table)}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        $result = $this->fetch($sql, $params);
        $value = reset($result);
        return (int) ($value ?? 0);
    }

    public function begin(): void
    {
        $this->ensureConnection();
        if ($this->transactionLevel === 0) {
            $this->connection->beginTransaction();
        }
        $this->transactionLevel++;
    }

    public function commit(): void
    {
        $this->ensureConnection();
        $this->transactionLevel--;
        if ($this->transactionLevel === 0 && $this->connection->inTransaction()) {
            $this->connection->commit();
        }
    }

    public function rollback(): void
    {
        $this->ensureConnection();
        if ($this->transactionLevel > 0) {
            $this->transactionLevel--;
            if ($this->transactionLevel === 0 && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
        }
    }

    public function inTransaction(): bool
    {
        $this->ensureConnection();
        return $this->transactionLevel > 0;
    }

    public function lastInsertId(): int
    {
        $this->ensureConnection();
        return (int) $this->connection->lastInsertId();
    }

    public function escape(string $value): string
    {
        $this->ensureConnection();
        return $this->connection->quote($value);
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function table(string $name): string
    {
        return $this->prefix . $name;
    }

    public function replacePrefix(string $sql): string
    {
        return preg_replace('/@(\w+)/', $this->prefix . '$1', $sql);
    }
}
