<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tools
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

/**
 * Generador de extensiones instalables (mod, plugin o page).
 *
 * Uso:
 *   php tools/create-extension.php mod mi-widget "Mi Widget"
 *   php tools/create-extension.php page mi-pagina "Mi Página" --menu
 *   php tools/create-extension.php plugin mi-plugin "Mi Plugin" --author="Tu Nombre"
 *
 * Opciones:
 *   --author=TEXT       Autor del manifiesto (default: DevBroken)
 *   --description=TEXT  Descripción (default: generada desde el nombre)
 *   --hook=TEXT         Hook para mods/plugins (default: home.sidebar / admin_sidebar_items)
 *   --menu              La página agrega un ítem al menú principal
 *   --no-migration      No crear migration/install.php
 *   --no-zip            No generar el ZIP en storage/downloads/
 *   --force             Sobrescribir archivos si la carpeta ya existe
 */

$root = dirname(__DIR__);
$args = array_slice($argv, 1);

$options = [];
$positional = [];
foreach ($args as $arg) {
    if (str_starts_with($arg, '--')) {
        $pair = explode('=', substr($arg, 2), 2);
        $options[$pair[0]] = $pair[1] ?? true;
    } else {
        $positional[] = $arg;
    }
}

if (count($positional) < 3) {
    fwrite(STDERR, "Uso: php tools/create-extension.php <mod|plugin|page> <slug> \"Nombre\" [opciones]\n");
    exit(1);
}

$type = strtolower($positional[0]);
$slug = strtolower($positional[1]);
$name = trim($positional[2]);

if (!in_array($type, ['mod', 'plugin', 'page'], true)) {
    fwrite(STDERR, "Tipo inválido: {$type}. Debe ser mod, plugin o page.\n");
    exit(1);
}
if (!preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $slug)) {
    fwrite(STDERR, "Slug inválido: {$slug}. Usa letras minúsculas, números y guiones.\n");
    exit(1);
}
if ($name === '') {
    fwrite(STDERR, "El nombre no puede estar vacío.\n");
    exit(1);
}

$author = (string) ($options['author'] ?? 'DevBroken');
$description = (string) ($options['description'] ?? ("Extensión {$type} generada con el creador de BigBang."));
$force = isset($options['force']);
$withMigration = !isset($options['no-migration']);
$withZip = !isset($options['no-zip']);

$dirs = ['mod' => 'mods', 'plugin' => 'plugins', 'page' => 'pages'];
$dir = $root . '/extends/' . $dirs[$type] . '/' . $slug;

if (is_dir($dir) && !$force) {
    fwrite(STDERR, "Ya existe extends/{$dirs[$type]}/{$slug}. Usa --force para sobrescribir.\n");
    exit(1);
}
if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    fwrite(STDERR, "No se pudo crear {$dir}\n");
    exit(1);
}

$pascal = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug)));
$namespace = 'Extends\\' . ucfirst($dirs[$type]) . '\\' . $pascal;
$hook = (string) ($options['hook'] ?? ($type === 'mod' ? 'home.sidebar' : 'admin_sidebar_items'));

/**
 * @return array{name:string,version:string,author:string,description:string,type:string,hooks?:array}
 */
function manifest(string $type, string $slug, string $name, string $description, string $author, string $namespace, string $hook, bool $menu): array
{
    $base = [
        'name' => $name,
        'slug' => $slug,
        'description' => $description,
        'version' => '1.0.0',
        'author' => $author,
        'type' => $type,
    ];

    if ($type === 'page') {
        $base['menu_items'] = $menu
            ? [['label' => $name, 'url' => '/' . $slug, 'icon' => 'file-text']]
            : [];
        return $base;
    }

    $base['hooks'] = [[
        'hook' => $hook,
        'class' => $namespace . '\\' . str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))),
        'method' => 'render',
        'label' => $name,
        'priority' => 10,
    ]];

    return $base;
}

$manifestFile = $type === 'mod' ? 'mod.json' : ($type === 'plugin' ? 'plugin.json' : 'page.json');
file_put_contents(
    $dir . '/' . $manifestFile,
    json_encode(
        manifest($type, $slug, $name, $description, $author, $namespace, $hook, isset($options['menu'])),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . "\n"
);

if ($type === 'mod' || $type === 'plugin') {
    $class = <<<PHP
    <?php

    declare(strict_types=1);

    namespace {$namespace};

    /**
     * {$name}.
     *
     * Generada con php tools/create-extension.php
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
} else {
    if (!is_dir($dir . '/route')) {
        mkdir($dir . '/route', 0755, true);
    }
    if (!is_dir($dir . '/templates')) {
        mkdir($dir . '/templates', 0755, true);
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
}

if ($withMigration) {
    if (!is_dir($dir . '/migration')) {
        mkdir($dir . '/migration', 0755, true);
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
            // Ejemplo: \$this->createTable('mi_tabla', fn () => 'id INT AUTO_INCREMENT PRIMARY KEY');
        }

        public function down(): void
        {
            // \$this->dropTable('mi_tabla');
        }
    };

    PHP;
    file_put_contents($dir . '/migration/install.php', $migration);
}

$created = [$manifestFile];
if ($type === 'mod' || $type === 'plugin') {
    $created[] = $pascal . '.php';
} else {
    $created[] = 'route/index.php';
    $created[] = 'templates/index.tpl';
}
if ($withMigration) {
    $created[] = 'migration/install.php';
}

echo PHP_EOL . " Extensión '{$name}' creada en extends/{$dirs[$type]}/{$slug}/" . PHP_EOL;
foreach ($created as $file) {
    echo "   - {$file}" . PHP_EOL;
}

if ($withZip && !class_exists('ZipArchive')) {
    echo " ! La extensión PHP 'zip' no está habilitada: se generaron los archivos pero no el ZIP." . PHP_EOL;
    echo "   Podés crearlo después con: php tools/build-packages.php" . PHP_EOL;
    $withZip = false;
}

if ($withZip) {
    $downloads = $root . '/storage/downloads';
    if (!is_dir($downloads)) {
        mkdir($downloads, 0775, true);
    }
    $zipPath = $downloads . '/' . $slug . '.zip';
    @unlink($zipPath);

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        $count = 0;
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
            $zip->addFile($file->getPathname(), $slug . '/' . $relative);
            $count++;
        }
        $zip->close();
        echo " ZIP: storage/downloads/{$slug}.zip ({$count} archivo(s))" . PHP_EOL;
    } else {
        echo " ! No se pudo crear el ZIP" . PHP_EOL;
    }
}

echo PHP_EOL . " Instalala desde /admin/{$dirs[$type]}/install" . PHP_EOL . PHP_EOL;
