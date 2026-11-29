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
 * Database Interface
 */
interface DatabaseInterface
{
    public function connect(): void;
    public function disconnect(): void;
    public function query(string $sql, array $params = []): \PDOStatement;
    public function fetch(string $sql, array $params = []): ?array;
    public function fetchAll(string $sql, array $params = []): array;
    public function insert(string $table, array $data): int;
    public function update(string $table, array $data, string $where, array $whereParams = []): int;
    public function delete(string $table, string $where, array $params = []): int;
    public function count(string $table, string $where = '', array $params = []): int;
    public function begin(): void;
    public function commit(): void;
    public function rollback(): void;
    public function inTransaction(): bool;
    public function lastInsertId(): int;
    public function escape(string $value): string;
    public function prefix(): string;
    public function table(string $name): string;
    public function replacePrefix(string $sql): string;
}
