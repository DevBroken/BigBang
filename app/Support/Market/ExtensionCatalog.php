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

use App\Repository\SettingsRepository;
use App\Support\Logger;

/**
 * Catálogo de extensiones: descarga, valida y cachea el índice publicado en GitHub.
 */
final class ExtensionCatalog
{
    public const DEFAULT_URL = 'https://raw.githubusercontent.com/DevBroken/bigbang-extends/main/catalog.json';
    public const DEFAULT_TTL = 3600;

    /** @var list<string> */
    private const TYPES = ['plugin', 'mod', 'page', 'theme'];

    /** @var array<string, string> */
    private const MANIFESTS = [
        'plugin' => 'plugin.json',
        'mod' => 'mod.json',
        'page' => 'page.json',
        'theme' => '.theme.json',
    ];

    /** @var array<string, string> */
    private const DIRECTORIES = [
        'plugin' => 'plugins',
        'mod' => 'mods',
        'page' => 'pages',
        'theme' => 'themes',
    ];

    private CatalogFetcher $fetcher;
    private SettingsRepository $settings;
    private ?Logger $logger;
    private string $cacheDir;

    public function __construct(
        CatalogFetcher $fetcher,
        SettingsRepository $settings,
        ?Logger $logger = null,
        ?string $cacheDir = null
    ) {
        $this->fetcher = $fetcher;
        $this->settings = $settings;
        $this->logger = $logger;
        $this->cacheDir = $cacheDir ?? BASE_PATH . '/storage/cache/market';
    }

    public function catalogUrl(): string
    {
        try {
            $configured = trim((string) ($this->settings->get('market', 'catalog_url') ?? ''));
        } catch (\Throwable $e) {
            $configured = '';
        }

        if ($configured === '') {
            $configured = trim((string) ($_ENV['MARKET_CATALOG_URL'] ?? ''));
        }

        if ($configured === '' || !CatalogFetcher::isAllowedUrl($configured)) {
            return self::DEFAULT_URL;
        }

        return $configured;
    }

    private function ttl(): int
    {
        try {
            $value = (int) ($this->settings->get('market', 'cache_ttl') ?? self::DEFAULT_TTL);
        } catch (\Throwable $e) {
            $value = self::DEFAULT_TTL;
        }

        return $value > 0 ? $value : self::DEFAULT_TTL;
    }

    /**
     * @return array{ok: bool, items: array<int, array<string, mixed>>, error: string, fetched_at: int, from_cache: bool, url: string}
     */
    public function load(bool $force = false): array
    {
        $url = $this->catalogUrl();
        $cacheFile = $this->cacheDir . '/catalog.json';
        $ttl = $this->ttl();

        if (!$force && is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < $ttl) {
            $cached = $this->readCache($cacheFile);
            if ($cached !== null) {
                return [
                    'ok' => true,
                    'items' => $cached['items'],
                    'error' => '',
                    'fetched_at' => (int) filemtime($cacheFile),
                    'from_cache' => true,
                    'url' => $url,
                ];
            }
        }

        $downloaded = $this->fetcher->fetch($url);

        if (!$downloaded['ok']) {
            $cached = $this->readCache($cacheFile);
            if ($cached !== null) {
                return [
                    'ok' => true,
                    'items' => $cached['items'],
                    'error' => $downloaded['error'] . ' (se muestra la copia en caché)',
                    'fetched_at' => (int) filemtime($cacheFile),
                    'from_cache' => true,
                    'url' => $url,
                ];
            }

            return [
                'ok' => false,
                'items' => [],
                'error' => $downloaded['error'],
                'fetched_at' => 0,
                'from_cache' => false,
                'url' => $url,
            ];
        }

        $parsed = $this->parse($downloaded['body']);

        if (!$parsed['ok']) {
            $cached = $this->readCache($cacheFile);
            if ($cached !== null) {
                return [
                    'ok' => true,
                    'items' => $cached['items'],
                    'error' => $parsed['error'] . ' (se muestra la copia en caché)',
                    'fetched_at' => (int) filemtime($cacheFile),
                    'from_cache' => true,
                    'url' => $url,
                ];
            }

            return [
                'ok' => false,
                'items' => [],
                'error' => $parsed['error'],
                'fetched_at' => 0,
                'from_cache' => false,
                'url' => $url,
            ];
        }

        $this->writeCache($cacheFile, $parsed['items']);

        return [
            'ok' => true,
            'items' => $parsed['items'],
            'error' => '',
            'fetched_at' => time(),
            'from_cache' => false,
            'url' => $url,
        ];
    }

    /**
     * @return array{ok: bool, items: array<int, array<string, mixed>>, error: string}
     */
    public function parse(string $json): array
    {
        $data = json_decode($json, true);

        if (!is_array($data) || !isset($data['extensions']) || !is_array($data['extensions'])) {
            return ['ok' => false, 'items' => [], 'error' => 'El catálogo no tiene un array "extensions" válido.'];
        }

        $items = [];
        $seen = [];

        foreach ($data['extensions'] as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            $slug = strtolower(trim((string) ($raw['slug'] ?? '')));
            $name = trim((string) ($raw['name'] ?? ''));
            $type = strtolower(trim((string) ($raw['type'] ?? '')));
            $version = trim((string) ($raw['version'] ?? ''));
            $zip = trim((string) ($raw['zip'] ?? ''));
            $sha256 = strtolower(trim((string) ($raw['sha256'] ?? '')));

            if (preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $slug) !== 1
                || $name === ''
                || !in_array($type, self::TYPES, true)
                || $version === '' || strlen($version) > 32
                || !CatalogFetcher::isAllowedUrl($zip)
                || preg_match('/^[a-f0-9]{64}$/', $sha256) !== 1
                || isset($seen[$slug])
            ) {
                continue;
            }

            $seen[$slug] = true;
            $requires = is_array($raw['requires'] ?? null) ? $raw['requires'] : [];

            $screenshot = trim((string) ($raw['screenshot'] ?? ''));
            if ($screenshot !== ''
                && !CatalogFetcher::isAllowedUrl($screenshot)
                && !str_starts_with($screenshot, '/assets/')
            ) {
                $screenshot = '';
            }

            $items[] = [
                'slug' => $slug,
                'name' => $name,
                'type' => $type,
                'version' => $version,
                'summary' => trim((string) ($raw['summary'] ?? '')),
                'screenshot' => $screenshot,
                'requires' => [
                    'bigbang' => trim((string) ($requires['bigbang'] ?? '')),
                    'php' => trim((string) ($requires['php'] ?? '')),
                ],
                'zip' => $zip,
                'sha256' => $sha256,
                'size' => max(0, (int) ($raw['size'] ?? 0)),
                'changelog' => trim((string) ($raw['changelog'] ?? '')),
            ];
        }

        if ($items === []) {
            return ['ok' => false, 'items' => [], 'error' => 'El catálogo no contiene extensiones válidas.'];
        }

        return ['ok' => true, 'items' => $items, 'error' => ''];
    }

    /**
     * @return array<string, string> Mapa slug => versión instalada.
     */
    public function installedVersions(): array
    {
        $installed = [];
        $base = BASE_PATH . '/extends';

        foreach (self::MANIFESTS as $type => $manifest) {
            $dir = $base . '/' . self::DIRECTORIES[$type];
            if (!is_dir($dir)) {
                continue;
            }

            foreach (scandir($dir) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $manifestPath = $dir . '/' . $entry . '/' . $manifest;
                if (!is_file($manifestPath)) {
                    continue;
                }

                $meta = json_decode((string) file_get_contents($manifestPath), true);
                if (!is_array($meta)) {
                    continue;
                }

                $slug = strtolower(trim((string) ($meta['slug'] ?? $entry)));
                $installed[$slug] = trim((string) ($meta['version'] ?? '0.0.0'));
            }
        }

        return $installed;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @param array<string, string>|null        $installed
     * @return array<int, array<string, mixed>>
     */
    public function decorate(array $items, ?array $installed = null): array
    {
        $installed ??= $this->installedVersions();

        foreach ($items as &$item) {
            $version = (string) $item['version'];
            $current = $installed[(string) $item['slug']] ?? null;
            $item['installed'] = $current !== null;
            $item['installed_version'] = $current ?? '';
            $item['update_available'] = $current !== null && version_compare($version, $current, '>');
        }
        unset($item);

        return $items;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, error: string}|null
     */
    private function readCache(string $cacheFile): ?array
    {
        $raw = @file_get_contents($cacheFile);
        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
            return null;
        }

        return ['items' => $data['items'], 'error' => ''];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function writeCache(string $cacheFile, array $items): void
    {
        if (!is_dir($this->cacheDir) && !@mkdir($this->cacheDir, 0775, true) && !is_dir($this->cacheDir)) {
            $this->logger?->warning('No se pudo crear la caché del catálogo', ['dir' => $this->cacheDir]);
            return;
        }

        $written = @file_put_contents(
            $cacheFile,
            json_encode(['written_at' => time(), 'items' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        if ($written === false) {
            $this->logger?->warning('No se pudo escribir la caché del catálogo', ['file' => $cacheFile]);
        }
    }
}
