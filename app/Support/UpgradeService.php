<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

use App\Database\DatabaseInterface;

/**
 * Operaciones de upgrade en hosting sin SSH.
 *
 * Todo lo que hace es explícito: aplicar migraciones pendientes o reiniciar
 * los datos conservando el primer usuario. Nunca borra usuarios sin backup.
 */
final class UpgradeService
{
    private const SEED_MIGRATIONS = [
        '001_create_ranks_table',
        '013_create_settings_table',
        '015_create_security_events_table',
        '017_create_reports_table',
        '018_create_roles',
        '019_create_menu_items_table',
    ];

    /**
     * @return string[] Nombres de migraciones pendientes.
     */
    public function pending(DatabaseInterface $db): array
    {
        $prefix = $db->prefix();
        $db->query("CREATE TABLE IF NOT EXISTS {$prefix}migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT UNSIGNED NOT NULL DEFAULT 1,
            executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $executed = array_column(
            $db->fetchAll("SELECT migration FROM {$prefix}migrations"),
            'migration'
        );

        $files = glob(BASE_PATH . '/database/migrations/*.php') ?: [];
        sort($files);
        $pending = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (!in_array($name, $executed, true)) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    /**
     * @return string[] Migraciones aplicadas en esta ejecución.
     */
    public function runPending(DatabaseInterface $db): array
    {
        $done = [];
        $prefix = $db->prefix();

        foreach ($this->pending($db) as $name) {
            $file = BASE_PATH . '/database/migrations/' . $name . '.php';
            $migration = require $file;
            if (!$migration instanceof \App\Database\Migration) {
                continue;
            }

            $migration->setDatabase($db);
            $db->begin();
            try {
                $migration->up();
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                throw new \RuntimeException("Fallo en {$name}: " . $e->getMessage(), 0, $e);
            }

            try {
                $db->insert('migrations', ['migration' => $name, 'batch' => 1]);
            } catch (\Throwable $e) {
                // Ya estaba registrada: no es un error.
            }
            $done[] = $name;
        }

        return $done;
    }

    /**
     * Volcado SQL sencillo de todas las tablas, antes de cualquier borrado.
     */
    public function createBackup(DatabaseInterface $db, string $path): string
    {
        $tables = $db->fetchAll('SHOW TABLES');
        $lines = ['-- BigBang upgrade backup ' . date('Y-m-d H:i:s'), 'SET FOREIGN_KEY_CHECKS=0;'];

        foreach ($tables as $row) {
            $table = (string) array_values($row)[0];
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
            foreach ($db->fetchAll("SELECT * FROM `{$table}`") as $r) {
                $cols = [];
                $vals = [];
                foreach ($r as $k => $v) {
                    $cols[] = '`' . str_replace('`', '``', (string) $k) . '`';
                    $vals[] = $v === null ? 'NULL' : $db->escape((string) $v);
                }
                $lines[] = 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ');';
            }
        }
        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, implode("\n", $lines));

        return $path;
    }

    /**
     * Reinicia los datos conservando solo el primer usuario.
     */
    public function resetKeepFirstUser(DatabaseInterface $db): array
    {
        $row = $db->fetch('SELECT id FROM @members ORDER BY id ASC LIMIT 1');
        if ($row === null) {
            throw new \RuntimeException('No hay usuarios para conservar.');
        }
        $keepId = (int) $row['id'];

        $tables = [
            'posts', 'comments', 'votes', 'favorites', 'follows', 'notifications',
            'conversations', 'conversation_participants', 'messages', 'sessions',
            'password_resets', 'remember_tokens', 'login_attempts', 'rate_limits',
            'security_events', 'reports', 'extensions', 'hooks_register',
            'menu_items', 'categories', 'community_topic_follows',
            'community_replies', 'community_posts', 'community_members',
            'community_subcategories', 'community_categories', 'communities',
            'message_drafts', 'user_blocks',
            'ranks', 'roles', 'role_permissions', 'settings',
            'security_event_types', 'report_target_types', 'report_reasons',
        ];

        // Estas tablas se DROP+recrean con su migración correspondiente para
        // que vuelvan a crear sus FKs y sus datos por defecto.
        $seedTables = [
            'ranks', 'settings', 'security_events', 'security_event_types',
            'reports', 'report_target_types', 'report_reasons',
            'roles', 'role_permissions', 'menu_items',
        ];

        // Las FKs impiden truncar tablas referenciadas.
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($seedTables as $table) {
                try {
                    $db->query('DROP TABLE IF EXISTS ' . $db->table($table));
                } catch (\Throwable $e) {
                    // No existía todavía: la migración la creará.
                }
            }
            foreach ($tables as $table) {
                try {
                    $db->query('TRUNCATE TABLE ' . $db->table($table));
                } catch (\Throwable $e) {
                    // La tabla puede no existir todavía: se ignora.
                }
            }
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS=1');
        }

        // Conservar solo el primer usuario como administrador activo.
        $db->query('DELETE FROM ' . $db->table('members') . ' WHERE id != :id', ['id' => $keepId]);
        $db->update('members', [
            'role' => 'admin',
            'is_active' => 1,
            'is_banned' => 0,
            'points' => 0,
            'posts_count' => 0,
            'comments_count' => 0,
        ], 'id = :id', ['id' => $keepId]);

        // Repoblar tablas de configuración con los valores por defecto de las
        // migraciones originales, sin volver a ejecutar CREATE TABLE.
        foreach (self::SEED_MIGRATIONS as $name) {
            $file = BASE_PATH . '/database/migrations/' . $name . '.php';
            if (!is_file($file)) {
                continue;
            }
            $migration = require $file;
            if ($migration instanceof \App\Database\Migration) {
                $migration->setDatabase($db);
                $migration->up();
            }
        }

        // Categorías base (antes venían del seed de prueba).
        foreach ([
            ['Tecnología', 'tecnologia', '#0A84FF', 1],
            ['Gaming', 'gaming', '#FF375F', 2],
            ['Ciencia', 'ciencia', '#30D158', 3],
            ['Arte y Diseño', 'arte-y-diseno', '#BF5AF2', 4],
            ['Programación', 'programacion', '#FF9F0A', 5],
        ] as [$name, $slug, $color, $order]) {
            $db->insert('categories', [
                'name' => $name,
                'slug' => $slug,
                'color' => $color,
                'sort_order' => $order,
                'is_active' => 1,
            ]);
        }

        return ['kept_user_id' => $keepId, 'truncated' => count($tables)];
    }
}
