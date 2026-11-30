<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Admin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Admin;

use App\Auth\AuthService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Support\Csrf;
use App\Support\Logger;
use App\Support\Market\ExtensionCatalog;
use App\Support\Market\MarketInstaller;

/**
 * Admin: catálogo de extensiones (tienda).
 */
final class MarketController extends BaseController
{
    private ExtensionCatalog $catalog;
    private MarketInstaller $installer;
    private Csrf $csrf;
    private ?Logger $logger;

    public function __construct(
        AuthService $auth,
        ExtensionCatalog $catalog,
        MarketInstaller $installer,
        Csrf $csrf,
        ?Logger $logger = null
    ) {
        parent::__construct($auth);
        $this->catalog = $catalog;
        $this->installer = $installer;
        $this->csrf = $csrf;
        $this->logger = $logger;
    }

    public function index(Request $request, Response $response): void
    {
        $result = $this->catalog->load();
        $items = $this->catalog->decorate($result['items']);

        $this->render($response, 'market/index', [
            'title' => 'Tienda de extensiones',
            'currentPage' => 'admin/market',
            'csrf' => $this->csrf->generate(),
            'items' => $items,
            'catalog_error' => $result['error'],
            'catalog_url' => $result['url'],
            'fetched_at' => $result['fetched_at'],
            'from_cache' => $result['from_cache'],
            'installed' => (string) $request->query('installed', ''),
            'updated' => $request->query('updated') === '1',
            'activated' => $request->query('activated') === '1',
            'refreshed' => $request->query('refreshed') === '1',
            'error' => (string) $request->query('error', ''),
        ]);
    }

    public function refresh(Request $request, Response $response): void
    {
        if (!$this->csrf->validate($request->input('_token', ''))) {
            $this->logger?->warning('Market refresh blocked by invalid CSRF');
            $response->redirect('/admin/market');
            return;
        }

        $this->catalog->load(true);
        $response->redirect('/admin/market?refreshed=1');
    }

    public function install(Request $request, Response $response): void
    {
        if (!$this->csrf->validate($request->input('_token', ''))) {
            $response->redirect('/admin/market?error=' . rawurlencode('Token CSRF inválido'));
            return;
        }

        $slug = strtolower(trim((string) $request->input('slug', '')));
        if ($slug === '') {
            $response->redirect('/admin/market?error=' . rawurlencode('Extensión no especificada'));
            return;
        }

        $result = $this->catalog->load();
        $item = null;
        foreach ($result['items'] as $candidate) {
            if (($candidate['slug'] ?? '') === $slug) {
                $item = $candidate;
                break;
            }
        }

        if ($item === null) {
            $response->redirect('/admin/market?error=' . rawurlencode('La extensión no está en el catálogo'));
            return;
        }

        $install = $this->installer->install($item);

        if (!$install['ok']) {
            $response->redirect('/admin/market?error=' . rawurlencode($install['error']));
            return;
        }

        $query = 'installed=' . rawurlencode($slug);
        if ($install['updated']) {
            $query .= '&updated=1';
        }
        if ($install['activated']) {
            $query .= '&activated=1';
        }

        $response->redirect('/admin/market?' . $query);
    }
}
