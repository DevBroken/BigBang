<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support\Market
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support\Market;

use App\Database\Migration;
use App\Domain\Entities\Extension;
use App\Repository\ExtensionRepository;
use App\Repository\ThemeRepository;
use App\Support\ExtensionScanner;
use App\Support\Logger;
use App\Support\PackageExtractor;

/**
 * Instala paquetes del catálogo reutilizando el pipeline de seguridad de la subida manual.
 */
final class MarketInstaller
{
    /** @var array<string, array{dir: string, manifest: string}> */
    private const TYPES = [
        'plugin' => ['dir' => 'plugins', 'manifest' => 'plugin.json'],
        'mod' => ['dir' => 'mods', 'manifest' => 'mod.json'],
        'page' => ['dir' => 'pages', 'manifest' => 'page.json'],
        'theme' => ['dir' => 'themes', 'manifest' => '.theme.json'],
    ];

    private CatalogFetcher $fetcher;
    private ExtensionScanner $scanner;
    private PackageExtractor $extractor;
    private ExtensionRepository $extensions;
    private ?ThemeRepository $themes;
    private ?Logger $logger;
    private string $downloadDir;

    public function __construct(
        CatalogFetcher $fetcher,
        ExtensionScanner $scanner,
        PackageExtractor $extractor,
        ExtensionRepository $extensions,
        ?Logger $logger = null,
        ?string $downloadDir = null,
        ?ThemeRepository $themes = null
    ) {
        $this->fetcher = $fetcher;
        $this->scanner = $scanner;
        $this->extractor = $extractor;
        $this->extensions = $extensions;
        $this->logger = $logger;
        $this->downloadDir = $downloadDir ?? BASE_PATH . '/storage/cache/market/downloads';
        $this->themes = $themes;
    }

    /**
     * @param array<string, mixed> $item Entrada validada del catálogo.
     * @return array{ok: bool, error: string, slug: string, updated: bool, activated: bool}
     */
    public function install(array $item): array
    {
        $result = ['ok' => false, 'error' => '', 'slug' => '', 'updated' => false, 'activated' => false];

        $slug = strtolower(trim((string) ($item['slug'] ?? '')));
        $type = strtolower(trim((string) ($item['type'] ?? '')));
        $version = trim((string) ($item['version'] ?? ''));
        $zipUrl = trim((string) ($item['zip'] ?? ''));
        $sha256 = strtolower(trim((string) ($item['sha256'] ?? '')));

        if (preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $slug) !== 1
            || !isset(self::TYPES[$type])
            || $version === ''
            || !CatalogFetcher::isAllowedUrl($zipUrl)
            || preg_match('/^[a-f0-9]{64}$/', $sha256) !== 1
        ) {
            $result['error'] = 'La entrada del catálogo no es válida.';
            return $result;
        }

        $result['slug'] = $slug;

        $existing = $this->extensions->findBySlug($slug);
        $onDisk = $this->isPhysicallyInstalled($type, $slug);

        if ($existing !== null && $onDisk && version_compare($existing->version, $version, '>=')) {
            // Si es un tema instalado, volver a usarlo desde el catálogo lo activa.
            if ($type === 'theme' && $this->themes !== null && $this->themes->setActiveTheme($slug)) {
                $result['ok'] = true;
                $result['activated'] = true;
                return $result;
            }

            $result['error'] = 'Ya está instalada la versión ' . $existing->version . '.';
            return $result;
        }

        if ($existing !== null && !$onDisk) {
            // Registro huérfano (se borraron los archivos fuera del market):
            // se reutiliza al reinstalar en vez de bloquear la operación.
            $this->logger?->warning('Market install: registro huérfano, se reinstalará', ['slug' => $slug]);
        }

        if (!is_dir($this->downloadDir) && !@mkdir($this->downloadDir, 0775, true) && !is_dir($this->downloadDir)) {
            $result['error'] = 'No se pudo crear la carpeta temporal de descargas (storage/cache/market/downloads).';
            return $result;
        }

        $zipPath = $this->downloadDir . '/' . $slug . '-' . bin2hex(random_bytes(8)) . '.zip';
        $download = $this->fetcher->download($zipUrl, $zipPath);

        if (!$download['ok']) {
            @unlink($zipPath);
            $result['error'] = $download['error'];
            return $result;
        }

        $actualHash = (string) hash_file('sha256', $zipPath);
        if (!hash_equals($sha256, $actualHash)) {
            @unlink($zipPath);
            $result['error'] = 'El hash del paquete no coincide con el del catálogo. No se instaló nada.';
            $this->logger?->error('Market install blocked: hash mismatch', ['slug' => $slug]);
            return $result;
        }

        $scan = $this->scanner->scanZip($zipPath);
        $verdict = $this->scanner->evaluate($scan);

        if (!$verdict['allowed']) {
            @unlink($zipPath);
            $result['error'] = 'El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $verdict['reasons']);
            $this->logger?->error('Market install blocked by security scan', ['slug' => $slug, 'reasons' => $verdict['reasons']]);
            return $result;
        }

        $baseDir = BASE_PATH . '/extends';
        $destination = $baseDir . '/' . self::TYPES[$type]['dir'];
        $manifest = self::TYPES[$type]['manifest'];
        $targetPath = $destination . '/' . $slug;

        $extraction = $this->extractor->extract($zipPath, $destination, $manifest);
        @unlink($zipPath);

        if (!$extraction['ok']) {
            $result['error'] = $extraction['error'];
            return $result;
        }

        $installedPath = $extraction['path'];
        $dirScan = $this->scanner->scanDirectory($installedPath);
        $dirVerdict = $this->scanner->evaluate($dirScan);

        if (!$dirVerdict['allowed']) {
            $this->extractor->removeDirectory($installedPath, $destination);
            $result['error'] = 'El paquete fue bloqueado tras la extracción: ' . implode('; ', $dirVerdict['reasons']);
            $this->logger?->error('Market install blocked after extraction', ['slug' => $slug, 'reasons' => $dirVerdict['reasons']]);
            return $result;
        }

        $meta = [];
        $manifestPath = $installedPath . '/' . $manifest;
        if (is_file($manifestPath)) {
            $meta = json_decode((string) file_get_contents($manifestPath), true) ?: [];
        }
        if (!is_array($meta)) {
            $meta = [];
        }

        if ($existing === null) {
            $this->extensions->create(new Extension([
                'extType' => $type,
                'slug' => $slug,
                'name' => (string) ($meta['name'] ?? $item['name'] ?? $slug),
                'description' => (string) ($meta['description'] ?? $item['summary'] ?? ''),
                'version' => (string) ($meta['version'] ?? $version),
                'author' => (string) ($meta['author'] ?? ''),
                'status' => 'installed',
            ]));
        } else {
            $this->extensions->updateVersion($existing->id, (string) ($meta['version'] ?? $version));
            $result['updated'] = true;
        }

        $registered = $this->extensions->findBySlug($slug);
        if ($registered !== null) {
            $this->extensions->syncHooks(
                $registered->id,
                is_array($meta['hooks'] ?? null) ? $meta['hooks'] : []
            );
        }

        if ($type === 'page') {
            $migrationFile = $installedPath . '/migration/install.php';
            if (is_file($migrationFile)) {
                $migration = require $migrationFile;
                if ($migration instanceof Migration) {
                    $migration->up();
                }
            }
        }

        if ($type === 'theme' && $this->themes !== null && $this->themes->setActiveTheme($slug)) {
            $result['activated'] = true;
        }

        $this->logger?->info('Market install completed', ['slug' => $slug, 'version' => $version, 'updated' => $result['updated'], 'activated' => $result['activated']]);
        $result['ok'] = true;

        return $result;
    }

    /**
     * Un registro en @extensions no implica que los archivos sigan ahí.
     */
    private function isPhysicallyInstalled(string $type, string $slug): bool
    {
        return is_file(
            BASE_PATH . '/extends/' . self::TYPES[$type]['dir'] . '/' . $slug . '/' . self::TYPES[$type]['manifest']
        );
    }
}
