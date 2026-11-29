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
use App\Core\WidgetRegistry;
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
 * Admin: Mods/Widgets management
 */
final class ModController extends BaseController
{
    private ExtensionRepository $mods;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;
    private ?Logger $logger;
    private ExtensionScanner $scanner;
    private WidgetRegistry $widgets;
    private PackageExtractor $extractor;
    private ExtensionDownMigration $downMigration;

    public function __construct(
        AuthService $auth,
        ExtensionRepository $mods,
        Csrf $csrf,
        ErrorHandler $errorHandler,
        WidgetRegistry $widgets,
        ?Logger $logger = null,
        ?ExtensionScanner $scanner = null,
        ?PackageExtractor $extractor = null,
        ?ExtensionDownMigration $downMigration = null
    )
    {
        parent::__construct($auth);
        $this->mods = $mods;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
        $this->logger = $logger;
        $this->scanner = $scanner ?? new ExtensionScanner();
        $this->widgets = $widgets;
        $this->extractor = $extractor ?? new PackageExtractor($logger);
        $this->downMigration = $downMigration ?? new ExtensionDownMigration($logger);
    }

    public function index(Request $request, Response $response): void
    {
        $this->render($response, 'mods/index', [
            'title' => 'Mods',
            'mods' => $this->mods->getByType('mod'),
            'currentPage' => 'admin/mods',
            'csrf' => $this->csrf->generate(),
            'created' => (string) $request->query('created', ''),
            'packaged' => $request->query('packaged') === '1',
            'zip_error' => (string) $request->query('zip_error', ''),
            'zip_available' => class_exists(\ZipArchive::class),
        ]);
    }

    /**
     * Formulario de instalación, separado del listado (como /admin/pages).
     */
    public function installForm(Request $request, Response $response): void
    {
        $this->renderInstallForm($response);
    }

    /**
     * Gestión de widgets por zona, separada del listado de mods.
     */
    public function widgets(Request $request, Response $response): void
    {
        $this->render($response, 'mods/widgets', [
            'title' => 'Widgets',
            'currentPage' => 'admin/mods/widgets',
            'csrf' => $this->csrf->generate(),
            'widget_zones' => $this->widgets->getAdminZones(),
        ]);
    }

    /**
     * Install a mod from a ZIP package.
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
            $this->renderInstallForm($response, ['errors' => [$uploadError]]);
            return;
        }

        // Analyze the package BEFORE extracting it.
        $scan = $this->scanner->scanZip($zipFile['tmp_name']);
        $verdict = $this->scanner->evaluate($scan);

        if (!$verdict['allowed']) {
            $this->logger?->error('Mod install blocked by security scan', [
                'reasons' => $verdict['reasons'],
            ]);

            $this->renderInstallForm($response, [
                'scan' => $scan,
                'blocked' => true,
                'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $verdict['reasons'])],
            ]);
            return;
        }

        $extraction = $this->extractor->extract(
            $zipFile['tmp_name'],
            BASE_PATH . '/extends/mods',
            'mod.json'
        );

        if (!$extraction['ok']) {
            $this->logger?->error('Mod install failed: extraction error', [
                'error' => $extraction['error'],
                'file' => $zipFile['name'] ?? '',
            ]);

            $this->renderInstallForm($response, [
                'scan' => $scan,
                'errors' => [$extraction['error']],
            ]);
            return;
        }

        $slug = $extraction['slug'];
        $modPath = $extraction['path'];
        $dirScan = $this->scanner->scanDirectory($modPath);
        $dirVerdict = $this->scanner->evaluate($dirScan);

        if (!$dirVerdict['allowed']) {
            $this->logger?->error('Mod install blocked by security scan (extracted)', [
                'slug' => $slug,
                'reasons' => $dirVerdict['reasons'],
            ]);

            // Do not leave unreviewed executable code on disk.
            $this->extractor->removeDirectory($modPath, BASE_PATH . '/extends/mods');

            $this->renderInstallForm($response, [
                'scan' => $dirScan,
                'blocked' => true,
                'errors' => ['El paquete fue bloqueado por el análisis de seguridad: ' . implode('; ', $dirVerdict['reasons'])],
            ]);
            return;
        }

        $meta = [];
        $jsonFile = $modPath . '/mod.json';

        if (file_exists($jsonFile)) {
            $meta = json_decode(file_get_contents($jsonFile), true) ?: [];
        }

        if (!$this->mods->findBySlug($slug)) {
            $this->mods->create(new \App\Domain\Entities\Extension([
                'extType' => 'mod',
                'slug' => $slug,
                'name' => $meta['name'] ?? $slug,
                'description' => $meta['description'] ?? '',
                'version' => $meta['version'] ?? '1.0.0',
                'author' => $meta['author'] ?? '',
                'status' => 'installed',
            ]));
        }

        // Registra los hooks declarados en el manifiesto (posición, label, etc.).
        $extension = $this->mods->findBySlug($slug);

        if ($extension) {
            $this->mods->syncHooks($extension->id, is_array($meta['hooks'] ?? null) ? $meta['hooks'] : []);
        }

        $this->logger?->info('Mod installed', ['slug' => $slug]);

        $response->redirect('/admin/mods');
    }

    /**
     * @param array<string, mixed> $extra Datos adicionales (errores, scan, blocked).
     */
    private function renderInstallForm(Response $response, array $extra = []): void
    {
        $this->render($response, 'mods/install', array_merge([
            'title' => 'Instalar Mod',
            'currentPage' => 'admin/mods/install',
            'csrf' => $this->csrf->generate(),
            'install_diagnostics' => $this->getInstallDiagnostics(),
        ], $extra));
    }

    /**
     * Estado del entorno de instalación (sirve para diagnosticar en hosting
     * con restricciones, como InfinityFree).
     *
     * @return array<string, mixed>
     */
    private function getInstallDiagnostics(): array
    {
        $destination = BASE_PATH . '/extends/mods';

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

    public function activate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/mods');
            return;
        }

        $slug = $request->param('slug', '');
        $mod = $this->mods->findBySlug($slug);
        if ($mod) {
            $this->mods->updateStatus($mod->id, 'active');

            // Un mod actualizado puede declarar hooks en nuevas zonas: se
            // resincronizan desde su manifiesto al activarlo.
            $manifestPath = BASE_PATH . '/extends/mods/' . $mod->slug . '/mod.json';
            if (is_file($manifestPath)) {
                $meta = json_decode((string) file_get_contents($manifestPath), true);
                if (is_array($meta)) {
                    $this->mods->syncHooks(
                        $mod->id,
                        is_array($meta['hooks'] ?? null) ? $meta['hooks'] : []
                    );
                }
            }

            $this->logger?->info('Mod activated', ['slug' => $slug]);
        }
        $response->redirect('/admin/mods');
    }

    public function deactivate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/mods');
            return;
        }

        $slug = $request->param('slug', '');
        $mod = $this->mods->findBySlug($slug);
        if ($mod) {
            $this->mods->updateStatus($mod->id, 'disabled');
            $this->logger?->info('Mod deactivated', ['slug' => $slug]);
        }
        $response->redirect('/admin/mods');
    }

    public function uninstall(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/mods');
            return;
        }

        $slug = $request->param('slug', '');
        $mod = $this->mods->findBySlug($slug);
        if ($mod) {
            if ($request->input('drop_data') === '1') {
                $result = $this->downMigration->run('mod', $slug);
                if (!$result['ok']) {
                    $this->errorHandler->render($response, 500, $result['error'] ?? 'Error al revertir el esquema');
                    return;
                }
            }

            $this->mods->deleteHooks($mod->id);
            $this->mods->delete($mod->id);
            $this->logger?->info('Mod uninstalled', ['slug' => $slug, 'dropped_data' => $request->input('drop_data') === '1']);
        }
        $response->redirect('/admin/mods');
    }

    /**
     * Sube o baja un widget dentro de una zona.
     */
    public function moveWidget(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/mods/widgets');
            return;
        }

        $zone = (string) $request->input('zone', WidgetRegistry::HOME_ZONE);
        $key = (string) $request->input('key', '');
        $direction = (string) $request->input('direction', 'up');

        if (!in_array($direction, ['up', 'down'], true)) {
            $direction = 'up';
        }

        if ($key !== '' && $this->widgets->move($key, $direction, $zone)) {
            $this->logger?->info('Widget moved', ['zone' => $zone, 'key' => $key, 'direction' => $direction]);
        }

        $response->redirect('/admin/mods/widgets');
    }

    /**
     * Activa o desactiva un widget en una zona.
     *
     * Así se puede "agregar" un widget existente (del tema o de un mod) a
     * Posts, Perfil o cualquier página instalada sin editar manifiestos.
     */
    public function toggleWidget(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/mods/widgets');
            return;
        }

        $zone = (string) $request->input('zone', WidgetRegistry::HOME_ZONE);
        $key = (string) $request->input('key', '');

        if ($key !== '' && $this->widgets->toggle($key, $zone)) {
            $this->logger?->info('Widget toggled', [
                'zone' => $zone,
                'key' => $key,
                'enabled' => $this->widgets->isEnabled($key, $zone),
            ]);
        }

        $response->redirect('/admin/mods/widgets');
    }
}