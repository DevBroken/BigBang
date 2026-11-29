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
 * La galería es solo para usuarios registrados.
 *
 * Corrige los menú items creados antes de que DefaultMenu definiera la
 * visibilidad; las rutas ya están protegidas con RequireSession.
 */
return new class extends Migration
{
    public function up(): void
    {
        $urls = ['/fotos', '/fotos/', '/fotos/subir', '/fotos/mias', '/fotos/favoritos'];

        foreach ($urls as $url) {
            $this->db->query(
                'UPDATE @menu_items SET visibility = :v WHERE url = :u',
                ['v' => 'registered', 'u' => $url]
            );
        }
    }

    public function down(): void
    {
        $this->db->query(
            "UPDATE @menu_items SET visibility = 'public' WHERE url IN ('/fotos', '/fotos/', '/fotos/subir', '/fotos/mias', '/fotos/favoritos')"
        );
    }
};
