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
 * Settings Repository
 */
final class SettingsRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function get(string $group, string $key): ?string
    {
        $row = $this->db->fetch(
            "SELECT value FROM @settings WHERE `group` = :grp AND `key` = :k",
            ['grp' => $group, 'k' => $key]
        );
        return $row ? $row['value'] : null;
    }

    public function getGroup(string $group): array
    {
        $rows = $this->db->fetchAll(
            "SELECT `key`, value, type FROM @settings WHERE `group` = :grp ORDER BY id ASC",
            ['grp' => $group]
        );

        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $this->castValue($row['value'], $row['type']);
        }
        return $result;
    }

    public function getAll(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT `group`, `key`, value, type FROM @settings ORDER BY `group`, id ASC"
        );

        $result = [];
        foreach ($rows as $row) {
            $result[$row['group']][$row['key']] = $this->castValue($row['value'], $row['type']);
        }
        return $result;
    }

    /**
     * Guarda un valor en settings.
     *
     * @param string|null $type Tipo del valor ('string', 'json', 'integer', ...).
     *                          Si es null, el tipo de una fila existente no se toca.
     */
    public function set(string $group, string $key, string $value, ?string $type = null): void
    {
        $existing = $this->db->fetch(
            "SELECT id FROM @settings WHERE `group` = :grp AND `key` = :k",
            ['grp' => $group, 'k' => $key]
        );

        $data = ['value' => $value];

        if ($type !== null) {
            $data['type'] = $type;
        }

        if ($existing) {
            $this->db->update('settings', $data, '`group` = :grp AND `key` = :k', ['grp' => $group, 'k' => $key]);
        } else {
            $this->db->insert('settings', [
                'group' => $group,
                'key' => $key,
                'value' => $value,
                'type' => $type ?? 'string',
            ]);
        }
    }

    public function setGroup(string $group, array $data): void
    {
        foreach ($data as $key => $value) {
            $this->set($group, $key, is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }
    }

    private function castValue(string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => $value === '1',
            'integer' => (int) $value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
