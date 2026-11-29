<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Support\SeoService;

/**
 * Sirve robots.txt y sitemap.xml con la URL del sitio actual.
 */
final class SeoController
{
    private SeoService $seo;

    public function __construct(SeoService $seo)
    {
        $this->seo = $seo;
    }

    public function robots(Request $request, Response $response): void
    {
        $body = $this->seo->robots($request);

        if ($body === null) {
            $response->status(404)->text('');
            return;
        }

        $response->text($body)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(Request $request, Response $response): void
    {
        $body = $this->seo->sitemap($request);

        if ($body === null) {
            $response->status(404)->text('');
            return;
        }

        $response->text($body)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
