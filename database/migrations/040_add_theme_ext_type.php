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
 * Permite que los temes instalados desde el catálogo se registren en extensions.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = $this->table('extensions');
        $this->db->query("ALTER TABLE {$table} MODIFY COLUMN ext_type ENUM('mod', 'plugin', 'page', 'theme') NOT NULL");
    }

    public function down(): void
    {
        $table = $this->table('extensions');
        $this->db->query("DELETE FROM {$table} WHERE ext_type = 'theme'");
        $this->db->query("ALTER TABLE {$table} MODIFY COLUMN ext_type ENUM('mod', 'plugin', 'page') NOT NULL");
    }
};
