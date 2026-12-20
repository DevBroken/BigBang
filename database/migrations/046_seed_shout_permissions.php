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
 * Permisos granulares de shouts: `shout.edit_own` y `shout.delete_own`.
 * Se otorgan a todos los roles existentes para no cambiar el
 * comportamiento actual (el autor podía editar/borrar sus shouts);
 * desde el panel de Roles se pueden quitar por rol.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roles = $this->db->fetchAll('SELECT id FROM @roles');
        foreach ($roles as $role) {
            foreach (['shout.edit_own', 'shout.delete_own'] as $permission) {
                $exists = $this->db->fetch(
                    'SELECT id FROM @role_permissions WHERE role_id = :role_id AND permission = :permission LIMIT 1',
                    ['role_id' => $role['id'], 'permission' => $permission]
                );
                if ($exists === null) {
                    $this->db->insert('role_permissions', [
                        'role_id' => $role['id'],
                        'permission' => $permission,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $this->db->delete(
            'role_permissions',
            "permission IN ('shout.edit_own', 'shout.delete_own')"
        );
    }
};
