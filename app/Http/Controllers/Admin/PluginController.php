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
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\ExtensionScanner;
use App\Support\Logger;
use App\Support\PackageExtractor;

/**
 * Admin: Plugins management
 *
 * Un plugin es como un mod, pero vive en `extends/plugins/` y su manifiesto
 * es `plugin.json`. Se instala por el mismo flujo vigilado que los mods:
 * análisis de seguridad → extracción → registro en la base.
 */
final class PluginController extends BaseController
{
    /** Carpeta donde viven los plugins. */
    private const EXTENSION_DIR = 'plugins';

    /** Manifiesto del plugin. */
    private const MANIFEST = 'plugin.json';

    private ExtensionRepository $plugins;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;
    private ?Logger $logger;
    private ExtensionScanner $scanner;
    private PackageExtractor $extractor;
    private ExtensionDownMigration $downMigration;

    public function __construct(
        AuthService $auth,
        ExtensionRepository $plugins,
        Csrf $csrf,
        ErrorHandler $errorHandler,
        ?Logger $logger = null,
        ?ExtensionScanner $scanner = null,
        ?PackageExtractor $extractor = null,
        ?ExtensionDownMigration $downMigration = null
    )
    {
        parent::__construct($auth);
        $this->plugins = $plugins;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
        $this->logger = $logger;
        $this->scanner = $scanner ?? new ExtensionScanner();
        $this->extractor = $extractor ?? new PackageExtractor($logger);
        $this->downMigration = $downMigration ?? new ExtensionDownMigration($logger);
    }

    public function index(Request $request, Response $response): void
    {
        $this->render($response, 'plugins/index', [
            'title' => 'Plugins',
            'plugins' => $this->plugins->getByType('plugin'),
            'currentPage' => 'admin/plugins',
            'csrf' => $this->csrf->generate(),
            'install_diagnostics' => $this->getInstallDiagnostics(),
            'created' => (string) $request->query('created', ''),
            'packaged' => $request->query('packaged') === '1',
            'zip_error' => (string) $request->query('zip_error', ''),
            'zip_available' => class_exists(\ZipArchive::class),
        ]);
    }

    /**
     * Install a plugin from a ZIP package.
     *
     * The package is analyzed before anything is written to disk or executed.
     */
    public function install(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $zipFile = $request->file('zip_file', []);
        $uploadError = PackageExtractor::validateUpload(is_array($zipFile) ? $zipFile : []);

        if ($uploadError !== null) {
            $this->render($response, 'plugins/index', [
                'title' => 'Plugins',
                'plugins' => $this->plugins->getByType('plugin'),
                'currentPage' => 'admin/plugins',
                'csrf' => $this->csrf->generate(),
                'install_diagnostics' => $this->getInstallDiagnostics(),
                'errors' => [$uploadError],
            ]);
            return;
        }

        // Analyze the package BEFORE extracting it.
        $scan = $this->scanner->scanZip($zipFile['tmp_name']);
        $verdict = $this->scanner->evaluate($scan);

        if (!$verdict['allowed']) {
            $this->logger?->error('Plugin install blocked by security scan', [
                'reasons' => $verdict['reasons'],
            ]);

            $this->render($response, 'plugins/index', [
                'title' => 'Plugins',
                'plugins' => $this->plugins->getByType('plugin'),
                'currentPage' => 'admin/plugins',
                'csrf' => $this->csrf->generate(),
                'install_diagnostics' => $this->getInstallDiagnostics(),
                'scan' => $scan,
                'blocked' => true,
                'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $verdict['reasons'])],
            ]);
            return;
        }

        $extraction = $this->extractor->extract(
            $zipFile['tmp_name'],
            BASE_PATH . '/extends/' . self::EXTENSION_DIR,
            self::MANIFEST
        );

        if (!$extraction['ok']) {
            $this->logger?->error('Plugin install failed: extraction error', [
                'error' => $extraction['error'],
            ]);

            $this->render($response, 'plugins/index', [
                'title' => 'Plugins',
                'plugins' => $this->plugins->getByType('plugin'),
                'currentPage' => 'admin/plugins',
                'csrf' => $this->csrf->generate(),
                'install_diagnostics' => $this->getInstallDiagnostics(),
                'scan' => $scan,
                'errors' => [$extraction['error']],
            ]);
            return;
        }

        $slug = $extraction['slug'];
        $pluginPath = $extraction['path'];

        // Re-check the extracted directory.
        $dirScan = $this->scanner->scanDirectory($pluginPath);
        $dirVerdict = $this->scanner->evaluate($dirScan);

        if (!$dirVerdict['allowed']) {
            $this->logger?->error('Plugin install blocked by security scan (extracted)', [
                'slug' => $slug,
                'reasons' => $dirVerdict['reasons'],
            ]);

            // Do not leave unreviewed executable code on disk.
            $this->extractor->removeDirectory($pluginPath, BASE_PATH . '/extends/' . self::EXTENSION_DIR);

            $this->render($response, 'plugins/index', [
                'title' => 'Plugins',
                'plugins' => $this->plugins->getByType('plugin'),
                'currentPage' => 'admin/plugins',
                'csrf' => $this->csrf->generate(),
                'install_diagnostics' => $this->getInstallDiagnostics(),
                'scan' => $dirScan,
                'blocked' => true,
                'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $dirVerdict['reasons'])],
            ]);
            return;
        }

        $meta = [];
        $jsonFile = $pluginPath . '/' . self::MANIFEST;

        if (file_exists($jsonFile)) {
            $meta = json_decode(file_get_contents($jsonFile), true) ?: [];
        }

        if (!$this->plugins->findBySlug($slug)) {
            $this->plugins->create(new \App\Domain\Entities\Extension([
                'extType' => 'plugin',
                'slug' => $slug,
                'name' => $meta['name'] ?? $slug,
                'description' => $meta['description'] ?? '',
                'version' => $meta['version'] ?? '1.0.0',
                'author' => $meta['author'] ?? '',
                'status' => 'installed',
            ]));
        }

        // Registra los hooks declarados en el manifiesto.
        $extension = $this->plugins->findBySlug($slug);

        if ($extension) {
            $this->plugins->syncHooks($extension->id, is_array($meta['hooks'] ?? null) ? $meta['hooks'] : []);
        }

        $this->logger?->info('Plugin installed', ['slug' => $slug]);

        $response->redirect('/admin/plugins');
    }

    public function activate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/plugins');
            return;
        }

        $slug = $request->param('slug', '');
        $plugin = $this->plugins->findBySlug($slug);

        if ($plugin && $plugin->extType === 'plugin') {
            $this->plugins->updateStatus($plugin->id, 'active');
            $this->logger?->info('Plugin activated', ['slug' => $slug]);
        }

        $response->redirect('/admin/plugins');
    }

    public function deactivate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/plugins');
            return;
        }

        $slug = $request->param('slug', '');
        $plugin = $this->plugins->findBySlug($slug);

        if ($plugin && $plugin->extType === 'plugin') {
            $this->plugins->updateStatus($plugin->id, 'disabled');
            $this->logger?->info('Plugin deactivated', ['slug' => $slug]);
        }

        $response->redirect('/admin/plugins');
    }

    public function uninstall(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/plugins');
            return;
        }

        $slug = $request->param('slug', '');
        $plugin = $this->plugins->findBySlug($slug);

        if ($plugin && $plugin->extType === 'plugin') {
            if ($request->input('drop_data') === '1') {
                $result = $this->downMigration->run('plugin', $slug);
                if (!$result['ok']) {
                    $this->errorHandler->render($response, 500, $result['error'] ?? 'Error al revertir el esquema');
                    return;
                }
            }

            $this->plugins->deleteHooks($plugin->id);
            $this->plugins->delete($plugin->id);
            $this->logger?->info('Plugin uninstalled', ['slug' => $slug, 'dropped_data' => $request->input('drop_data') === '1']);
        }

        $response->redirect('/admin/plugins');
    }

    /**
     * Estado del entorno de instalación (sirve para diagnosticar en hosting
     * con restricciones, como InfinityFree).
     *
     * @return array<string, mixed>
     */
    private function getInstallDiagnostics(): array
    {
        $destination = BASE_PATH . '/extends/' . self::EXTENSION_DIR;

        return [
            'zip_extension' => class_exists(\ZipArchive::class),
            'destination' => $destination,
            'destination_exists' => is_dir($destination),
            'destination_writable' => is_dir($destination) && is_writable($destination),
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'post_max_size' => (string) ini_get('post_max_size'),
            'open_basedir' => (string) ini_get('open_basedir'),
        ];
    }
}
