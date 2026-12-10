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
 */

/**
 * Sincroniza el subconjunto de iconos de lucide.css.
 *
 * `assets/css/lucide-all.css` es la fuente completa (no se sirve al navegador).
 * `assets/css/lucide.css` solo debe contener los iconos que usa el proyecto.
 * Esta herramienta detecta los `icon-*` referenciados en plantillas, PHP, JS,
 * CSS y HTML, y copia desde lucide-all.css las reglas que faltan en lucide.css.
 *
 * Uso:
 *   php tools/sync-lucide-icons.php              # agrega los iconos que falten
 *   php tools/sync-lucide-icons.php --rebuild    # regenera el subconjunto desde cero
 *   php tools/sync-lucide-icons.php home bell    # agrega iconos concretos
 *   php tools/sync-lucide-icons.php --check      # solo informa, no escribe
 */

const ROOT = __DIR__ . '/..';

const ALL_CSS = ROOT . '/assets/css/lucide-all.css';
const SUBSET_CSS = ROOT . '/assets/css/lucide.css';

/** @return array<string, string> nombre => regla CSS completa */
function loadAllRules(): array
{
    $css = file_get_contents(ALL_CSS);
    if ($css === false) {
        fwrite(STDERR, "No se puede leer " . ALL_CSS . "\n");
        exit(1);
    }

    preg_match_all('/\.icon-([a-z0-9-]+)::before\{[^}]*\}/', $css, $matches, PREG_SET_ORDER);
    $rules = [];
    foreach ($matches as $match) {
        $rules[$match[1]] = $match[0];
    }
    ksort($rules);

    return $rules;
}

/** @return string[] */
function scanUsedIcons(): array
{
    $extensions = ['tpl', 'php', 'js', 'css', 'html'];
    $used = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator(ROOT, FilesystemIterator::SKIP_DOTS),
            static function (SplFileInfo $file): bool {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(ROOT) + 1));
                foreach (['.git/', 'vendor/', 'storage/', 'node_modules/', 'cache/'] as $prefix) {
                    if (str_starts_with($relative, $prefix)) {
                        return false;
                    }
                }

                return true;
            }
        )
    );

    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (!$file->isFile() || !in_array(strtolower($file->getExtension()), $extensions, true)) {
            continue;
        }
        $name = strtolower($file->getFilename());
        if (str_contains($name, 'lucide')) {
            continue;
        }
        $contents = file_get_contents($file->getPathname());
        if ($contents === false) {
            continue;
        }
        preg_match_all('/icon-([a-z0-9-]+)/', $contents, $matches);
        foreach ($matches[1] as $icon) {
            // Prefijos dinámicos como 'icon-user-' . $suffix no son iconos.
            if (str_ends_with($icon, '-')) {
                continue;
            }
            $used[$icon] = true;
        }
    }

    ksort($used);

    return array_keys($used);
}

function baseRule(): string
{
    return "[class^=\"icon-\"], [class*=\" icon-\"] {font-family: 'lucide' !important;font-size:inherit;font-style:normal;-webkit-font-smoothing: antialiased;-moz-osx-font-smoothing: grayscale;}";
}

$args = array_slice($argv, 1);
$check = in_array('--check', $args, true);
$rebuild = in_array('--rebuild', $args, true);
$explicit = array_values(array_filter($args, static fn (string $arg): bool => !str_starts_with($arg, '--')));

$allRules = loadAllRules();
$currentCss = (string) file_get_contents(SUBSET_CSS);
$current = [];
if (!$rebuild) {
    preg_match_all('/\.icon-([a-z0-9-]+)::before/', $currentCss, $matches);
    foreach ($matches[1] as $icon) {
        $current[$icon] = true;
    }
}

$requested = $explicit !== [] ? $explicit : scanUsedIcons();
$needed = [];
foreach ($requested as $icon) {
    if (isset($allRules[$icon]) && !isset($current[$icon])) {
        $needed[] = $icon;
    }
}

$unknown = array_values(array_diff($requested, array_keys($allRules), ['btn', 'icon']));
sort($needed);
sort($unknown);

if ($needed === []) {
    echo "lucide.css ya contiene todos los iconos solicitados.\n";
} else {
    echo count($needed) . " icono(s) por agregar: " . implode(', ', $needed) . "\n";
    if (!$check) {
        $output = $rebuild ? baseRule() : rtrim($currentCss);
        foreach ($needed as $icon) {
            $output .= $allRules[$icon];
        }
        if (file_put_contents(SUBSET_CSS, $output) === false) {
            fwrite(STDERR, "No se puede escribir " . SUBSET_CSS . "\n");
            exit(1);
        }
        echo "Actualizado " . SUBSET_CSS . "\n";
    }
}

if ($unknown !== []) {
    echo "Sin regla en lucide-all.css: " . implode(', ', $unknown) . "\n";
}

if ($check && $needed !== []) {
    exit(2);
}
