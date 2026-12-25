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
 * Permiso granular `admin.photos` para la gestión de fotos en el panel,
 * equivalente a `admin.posts` (moderador y administrador).
 */
return new class extends Migration
{
    public function up(): void
    {
        $roles = $this->db->fetchAll(
            "SELECT id FROM {$this->table('roles')} WHERE level >= 2"
        );

        foreach ($roles as $role) {
            $existing = $this->db->fetch(
                "SELECT id FROM {$this->table('role_permissions')} WHERE role_id = :role_id AND permission = 'admin.photos' LIMIT 1",
                ['role_id' => $role['id']]
            );
            if ($existing === null) {
                $this->db->insert('role_permissions', [
                    'role_id' => $role['id'],
                    'permission' => 'admin.photos',
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->db->query(
            "DELETE FROM {$this->table('role_permissions')} WHERE permission = 'admin.photos'"
        );
    }
};
