<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Core;

use App\Support\Logger;

/**
 * Ejecuta la migración de reversión (`migration/down.php`) de una extensión.
 *
 * Convención: las migraciones de extensiones son scripts PHP sueltos que usan
 * la facade DB (no clases `Migration`). Para revertir el esquema, el paquete
 * debe incluir `migration/down.php`. Si no existe, no hay nada que revertir y
 * la desinstalación continúa.
 *
 * La ejecución es **opt-in**: el controller solo la llama cuando el administrador
 * marcó la casilla de pérdida de datos, porque `down.php` puede borrar tablas
 * con contenido real.
 */
final class ExtensionDownMigration
{
    private const TYPES = [
        'page' => 'pages',
        'mod' => 'mods',
        'plugin' => 'plugins',
    ];

    public function __construct(private readonly ?Logger $logger = null)
    {
    }

    /**
     * @return array{ok:bool, executed:bool, error:?string}
     */
    public function run(string $type, string $slug): array
    {
        if (!isset(self::TYPES[$type])) {
            return $this->fail('Tipo de extensión no válido');
        }

        // El slug viene de la URL: no puede contener separadores ni "..".
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug) || str_contains($slug, '..')) {
            return $this->fail('Slug de extensión no válido');
        }

        $base = realpath(BASE_PATH . '/extends/' . self::TYPES[$type]);
        if ($base === false) {
            return $this->fail('Directorio de extensiones no encontrado');
        }

        $path = $base . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'migration' . DIRECTORY_SEPARATOR . 'down.php';
        $real = realpath($path);

        // Nunca ejecutar un archivo fuera del directorio de la extensión.
        if ($real === false || !is_file($real) || !str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
            return ['ok' => true, 'executed' => false, 'error' => null];
        }

        try {
            // Scope aislado: el script no debe ver variables del controller.
            (static function (string $file): void {
                require $file;
            })($real);

            $this->logger?->info('Extension down migration executed', [
                'type' => $type,
                'slug' => $slug,
            ]);

            return ['ok' => true, 'executed' => true, 'error' => null];
        } catch (\Throwable $e) {
            $this->logger?->error('Extension down migration failed', [
                'type' => $type,
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);

            return $this->fail('No se pudo revertir el esquema: ' . $e->getMessage());
        }
    }

    /**
     * @return array{ok:bool, executed:bool, error:?string}
     */
    private function fail(string $error): array
    {
        return ['ok' => false, 'executed' => false, 'error' => $error];
    }
}
