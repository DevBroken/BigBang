<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Bin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

/**
 * Inserta (o reemplaza) el docblock de archivo en todos los PHP fuente.
 *
 * Uso:
 *   php bin/headers.php --dry-run
 *   php bin/headers.php
 */

$root = dirname(__DIR__);
$dryRun = in_array('--dry-run', $argv, true);

$dirs = ['app', 'bootstrap', 'config', 'database', 'routes', 'bin', 'scripts', 'tools', 'tests'];
$rootFiles = ['index.php', 'upgrade.php', 'devbroken.php'];

$files = [];
foreach ($dirs as $dir) {
    $full = $root . '/' . $dir;
    if (!is_dir($full)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
foreach ($rootFiles as $name) {
    $full = $root . '/' . $name;
    if (is_file($full)) {
        $files[] = $full;
    }
}
sort($files);

/**
 * @return array{changed:bool,content:string}
 */
function applyHeader(string $code, string $package): array
{
    $header = '/**' . "\n"
        . ' * BigBang — plataforma social modular y self-hosted.' . "\n"
        . ' *' . "\n"
        . ' * @package   ' . $package . "\n"
        . ' * @author    DevBroken' . "\n"
        . ' * @copyright 2026 DevBroken' . "\n"
        . ' * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE' . "\n"
        . ' * @see       https://github.com/DevBroken/BigBang Repositorio' . "\n"
        . ' * @see       https://bigbang.infinityfree.me/ Demo en vivo' . "\n"
        . ' * @see       https://discord.gg/StWZtrt2DE Comunidad' . "\n"
        . ' */';

    // Prefijo = <?php + declare(strict_types=1);, con el whitespace que haya.
    $pattern = '/^(<\?php\s*(?:declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*)?)(\/\*\*[\s\S]*?\*\/\s*)?/';
    if (!preg_match($pattern, $code, $m)) {
        return ['changed' => false, 'content' => $code];
    }

    $prefix = $m[1];
    $existing = $m[2] ?? '';
    $rest = substr($code, strlen($m[0]));

    // Conservar anotaciones @var que el docblock viejo pudiera aportar.
    $vars = [];
    if (preg_match_all('/^\s*\*\s*(@var\s+.*)$/m', $existing, $matches) > 0) {
        $vars = $matches[1];
    }
    if ($vars !== []) {
        $header .= "\n *\n * " . implode("\n * ", $vars);
    }

    $newPrefix = rtrim($prefix) . "\n\n" . $header . "\n\n";
    $newCode = $newPrefix . ltrim($rest, "\n");

    // Ya aplicado: mismo bloque canónico, sin cambios.
    if (str_contains($existing, '@package   ' . $package)
        && str_contains($existing, '@license   MIT')) {
        return ['changed' => false, 'content' => $code];
    }

    return ['changed' => true, 'content' => $newCode];
}

function packageFor(string $file, string $code, string $root): string
{
    $tokens = token_get_all($code);
    $namespace = '';
    $found = false;
    foreach ($tokens as $i => $token) {
        if (!is_array($token) || $token[0] !== T_NAMESPACE) {
            continue;
        }
        $found = true;
        $parts = '';
        for ($j = $i + 1, $n = count($tokens); $j < $n; $j++) {
            $t = $tokens[$j];
            if ($t === ';' || $t === '{') {
                break;
            }
            if (is_array($t) && in_array($t[0], [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR], true)) {
                $parts .= $t[1];
            }
        }
        $namespace = trim($parts, '\\');
        break;
    }

    if ($found && $namespace !== '') {
        if (str_starts_with($namespace, 'App\\')) {
            return 'BigBang\\' . substr($namespace, 4);
        }
        if (str_starts_with($namespace, 'Tests\\')) {
            return 'BigBang\\Tests\\' . substr($namespace, 6);
        }
        if (str_starts_with($namespace, 'Database\\')) {
            return 'BigBang\\Database\\' . substr($namespace, 9);
        }
        return 'BigBang\\' . $namespace;
    }

    $relative = str_replace('\\', '/', substr($file, strlen($root) + 1));
    $dir = dirname($relative);
    if ($dir === '.') {
        return 'BigBang';
    }
    $segments = array_map(
        static fn (string $s): string => ucfirst(str_replace(['-', '_'], ' ', $s)),
        explode('/', $dir)
    );

    return 'BigBang\\' . implode('\\', $segments);
}

$changed = 0;
$skipped = 0;

foreach ($files as $file) {
    $code = file_get_contents($file);
    if ($code === false || !str_starts_with($code, '<?php')) {
        $skipped++;
        continue;
    }

    $package = packageFor($file, $code, $root);
    $result = applyHeader($code, $package);

    if (!$result['changed']) {
        $skipped++;
        continue;
    }

    $changed++;
    if (!$dryRun) {
        file_put_contents($file, $result['content']);
    }
}

printf(
    "%s: %d archivo(s) %s, %d sin cambios.\n",
    $dryRun ? 'Simulación' : 'Aplicado',
    $changed,
    $dryRun ? 'se modificarían' : 'modificados',
    $skipped
);
