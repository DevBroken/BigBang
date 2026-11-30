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
use App\Domain\Entities\Extension;

/**
 * Extension Repository
 */
final class ExtensionRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Extension
    {
        $row = $this->db->fetch(
            "SELECT * FROM @extensions WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug): ?Extension
    {
        $row = $this->db->fetch(
            "SELECT * FROM @extensions WHERE slug = :slug",
            ['slug' => $slug]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function getByType(string $type): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @extensions WHERE ext_type = :type ORDER BY name ASC",
            ['type' => $type]
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    public function getActive(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @extensions WHERE status = 'active' ORDER BY ext_type, name"
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    public function getAll(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @extensions ORDER BY ext_type, name"
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    public function create(Extension $extension): int
    {
        return $this->db->insert('extensions', [
            'ext_type' => $extension->extType,
            'slug' => $extension->slug,
            'name' => $extension->name,
            'description' => $extension->description,
            'version' => $extension->version,
            'author' => $extension->author,
            'status' => $extension->status,
            'config' => !empty($extension->config) ? json_encode($extension->config) : null,
        ]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->db->update(
            'extensions',
            ['status' => $status],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updateVersion(int $id, string $version): void
    {
        $this->db->update(
            'extensions',
            ['version' => $version],
            'id = :id',
            ['id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->delete('extensions', 'id = :id', ['id' => $id]);
    }

    public function registerHook(int $extensionId, string $hookName, string $callbackClass, string $callbackMethod, int $priority = 10, bool $isFilter = false): void
    {
        $this->db->insert('hooks_register', [
            'extension_id' => $extensionId,
            'hook_name' => $hookName,
            'callback_class' => $callbackClass,
            'callback_method' => $callbackMethod,
            'priority' => $priority,
            'is_filter' => $isFilter ? 1 : 0,
            'status' => 1,
        ]);
    }

    public function getHooksByName(string $hookName): array
    {
        return $this->db->fetchAll(
            "SELECT hr.*, e.slug, e.name AS ext_name, e.ext_type, e.status AS ext_status
             FROM @hooks_register hr
             JOIN @extensions e ON e.id = hr.extension_id
             WHERE hr.hook_name = :hook AND hr.status = 1 AND e.status = 'active'
             ORDER BY hr.priority ASC",
            ['hook' => $hookName]
        );
    }

    public function getHooksByExtension(int $extensionId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM @hooks_register WHERE extension_id = :eid AND status = 1 ORDER BY hook_name, priority",
            ['eid' => $extensionId]
        );
    }

    /**
     * Reemplaza los hooks de una extensión por los declarados en su manifiesto.
     *
     * Se usa al instalar (o reinstalar) un mod para que sus hooks queden
     * registrados en la base y el mod funcione sin tocar código a mano.
     *
     * @param array<int, array<string, mixed>> $hooks
     */
    public function syncHooks(int $extensionId, array $hooks): void
    {
        $this->deleteHooks($extensionId);

        foreach ($hooks as $hook) {
            $hookName = trim((string) ($hook['hook'] ?? ''));
            $class = trim((string) ($hook['class'] ?? ''));
            $method = trim((string) ($hook['method'] ?? ''));

            if ($hookName === '' || $class === '' || $method === '') {
                continue;
            }

            $this->registerHook(
                $extensionId,
                $hookName,
                $class,
                $method,
                (int) ($hook['priority'] ?? 10),
                (bool) ($hook['is_filter'] ?? false)
            );
        }
    }

    /**
     * Borra todos los hooks registrados de una extensión.
     */
    public function deleteHooks(int $extensionId): void
    {
        $this->db->delete('hooks_register', 'extension_id = :eid', ['eid' => $extensionId]);
    }

    private function hydrate(array $row): Extension
    {
        $extension = new Extension();
        $extension->id = (int) $row['id'];
        $extension->extType = $row['ext_type'];
        $extension->slug = $row['slug'];
        $extension->name = $row['name'];
        $extension->description = $row['description'] ?? '';
        $extension->version = $row['version'];
        $extension->author = $row['author'] ?? '';
        $extension->status = $row['status'];
        $extension->installedAt = $row['installed_at'];
        $extension->updatedAt = $row['updated_at'];

        if (!empty($row['config'])) {
            $decoded = json_decode($row['config'], true);
            $extension->config = is_array($decoded) ? $decoded : [];
        }

        return $extension;
    }
}
