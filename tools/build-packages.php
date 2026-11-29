<?php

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

$base = dirname(__DIR__);
$downloads = $base . '/storage/downloads';

if (!is_dir($downloads)) {
    mkdir($downloads, 0775, true);
}

/**
 * @param string $modDir  Carpeta del mod (ej. weather-widget)
 * @param string $zipName Nombre del ZIP
 * @param string[] $skip  Archivos a no incluir (relativos al mod)
 * @param string $type    Tipo de extensión (mods | plugins)
 * @param string|null $source Carpeta de origen (por defecto extends/{type})
 */
function buildPackage(
    string $base,
    string $downloads,
    string $modDir,
    string $zipName,
    array $skip = [],
    string $type = 'mods',
    ?string $source = null
): void {
    $src = $source ?? ($base . '/extends/' . $type . '/' . $modDir);
    $zipPath = $downloads . '/' . $zipName;

    if (!is_dir($src)) {
        echo "  ! no existe: extends/mods/{$modDir}" . PHP_EOL;
        return;
    }

    @unlink($zipPath);
    $zip = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        echo "  ! no se pudo crear: {$zipName}" . PHP_EOL;
        return;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    $count = 0;

    foreach ($files as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($src) + 1));

        if (in_array($relative, $skip, true)) {
            continue;
        }

        $zip->addFile($file->getPathname(), $modDir . '/' . $relative);
        $count++;
    }

    $zip->close();

    printf("  %-28s %d archivo(s)%s" . PHP_EOL, $zipName, $count, $skip ? ' (sin ' . implode(', ', $skip) . ')' : '');
}

// Si se pasan argumentos: php tools/build-packages.php <tipo> <slug> [origen]
// Ejemplo: php tools/build-packages.php mods mi-mod storage/temp/mi-mod
if (isset($argv[1], $argv[2])) {
    $cliType = in_array($argv[1], ['mods', 'plugins', 'pages'], true) ? $argv[1] : 'mods';
    $cliSlug = preg_replace('/[^a-zA-Z0-9_-]/', '', $argv[2]);
    if ($cliSlug !== '') {
        echo PHP_EOL . ' Generando paquete' . PHP_EOL . PHP_EOL;
        buildPackage($base, $downloads, $cliSlug, $cliSlug . '.zip', [], $cliType, $argv[3] ?? null);
        echo PHP_EOL;
        exit;
    }
}

echo PHP_EOL . ' Regenerando paquetes de prueba' . PHP_EOL . PHP_EOL;

buildPackage($base, $downloads, 'weather-widget', 'weather-widget.zip');
buildPackage($base, $downloads, 'demo-widget', 'demo-widget.zip');
buildPackage($base, $downloads, 'boletin', 'boletin.zip');
buildPackage($base, $downloads, 'exfil-widget', 'exfil-widget.zip');
buildPackage($base, $downloads, 'demo-plugin', 'demo-plugin.zip', [], 'plugins');

// El paquete malicioso de prueba (NO se instala nunca: vive fuera de extends/)
buildPackage(
    $base,
    $downloads,
    'weather-widget-payload',
    'weather-widget-payload.zip',
    [],
    'mods',
    $base . '/storage/malicious-demo/weather-widget-payload'
);

echo PHP_EOL;
