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
use App\Http\Request;
use App\Repository\SettingsRepository;

/**
 * Genera robots.txt y sitemap.xml en cada pedido.
 *
 * La URL base se toma del request real (esquema + Host), así que funciona en
 * local, en la demo y en cualquier dominio sin regenerar archivos. El ajuste
 * `seo.base_url` permite forzarla cuando hay un proxy delante.
 */
final class SeoService
{
    /** @var array<string, array{changefreq:string,priority:string}> */
    private const STATIC_PAGES = [
        '/' => ['changefreq' => 'daily', 'priority' => '1.0'],
        '/posts' => ['changefreq' => 'daily', 'priority' => '0.9'],
        '/login' => ['changefreq' => 'monthly', 'priority' => '0.3'],
        '/register' => ['changefreq' => 'monthly', 'priority' => '0.4'],
        '/forgot-password' => ['changefreq' => 'yearly', 'priority' => '0.2'],
        '/terms' => ['changefreq' => 'yearly', 'priority' => '0.2'],
        '/privacy' => ['changefreq' => 'yearly', 'priority' => '0.2'],
        '/cookies' => ['changefreq' => 'yearly', 'priority' => '0.2'],
    ];

    /** @var string[] */
    private const DEFAULT_DISALLOW = [
        '/admin',
        '/settings',
        '/cuenta',
        '/notifications',
        '/mensajes',
        '/api/',
        '/install',
        '/upgrade.php',
        '/storage/',
    ];

    private const MAX_LINES = 100;
    private const MAX_URLS = 1000;

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * Valores por defecto del grupo `seo` (para el panel de administración).
     *
     * @return array<string, string|bool|int>
     */
    public static function defaults(): array
    {
        return [
            'base_url' => '',
            'robots_enabled' => true,
            'robots_disallow' => implode("\n", self::DEFAULT_DISALLOW),
            'sitemap_enabled' => true,
            'sitemap_include_posts' => true,
            'sitemap_posts_limit' => 500,
            'sitemap_extra_urls' => '',
            'verification_tags' => '',
        ];
    }

    /**
     * Etiquetas de verificación del panel, saneadas y listas para imprimir.
     *
     * Formato aceptado (una por línea): `google-site-verification=abc123`.
     * Nunca se acepta HTML libre: solo nombre y contenido de meta tag.
     *
     * @return array<int, array{name:string,content:string}>
     */
    public function verificationTags(): array
    {
        $raw = $this->settings->get('seo', 'verification_tags');
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $tags = [];
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $separator = strpos($line, '=');
            if ($separator === false) {
                continue;
            }

            $name = strtolower(trim(substr($line, 0, $separator)));
            $content = trim(substr($line, $separator + 1));

            // Los tokens de verificación suelen traer -, _, ., : y base64.
            if (preg_match('/^[a-z0-9_.:-]{2,100}$/', $name) !== 1
                || $content === ''
                || strlen($content) > 500
                || preg_match('/[\r\n<>"\']/', $content) === 1
            ) {
                continue;
            }

            $tags[] = ['name' => $name, 'content' => $content];
            if (count($tags) >= 20) {
                break;
            }
        }

        return $tags;
    }

    /**
     * Devuelve el contenido de robots.txt, o null si está deshabilitado.
     */
    public function robots(Request $request): ?string
    {
        if (!$this->flag('robots_enabled', true)) {
            return null;
        }

        $lines = [
            '# BigBang — directrices para crawlers (generado dinámicamente)',
            'User-agent: *',
            'Allow: /',
        ];

        $rawDisallow = $this->settings->get('seo', 'robots_disallow');
        $disallow = $rawDisallow === null ? self::DEFAULT_DISALLOW : $this->paths($rawDisallow);
        foreach ($disallow as $path) {
            $lines[] = 'Disallow: ' . $path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . $this->baseUrl($request) . '/sitemap.xml';

        return implode("\n", $lines) . "\n";
    }

    /**
     * Devuelve el XML del sitemap, o null si está deshabilitado.
     */
    public function sitemap(Request $request): ?string
    {
        if (!$this->flag('sitemap_enabled', true)) {
            return null;
        }

        $base = $this->baseUrl($request);
        $urls = [];

        foreach (self::STATIC_PAGES as $path => $meta) {
            $urls[$this->absolute($base, $path)] = $meta;
        }

        if ($this->flag('sitemap_include_posts', true)) {
            foreach ($this->posts() as $row) {
                $url = $this->absolute($base, '/posts/' . $row['slug']);
                $urls[$url] = [
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                    'lastmod' => $row['lastmod'],
                ];
            }
        }

        foreach ($this->extraPaths($this->text('sitemap_extra_urls'), $base) as $path) {
            $url = $this->absolute($base, $path);
            if (!isset($urls[$url])) {
                $urls[$url] = ['changefreq' => 'weekly', 'priority' => '0.5'];
            }
        }

        $urls = array_slice($urls, 0, self::MAX_URLS, true);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url => $meta) {
            $xml .= "    <url>\n";
            $xml .= '        <loc>' . $this->xml((string) $url) . "</loc>\n";
            if (isset($meta['lastmod'])) {
                $xml .= '        <lastmod>' . $this->xml((string) $meta['lastmod']) . "</lastmod>\n";
            }
            $xml .= '        <changefreq>' . $this->xml((string) $meta['changefreq']) . "</changefreq>\n";
            $xml .= '        <priority>' . $this->xml((string) $meta['priority']) . "</priority>\n";
            $xml .= "    </url>\n";
        }

        return $xml . "</urlset>\n";
    }

    /**
     * URL base del sitio, derivada del request o de seo.base_url.
     */
    public function baseUrl(Request $request): string
    {
        $override = trim($this->text('base_url'));
        if ($override !== '') {
            $parts = parse_url($override);
            if (is_array($parts)
                && isset($parts['scheme'], $parts['host'])
                && in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
                && $this->validHost((string) $parts['host'])
            ) {
                return rtrim($override, '/');
            }
        }

        $host = trim((string) $request->header('Host', $request->server('SERVER_NAME', '')));
        if (!$this->validHost($host)) {
            // HostHeader inválido: no se refleja en la salida. Se usa APP_URL
            // completo (esquema incluido) como respaldo configurado.
            $fallback = parse_url((string) ($_ENV['APP_URL'] ?? ''));
            if (is_array($fallback)) {
                $fallbackHost = (string) ($fallback['host'] ?? '');
                $port = isset($fallback['port']) ? ':' . (int) $fallback['port'] : '';
                $scheme = strtolower((string) ($fallback['scheme'] ?? 'http'));
                if ($this->validHost($fallbackHost . $port) && in_array($scheme, ['http', 'https'], true)) {
                    return $scheme . '://' . strtolower($fallbackHost . $port);
                }
            }

            return ($request->isSecure() ? 'https' : 'http') . '://localhost';
        }

        return ($request->isSecure() ? 'https' : 'http') . '://' . strtolower($host);
    }

    /**
     * @return array<int, array{slug:string,lastmod:string}>
     */
    private function posts(): array
    {
        try {
            $limit = max(1, min(self::MAX_URLS, (int) ($this->settings->get('seo', 'sitemap_posts_limit') ?? 500)));
            $rows = $this->db->fetchAll(
                "SELECT slug, published_at, updated_at FROM @posts
                 WHERE status = 'published' AND slug <> ''
                 ORDER BY published_at DESC, id DESC
                 LIMIT :lim",
                ['lim' => $limit]
            );
        } catch (\Throwable $e) {
            return [];
        }

        $posts = [];
        foreach ($rows as $row) {
            $slug = $this->slug((string) ($row['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }

            $timestamp = (int) ($row['published_at'] ?? 0) > 0
                ? (int) $row['published_at']
                : (int) ($row['updated_at'] ?? 0);

            $posts[] = [
                'slug' => $slug,
                'lastmod' => $timestamp > 0 ? gmdate('Y-m-d', $timestamp) : gmdate('Y-m-d'),
            ];
        }

        return $posts;
    }

    /**
     * Convierte un bloque de texto en rutas seguras (una por línea).
     *
     * @return string[]
     */
    private function paths(string $raw): array
    {
        $paths = [];
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || strlen($line) > 500) {
                continue;
            }

            if (!str_starts_with($line, '/') || preg_match('#^/[A-Za-z0-9/_\-.~%]*$#', $line) !== 1) {
                continue;
            }

            $paths[$line] = $line;
            if (count($paths) >= self::MAX_LINES) {
                break;
            }
        }

        return array_values($paths);
    }

    /**
     * URLs adicionales del sitemap: rutas relativas o absolutas del mismo host.
     *
     * @return string[]
     */
    private function extraPaths(string $raw, string $base): array
    {
        $paths = [];
        $baseHost = strtolower((string) parse_url($base, PHP_URL_HOST));

        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || strlen($line) > 500) {
                continue;
            }

            if (str_contains($line, '://')) {
                $parts = parse_url($line);
                if (!is_array($parts)) {
                    continue;
                }
                $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                $host = strtolower((string) ($parts['host'] ?? ''));
                if (!in_array($scheme, ['http', 'https'], true) || $host !== $baseHost) {
                    continue;
                }
                $line = (string) ($parts['path'] ?? '');
                if ($line === '') {
                    $line = '/';
                }
            }

            if (!str_starts_with($line, '/') || preg_match('#^/[A-Za-z0-9/_\-.~%]*$#', $line) !== 1) {
                continue;
            }

            $paths[$line] = $line;
            if (count($paths) >= self::MAX_LINES) {
                break;
            }
        }

        return array_values($paths);
    }

    private function absolute(string $base, string $path): string
    {
        return rtrim($base, '/') . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
    }

    private function slug(string $slug): string
    {
        $slug = trim($slug);
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,200}$/', $slug) === 1 ? $slug : '';
    }

    private function validHost(string $host): bool
    {
        return $host !== ''
            && strlen($host) <= 253
            && preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host) === 1;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function text(string $key): string
    {
        return (string) ($this->settings->get('seo', $key) ?? '');
    }

    private function flag(string $key, bool $default): bool
    {
        $raw = $this->settings->get('seo', $key);

        return $raw === null ? $default : !in_array(strtolower($raw), ['0', 'false', 'off', ''], true);
    }
}
