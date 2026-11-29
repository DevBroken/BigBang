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
 * Ordena los submenús de /fotos cuando coexisten "Ir a foto" y los nuevos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $positions = [
            '/fotos/' => 1,
            '/fotos/subir' => 2,
            '/fotos/mias' => 3,
            '/fotos/favoritos' => 4,
        ];

        foreach ($positions as $url => $position) {
            $this->db->query(
                'UPDATE @menu_items SET visibility = :v, position = :p WHERE url = :u',
                ['v' => 'registered', 'p' => $position, 'u' => $url]
            );
        }
    }

    public function down(): void
    {
        // No hay un estado anterior confiable: el orden se recalcula desde
        // App\Support\DefaultMenu en cada instalación.
    }
};
