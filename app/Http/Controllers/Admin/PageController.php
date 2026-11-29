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
use App\Core\ExtensionDownMigration;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\ExtensionRepository;
use App\Repository\MenuRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\ExtensionScanner;
use App\Support\Logger;
use App\Support\PackageExtractor;

final class PageController extends BaseController
{
    private ExtensionRepository $pages;
    private MenuRepository $menu;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;
    private ?Logger $logger;
    private ExtensionScanner $scanner;
    private PackageExtractor $extractor;
    private ExtensionDownMigration $downMigration;

    public function __construct(
        AuthService $auth,
        ExtensionRepository $pages,
        MenuRepository $menu,
        Csrf $csrf,
        ErrorHandler $errorHandler,
        ?Logger $logger = null,
        ?ExtensionScanner $scanner = null,
        ?PackageExtractor $extractor = null,
        ?ExtensionDownMigration $downMigration = null
    )
    {
        parent::__construct($auth);
        $this->pages = $pages;
        $this->menu = $menu;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
        $this->logger = $logger;
        $this->scanner = $scanner ?? new ExtensionScanner();
        $this->extractor = $extractor ?? new PackageExtractor($logger);
        $this->downMigration = $downMigration ?? new ExtensionDownMigration($logger);
    }

    public function index(Request $request, Response $response): void
    {
        $pages = $this->pages->getByType('page');

        $this->logger?->info("Loading pages", ['total' => count($pages)]);

        $this->render($response, 'pages/index', [
            'title' => 'Páginas',
            'pages' => $pages,
            'currentPage' => 'admin/pages',
            'csrf' => $this->csrf->generate(),
            'created' => (string) $request->query('created', ''),
            'packaged' => $request->query('packaged') === '1',
            'zip_error' => (string) $request->query('zip_error', ''),
            'zip_available' => class_exists(\ZipArchive::class),
        ]);
    }

    public function installForm(Request $request, Response $response): void
    {
        $this->render($response, 'pages/install', [
            'title' => 'Instalar Página',
            'currentPage' => 'admin/pages',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function install(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $requestedSlug = $this->sanitizeSlug($request->input('slug', ''));
        $slug = $requestedSlug;
        $zipFile = $request->file('zip_file', []);

        // Analyze the package BEFORE extracting anything to disk.
        $scan = null;
        $uploadError = null;

        if (!empty($zipFile)) {
            $uploadError = PackageExtractor::validateUpload($zipFile);
        }

        if ($uploadError !== null) {
            $this->render($response, 'pages/install', [
                'title' => 'Instalar Página',
                'currentPage' => 'admin/pages',
                'csrf' => $this->csrf->generate(),
                'errors' => [$uploadError],
            ]);
            return;
        }

        if (!empty($zipFile)) {
            $scan = $this->scanner->scanZip($zipFile['tmp_name']);
            $verdict = $this->scanner->evaluate($scan);

            if (!$verdict['allowed']) {
                $this->logger?->error('Page install blocked by security scan', [
                    'reasons' => $verdict['reasons'],
                ]);

                $this->render($response, 'pages/install', [
                    'title' => 'Instalar Página',
                    'currentPage' => 'admin/pages',
                    'csrf' => $this->csrf->generate(),
                    'scan' => $scan,
                    'blocked' => true,
                    'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $verdict['reasons'])],
                ]);
                return;
            }

            $extraction = $this->extractor->extract(
                $zipFile['tmp_name'],
                BASE_PATH . '/extends/pages',
                'page.json'
            );

            if (!$extraction['ok']) {
                $this->logger?->error('Page install failed: extraction error', [
                    'error' => $extraction['error'],
                ]);

                $this->render($response, 'pages/install', [
                    'title' => 'Instalar Página',
                    'currentPage' => 'admin/pages',
                    'csrf' => $this->csrf->generate(),
                    'scan' => $scan,
                    'errors' => [$extraction['error']],
                ]);
                return;
            }

            $slug = $extraction['slug'];

            // Si el administrador escribió otro slug, la carpeta extraída se
            // renombra para que coincida.
            if ($requestedSlug !== '' && $requestedSlug !== $slug) {
                $from = $extraction['path'];
                $to = BASE_PATH . '/extends/pages/' . $requestedSlug;

                if (is_dir($from) && !is_dir($to) && @rename($from, $to)) {
                    $slug = $requestedSlug;
                }
            }
        }

        if (empty($slug)) {
            $response->redirect('/admin/pages');
            return;
        }

        $pagePath = BASE_PATH . '/extends/pages/' . $slug;
        $jsonFile = $pagePath . '/page.json';
        if (!file_exists($jsonFile)) {
            $response->redirect('/admin/pages');
            return;
        }

        // Re-check the extracted directory: the ZIP may have been crafted to
        // pass the scan but contain different content once extracted.
        $dirScan = $this->scanner->scanDirectory($pagePath);
        $dirVerdict = $this->scanner->evaluate($dirScan);

        if (!$dirVerdict['allowed']) {
            $this->logger?->error('Page install blocked by security scan (extracted)', [
                'slug' => $slug,
                'reasons' => $dirVerdict['reasons'],
            ]);

            // Do not leave unreviewed executable code on disk.
            $this->extractor->removeDirectory($pagePath, BASE_PATH . '/extends/pages');

            $this->render($response, 'pages/install', [
                'title' => 'Instalar Página',
                'currentPage' => 'admin/pages',
                'csrf' => $this->csrf->generate(),
                'scan' => $dirScan,
                'blocked' => true,
                'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $dirVerdict['reasons'])],
            ]);
            return;
        }

        $meta = json_decode(file_get_contents($jsonFile), true);

        $existing = $this->pages->findBySlug($slug);
        if (!$existing) {
            $this->pages->create(new \App\Domain\Entities\Extension([
                'extType' => 'page',
                'slug' => $slug,
                'name' => $meta['name'] ?? $slug,
                'description' => $meta['description'] ?? '',
                'version' => $meta['version'] ?? '1.0.0',
                'author' => $meta['author'] ?? '',
                'status' => 'installed',
            ]));

            $this->logger?->info("Page installed", ['slug' => $slug, 'name' => $meta['name'] ?? $slug]);
        }

        $this->registerNavbarItems($slug, $meta);

        $migrationFile = $pagePath . '/migration/install.php';
        if (file_exists($migrationFile)) {
            $migration = require $migrationFile;
            if ($migration instanceof \App\Database\Migration) {
                $migration->up();
            }
        }

        $response->redirect('/admin/pages');
    }

    /**
     * Sanitize a page slug.
     *
     * Prevents path traversal: the slug is used to build a filesystem path
     * (BASE_PATH/extends/pages/{slug}) that is later `require`d.
     */
    private function sanitizeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9\-_]/', '', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug;
    }

    /**
     * Register the page's menu items declared in page.json.
     */
    private function registerNavbarItems(string $slug, array $meta): void
    {
        $items = [];
        if (isset($meta['menu_items']) && is_array($meta['menu_items'])) {
            foreach ($meta['menu_items'] as $it) {
                $items[] = $it;
            }
        } else {
            $items[] = ['label' => $meta['name'] ?? $slug, 'url' => '/' . ltrim($slug, '/'), 'icon' => 'link'];
        }

        foreach ($items as $it) {
            $url = $it['url'] ?? ('/' . ltrim($slug, '/'));
            if ($this->menu->findByUrl($url)) {
                continue;
            }
            $this->menu->create([
                'label' => $it['label'] ?? ($meta['name'] ?? $slug),
                'url' => $url,
                'icon' => $it['icon'] ?? 'link',
                'visibility' => 'public',
                'position' => $this->menu->getNextPosition(),
                'is_active' => 0,
                'parent_id' => null,
                'min_rank_id' => null,
            ]);
            $this->logger?->info("Page navbar item registered", ['slug' => $slug, 'url' => $url]);
        }
    }

    private function setNavbarItemActive(string $slug, bool $active): void
    {
        $url = '/' . ltrim($slug, '/');
        $item = $this->menu->findByUrl($url);

        if ($item) {
            $this->menu->update($item->id, ['is_active' => $active ? 1 : 0]);
            $this->logger?->info("Page navbar item visibility updated", ['slug' => $slug, 'url' => $url, 'is_active' => $active ? 1 : 0]);
        }
    }

    private function unregisterNavbarItems(string $slug): void
    {
        $prefix = '/' . ltrim($slug, '/');
        $items = $this->menu->getAll();
        foreach ($items as $item) {
            if ($item->url === $prefix || str_starts_with($item->url, $prefix . '/')) {
                $this->menu->delete($item->id);
                $this->logger?->info("Page navbar item removed", ['slug' => $slug, 'url' => $item->url]);
            }
        }
    }

    public function uninstall(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $slug = $this->sanitizeSlug($request->param('slug', ''));
        $page = $this->pages->findBySlug($slug);

        if ($page) {
            // El esquema solo se revierte si el admin marcó la pérdida de datos.
            if ($request->input('drop_data') === '1') {
                $result = $this->downMigration->run('page', $slug);
                if (!$result['ok']) {
                    $this->errorHandler->render($response, 500, $result['error'] ?? 'Error al revertir el esquema');
                    return;
                }
            }

            $this->pages->deleteHooks($page->id);
            $this->pages->delete($page->id);
            $this->unregisterNavbarItems($slug);
            $this->removePageDirectory($slug);
            $this->logger?->info("Page uninstalled", ['slug' => $slug, 'dropped_data' => $request->input('drop_data') === '1']);
        }

        $response->redirect('/admin/pages');
    }

    /**
     * Delete the page's files from disk.
     *
     * Without this, the page's route/index.php would keep being executed by
     * RouteLoader on every request even after the page was uninstalled.
     */
    private function removePageDirectory(string $slug): void
    {
        $path = BASE_PATH . '/extends/pages/' . $slug;

        // Safety: never delete outside extends/pages/
        $base = realpath(BASE_PATH . '/extends/pages');
        $real = realpath($path);

        if ($base === false || $real === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($real, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            if ($file->isDir() && !$file->isLink()) {
                @rmdir($file->getPathname());
            } else {
                @unlink($file->getPathname());
            }
        }

        @rmdir($real);

        $this->logger?->info("Page directory removed", ['slug' => $slug, 'path' => $real]);
    }

    public function activate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $slug = $request->param('slug', '');
        $page = $this->pages->findBySlug($slug);

        if ($page) {
            $this->pages->updateStatus($page->id, 'active');
            $this->setNavbarItemActive($slug, true);
            $this->logger?->info("Page activated", ['slug' => $slug]);
        }

        $response->redirect('/admin/pages');
    }

    public function deactivate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $slug = $request->param('slug', '');
        $page = $this->pages->findBySlug($slug);

        if ($page) {
            $this->pages->updateStatus($page->id, 'disabled');
            $this->setNavbarItemActive($slug, false);
            $this->logger?->info("Page deactivated", ['slug' => $slug]);
        }

        $response->redirect('/admin/pages');
    }

    public function edit(Request $request, Response $response): void
    {
        $slug = $request->param('slug', '');
        $page = $this->pages->findBySlug($slug);

        $this->render($response, 'pages/edit', [
            'title' => 'Editar página',
            'page' => $page,
            'slug' => $slug,
            'currentPage' => 'admin/pages/edit/' . $slug,
            'csrf' => $this->csrf->generate(),
        ]);
    }
}

