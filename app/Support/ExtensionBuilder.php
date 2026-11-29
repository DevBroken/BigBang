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

/**
 * Crea extensiones (mod, plugin o page) y genera sus ZIP desde el panel.
 */
final class ExtensionBuilder
{
    /** @var array<string, string> */
    public const TYPES = [
        'mod' => 'mods',
        'plugin' => 'plugins',
        'page' => 'pages',
    ];

    private string $base;

    public function __construct(?string $base = null)
    {
        $this->base = $base ?? BASE_PATH;
    }

    public function hasZip(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    /**
     * @param array<string, mixed> $options author, description, hook, menu, migration, force
     * @return array{ok:bool,error:?string,path?:string,files?:string[]}
     */
    public function create(string $type, string $slug, string $name, array $options = []): array
    {
        if (!isset(self::TYPES[$type])) {
            return $this->fail('Tipo de extensión inválido.');
        }

        $slug = strtolower(trim($slug));
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $slug) !== 1) {
            return $this->fail('El slug debe tener entre 2 y 61 caracteres: letras minúsculas, números y guiones.');
        }

        $name = trim($name);
        if ($name === '') {
            return $this->fail('El nombre es obligatorio.');
        }

        $dir = $this->base . '/extends/' . self::TYPES[$type] . '/' . $slug;
        if (is_dir($dir) && ($options['force'] ?? false) !== true) {
            return $this->fail('Ya existe una extensión con ese slug.');
        }
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return $this->fail('No se pudo crear la carpeta de la extensión.');
        }

        $author = trim((string) ($options['author'] ?? 'DevBroken'));
        $description = trim((string) ($options['description'] ?? "Extensión {$type} creada desde el panel de BigBang."));
        $hook = trim((string) ($options['hook'] ?? ($type === 'mod' ? 'home.sidebar' : 'admin_sidebar_items')));
        $pascal = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug)));
        $namespace = 'Extends\\' . ucfirst(self::TYPES[$type]) . '\\' . $pascal;

        $manifest = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'version' => '1.0.0',
            'author' => $author,
            'type' => $type,
        ];

        if ($type === 'page') {
            $manifest['menu_items'] = ($options['menu'] ?? false) === true
                ? [['label' => $name, 'url' => '/' . $slug, 'icon' => 'file-text']]
                : [];
        } else {
            $manifest['hooks'] = [[
                'hook' => $hook,
                'class' => $namespace . '\\' . $pascal,
                'method' => 'render',
                'label' => $name,
                'priority' => 10,
            ]];
        }

        $manifestFile = $type === 'mod' ? 'mod.json' : ($type === 'plugin' ? 'plugin.json' : 'page.json');
        $files = [$manifestFile];
        file_put_contents(
            $dir . '/' . $manifestFile,
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
        );

        if ($type === 'page') {
            if (!is_dir($dir . '/route')) {
                mkdir($dir . '/route', 0775, true);
            }
            if (!is_dir($dir . '/templates')) {
                mkdir($dir . '/templates', 0775, true);
            }

            $route = <<<PHP
            <?php

            declare(strict_types=1);

            /**
             * Rutas de la página {$name}.
             *
             * @var \\App\\Core\\Router \$router
             * @var \\DI\\Container \$container
             */

            \$router->get('/{$slug}', function (\$request, \$response) use (\$container) {
                \$view = \$container->get(\\App\\Http\\View::class);
                \$response->html(\$view->render('index', [
                    'title' => '{$name}',
                    'currentPage' => '{$slug}',
                    'csrf' => \$container->get(\\App\\Support\\Csrf::class)->generate(),
                ]));
            });

            PHP;
            file_put_contents($dir . '/route/index.php', $route);
            $files[] = 'route/index.php';

            $template = <<<TPL
            {extends file="layout/base-layout.tpl"}

            {block name=content}
            <div class="container container-lg">
                <h1>{$name}</h1>
                <p>{$description}</p>
            </div>
            {/block}

            TPL;
            file_put_contents($dir . '/templates/index.tpl', $template);
            $files[] = 'templates/index.tpl';
        } else {
            $class = <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            /**
             * {$name}.
             *
             * Creada desde el panel de extensiones de BigBang.
             */
            final class {$pascal}
            {
                public function render(array \$context = []): string
                {
                    \$zone = (string) (\$context['zone'] ?? '{$hook}');

                    return '<div class="card widget">'
                        . '<div class="card-header widget-header"><h3 class="card-title">' . htmlspecialchars('{$name}', ENT_QUOTES, 'UTF-8') . '</h3></div>'
                        . '<div class="card-body"><p class="text-sm">' . htmlspecialchars('{$description}', ENT_QUOTES, 'UTF-8') . '</p>'
                        . '<p class="text-xs text-secondary">Zona: <code>' . htmlspecialchars(\$zone, ENT_QUOTES, 'UTF-8') . '</code></p></div>'
                        . '</div>';
                }
            }

            PHP;
            file_put_contents($dir . '/' . $pascal . '.php', $class);
            $files[] = $pascal . '.php';
        }

        if (($options['migration'] ?? false) !== false) {
            if (!is_dir($dir . '/migration')) {
                mkdir($dir . '/migration', 0775, true);
            }
            $migration = <<<PHP
            <?php

            declare(strict_types=1);

            /**
             * Instalación de {$name}. Sin tablas propias por defecto.
             */
            return new class extends \\App\\Database\\Migration
            {
                public function up(): void
                {
                    // \$this->createTable('mi_tabla', fn () => 'id INT AUTO_INCREMENT PRIMARY KEY');
                }

                public function down(): void
                {
                    // \$this->dropTable('mi_tabla');
                }
            };

            PHP;
            file_put_contents($dir . '/migration/install.php', $migration);
            $files[] = 'migration/install.php';
        }

        return ['ok' => true, 'error' => null, 'path' => $dir, 'files' => $files];
    }

    /**
     * @return array{ok:bool,error:?string,file?:string,count?:int}
     */
    public function package(string $type, string $slug): array
    {
        if (!isset(self::TYPES[$type])) {
            return $this->fail('Tipo de extensión inválido.');
        }
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $slug) !== 1) {
            return $this->fail('Slug inválido.');
        }
        if (!$this->hasZip()) {
            return $this->fail('La extensión ZIP de PHP no está habilitada en este servidor.');
        }

        $source = $this->base . '/extends/' . self::TYPES[$type] . '/' . $slug;
        if (!is_dir($source)) {
            return $this->fail('No existe la carpeta de la extensión.');
        }

        $downloads = $this->base . '/storage/downloads';
        if (!is_dir($downloads) && !mkdir($downloads, 0775, true) && !is_dir($downloads)) {
            return $this->fail('No se pudo crear storage/downloads.');
        }

        $zipPath = $downloads . '/' . $slug . '.zip';
        @unlink($zipPath);

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return $this->fail('No se pudo crear el archivo ZIP.');
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)
        );

        $count = 0;
        foreach ($files as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
            $zip->addFile($file->getPathname(), $slug . '/' . $relative);
            $count++;
        }
        $zip->close();

        return ['ok' => true, 'error' => null, 'file' => $zipPath, 'count' => $count];
    }

    public function zipPath(string $slug): string
    {
        return $this->base . '/storage/downloads/' . $slug . '.zip';
    }

    /**
     * @return array{ok:bool,error:?string}
     */
    private function fail(string $error): array
    {
        return ['ok' => false, 'error' => $error];
    }
}
