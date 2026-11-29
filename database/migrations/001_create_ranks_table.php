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
 * Migration: Create ranks table
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('ranks', function () {
            return <<<'SQL'
                id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug            VARCHAR(50) NOT NULL UNIQUE,
                name            VARCHAR(50) NOT NULL,
                min_points      INT UNSIGNED NOT NULL DEFAULT 0,
                min_days        INT UNSIGNED NOT NULL DEFAULT 0,
                min_posts       INT UNSIGNED NOT NULL DEFAULT 0,
                min_photos      INT UNSIGNED NOT NULL DEFAULT 0,
                min_comments    INT UNSIGNED NOT NULL DEFAULT 0,
                badge_icon      VARCHAR(100) NULL,
                badge_color     VARCHAR(7) NULL,
                sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                is_active       TINYINT(1) NOT NULL DEFAULT 1,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            SQL;
        });

        // Insert default ranks
        $ranks = [
            ['slug' => 'novato', 'name' => 'Novato', 'min_points' => 0, 'sort_order' => 1],
            ['slug' => 'iniciado', 'name' => 'Iniciado', 'min_points' => 50, 'sort_order' => 2],
            ['slug' => 'semi_nuevo', 'name' => 'Semi-Nuevo', 'min_points' => 150, 'sort_order' => 3],
            ['slug' => 'nuevo', 'name' => 'Nuevo', 'min_points' => 400, 'sort_order' => 4],
            ['slug' => 'regular', 'name' => 'Usuario Regular', 'min_points' => 800, 'sort_order' => 5],
            ['slug' => 'full_user', 'name' => 'Full User', 'min_points' => 1500, 'sort_order' => 6],
            ['slug' => 'great_user', 'name' => 'Great User', 'min_points' => 3000, 'sort_order' => 7],
            ['slug' => 'gold_user', 'name' => 'Gold User', 'min_points' => 6000, 'sort_order' => 8],
            ['slug' => 'platinum_user', 'name' => 'Platinum User', 'min_points' => 12000, 'sort_order' => 9],
            ['slug' => 'legendario', 'name' => 'Legendario', 'min_points' => 25000, 'sort_order' => 10],
            ['slug' => 'veterano', 'name' => 'Veterano', 'min_points' => 50000, 'min_days' => 365, 'sort_order' => 11],
        ];

        foreach ($ranks as $rank) {
            $this->db->insert('ranks', $rank);
        }
    }

    public function down(): void
    {
        $this->dropTable('ranks');
    }
};
