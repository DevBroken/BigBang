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
use App\Core\ThemeLoader;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\ExtensionRepository;
use App\Repository\ThemeRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\Logger;
use App\Support\PackageExtractor;
use App\Support\ThemeWhitelist;

final class ThemeController extends BaseController
{
    private ThemeRepository $themes;
    private ThemeLoader $loader;
    private ExtensionRepository $extensions;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;
    private ?Logger $logger;

    public function __construct(
        AuthService $auth,
        ThemeRepository $themes,
        ThemeLoader $loader,
        ExtensionRepository $extensions,
        Csrf $csrf,
        ErrorHandler $errorHandler,
        ?Logger $logger = null
    ) {
        parent::__construct($auth);
        $this->themes = $themes;
        $this->loader = $loader;
        $this->extensions = $extensions;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
        $this->logger = $logger;
    }

    public function activate(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $theme = $request->input('theme', '');

        if (!$this->themes->setActiveTheme($theme)) {
            $response->json($this->errorHandler->toArray(404, 'Tema no encontrado'), 404);
            return;
        }

        $response->redirect('/admin/temas');
    }

    public function details(Request $request, Response $response): void
    {
        $theme = $request->param('tema', '');
        $themes = $this->themes->getAllThemes();

        if (!isset($themes[$theme])) {
            $this->logger?->error("Theme not found", ['theme' => $theme]);
            $this->errorHandler->render($response, 404, 'Tema no encontrado');
            return;
        }

        $themeData = $themes[$theme] ?? [];

        $activeTheme = $this->themes->getActiveTheme();
        if(!isset($themeData['child'])) {
            $themeData['child'] = '';
        }

        $cssFile = $this->loader->getThemesPath() . '/' . $theme . '/assets/css/theme.css';
        $cssUrl = '/' . $theme . '/css/theme.css';
        if (!is_file($cssFile) && $themeData['child'] !== '') {
            $cssFile = $this->loader->getThemesPath() . '/' . $themeData['child'] . '/assets/css/theme.css';
            $cssUrl = '/' . $themeData['child'] . '/css/theme.css';
        }
        $cssPreview = is_file($cssFile)
            ? implode('', array_slice((array) file($cssFile), 0, 40))
            : '/* Este tema no define assets/css/theme.css */';

        $this->render($response, 'temas/details', [
            'title' => 'Detalles del Tema: ' . ($themeData['name'] ?? $theme),
            'currentPage' => 'admin/temas',
            'theme' => $themeData,
            'folder' => $theme,
            'active_theme' => $activeTheme,
            'css_file' => str_replace(BASE_PATH, '', $cssFile),
            'css_url' => $cssUrl,
            'css_preview' => $cssPreview,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function delete(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $theme = $request->input('theme', '');
        $themes = $this->themes->getAllThemes();

        if (!isset($themes[$theme])) {
            $response->json($this->errorHandler->toArray(404, 'Tema no encontrado'), 404);
            return;
        }

        if ($theme === $this->themes->getActiveTheme()) {
            $response->redirect('/admin/temas');
            return;
        }

        $themePath = $theme;

        $themesPath = BASE_PATH . '/extends/themes';

        if (is_dir($themesPath . '/' . $themePath)) {
            $this->deleteThemeDirectory($themesPath . '/' . $themePath);
        }

        // Los temas instalados desde el market también tienen registro en @extensions.
        $registered = $this->extensions->findBySlug($theme);
        if ($registered !== null) {
            $this->extensions->deleteHooks($registered->id);
            $this->extensions->delete($registered->id);
        }

        $response->redirect('/admin/temas');
    }

    public function index(Request $request, Response $response): void
    {
        $allThemes = $this->themes->getAllThemes();
        $activeTheme = $this->themes->getActiveTheme();

        $this->logger?->info("Loading themes", [
            'total' => count($allThemes),
            'active' => $activeTheme
        ]);

        $themesData = [];
        foreach($allThemes as $folder => $theme) {
            $themesData[$folder] = [
                'name' => $theme['name'] ?? $folder,
                'folder' => $folder,
                'description' => $theme['description'] ?? 'Sin descripción',
                'author' => $theme['author'] ?? $folder,
                'version' => $theme['version'] ?? '1.0.0',
                'is_active' => $activeTheme === $folder
            ];
        }

        $this->render($response, 'temas/index', [
            'title' => 'Temas',
            'currentPage' => 'admin/temas',
            'themes' => $themesData,
            'active_theme' => $activeTheme,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function subirForm(Request $request, Response $response): void
    {
        $themesConfig = require BASE_PATH . '/config/themes.php';

        $this->render($response, 'temas/new', [
            'title' => 'Subir Nuevo Tema',
            'currentPage' => 'admin/temas',
            'csrf' => $this->csrf->generate(),
            'github_options' => ThemeWhitelist::options($themesConfig),
        ]);
    }

    public function subirTema(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $file = $request->file('tema');
        $uploadError = PackageExtractor::validateUpload(is_array($file) ? $file : []);

        $this->logger?->info("Uploading theme", [
            'archivo' => is_array($file) ? ($file['name'] ?? null) : null,
            'tamano' => is_array($file) ? ($file['size'] ?? null) : null
        ]);

        if ($uploadError !== null || !is_array($file)) {
            $this->showError($response, $uploadError ?? 'Debes seleccionar un archivo ZIP');
            return;
        }

        $originalName = (string) ($file['name'] ?? '');
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'zip') {
            $this->showError($response, 'El archivo debe ser un ZIP');
            return;
        }

        $nombreZip = pathinfo($originalName, PATHINFO_FILENAME);
        $nombreClean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreZip);
        $themesPath = BASE_PATH . '/extends/themes';
        $destinationPath = $themesPath . '/' . $nombreClean;

        if (is_dir($destinationPath)) {
            $this->showError($response, "El tema '{$nombreZip}' ya existe");
            return;
        }

        $tempPath = sys_get_temp_dir() . '/' . uniqid('theme_', true) . '.zip';
        $extractPath = $themesPath . '/temp_extract_' . uniqid();
        $stagingPath = $themesPath . '/staging_' . uniqid();

        try {
            if (!move_uploaded_file((string) $file['tmp_name'], $tempPath)) {
                throw new \Exception('No se pudo mover el archivo subido');
            }

            $this->logger?->info("Theme file moved to temp", ['path' => $tempPath]);

            if (!mkdir($stagingPath, 0755, true) && !is_dir($stagingPath)) {
                throw new \Exception('No se pudo crear el directorio temporal');
            }

            $this->extractZip($tempPath, $extractPath);

            $themeData = $this->processThemeData($extractPath, [], $nombreClean);

            if (!isset($themeData['name'])) {
                $themeData['name'] = $nombreClean;
            }

            $this->saveThemeJson(dirname($stagingPath), basename($stagingPath), $themeData);
            $this->copyDirectory($extractPath, $stagingPath);

            if (!rename($stagingPath, $destinationPath)) {
                throw new \Exception('No se pudo colocar el tema en su destino final');
            }

            $this->cleanTemp($tempPath);
            $this->cleanTemp($extractPath);

            $this->logger?->info("Theme installed successfully", ['theme' => $nombreClean]);
            $this->render($response, 'temas/mensaje', [
                'title' => 'Tema Instalado',
                'mensaje' => "Tema '{$themeData['name']}' instalado correctamente"
            ]);

        } catch (\Exception $e) {
            $this->logger?->error("Theme upload error", ['error' => $e->getMessage()]);
            $this->cleanTemp($tempPath);
            $this->cleanTemp($extractPath);
            $this->cleanTemp($stagingPath);
            if (is_dir($destinationPath)) {
                $this->deleteDirectory($destinationPath);
            }
            $this->render($response, 'temas/mensaje', [
                'title' => 'Error',
                'mensaje' => 'Error al instalar el tema: ' . $e->getMessage()
            ]);
        }
    }

    public function descargarGithub(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $target = trim((string) $request->input('github_target', ''));
        $themesConfig = require BASE_PATH . '/config/themes.php';
        $resolved = $target === '' ? null : ThemeWhitelist::resolve($themesConfig, $target);

        if ($resolved === null) {
            $this->showError($response, 'Seleccioná un repositorio y una versión permitidos');
            return;
        }

        $repo = $resolved['repo'];
        $ref = $resolved['ref'];

        $this->logger?->info("Downloading theme from GitHub", [
            'repo' => $repo,
            'ref' => $ref
        ]);

        $parts = explode('/', $repo, 2);
        $owner = $parts[0];
        $repository = $parts[1];
        $nombreClean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $repository);
        $themesPath = BASE_PATH . '/extends/themes';
        $destinationPath = $themesPath . '/' . $nombreClean;

        if (is_dir($destinationPath)) {
            $this->showError($response, "El tema '{$repository}' ya existe");
            return;
        }

        $tempPath = $themesPath . '/temp_' . uniqid();
        $stagingPath = $themesPath . '/staging_' . uniqid();

        try {
            if (!mkdir($stagingPath, 0755, true) && !is_dir($stagingPath)) {
                throw new \Exception('No se pudo crear el directorio temporal');
            }

            $this->cloneGithub($owner, $repository, $ref, $tempPath);

            $themeData = $this->processThemeData($tempPath, [], $nombreClean, '', '1.0.0', $repo, $owner);

            $this->saveThemeJson(dirname($stagingPath), basename($stagingPath), $themeData);
            $this->copyDirectory($tempPath, $stagingPath);

            // Publicación atómica: recién aquí el tema aparece con su nombre final.
            if (!rename($stagingPath, $destinationPath)) {
                throw new \Exception('No se pudo colocar el tema en su destino final');
            }

            $this->cleanTemp($tempPath);

            $this->logger?->info("Theme downloaded successfully", [
                'theme' => $nombreClean,
                'repo' => $repo
            ]);

            $this->render($response, 'temas/mensaje', [
                'title' => 'Tema Descargado',
                'mensaje' => "Tema '{$repository}' descargado correctamente"
            ]);

        } catch (\Exception $e) {
            $this->logger?->error("GitHub download error", ['error' => $e->getMessage()]);
            $this->cleanTemp($tempPath);
            $this->cleanTemp($stagingPath);
            if (is_dir($destinationPath)) {
                $this->deleteDirectory($destinationPath);
            }
            $this->render($response, 'temas/mensaje', [
                'title' => 'Error',
                'mensaje' => 'Error al descargar el tema: ' . $e->getMessage()
            ]);
        }
    }

    private function copyDirectory(string $src, string $dst): void
    {
        if (!is_dir($dst)) {
            mkdir($dst, 0755, true);
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $relative = $files->getSubPathName();
            // Nunca copiar el .git del clone al tema instalado.
            if ($relative === '.git' || str_starts_with($relative, '.git' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            $path = $dst . '/' . $relative;
            if ($file->isDir()) {
                if (!is_dir($path)) {
                    mkdir($path, 0755, true);
                }
            } else {
                copy($file->getRealPath(), $path);
            }
        }
    }

    private function deleteDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileinfo) {
            if ($fileinfo->isDir()) {
                rmdir($fileinfo->getRealPath());
            } else {
                unlink($fileinfo->getRealPath());
            }
        }

        rmdir($path);
    }

    private function deleteThemeDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileinfo) {
            if ($fileinfo->isDir()) {
                rmdir($fileinfo->getRealPath());
            } else {
                unlink($fileinfo->getRealPath());
            }
        }

        rmdir($path);
    }

    private function processThemeData(string $path, array $themeData, string $nombreClean, string $descripcion = '', string $version = '1.0.0', string $repo = '', string $owner = ''): array
    {
        if (file_exists($path . '/.theme.json')) {
            $themeData = json_decode(file_get_contents($path . '/.theme.json'), true);
        } elseif (file_exists($path . '/theme.json')) {
            $themeData = json_decode(file_get_contents($path . '/theme.json'), true);
        }

        $themeData['folder'] = $nombreClean;

        if (!isset($themeData['description'])) {
            $themeData['description'] = $descripcion;
        }

        if (!isset($themeData['author'])) {
            $themeData['author'] = $owner ?: 'Usuario';
        }

        if (!isset($themeData['version'])) {
            $themeData['version'] = $version;
        }

        if (!isset($themeData['colors'])) {
            $themeData['colors'] = [
                'primary' => '#0A84FF',
                'background' => '#0D1117',
                'surface' => '#2B2F36',
                'text' => '#E7E7E7'
            ];
        }

        if (!empty($repo) && !isset($themeData['source'])) {
            $themeData['source'] = "github://{$repo}";
        }

        return $themeData;
    }

    private function saveThemeJson(string $themesPath, string $themeFolder, array $themeData): void
    {
        $jsonContent = json_encode($themeData, JSON_PRETTY_PRINT);
        file_put_contents($themesPath . '/' . $themeFolder . '/.theme.json', $jsonContent);
    }

    private function extractZip(string $zipPath, string $extractPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \Exception('No se pudo abrir el archivo ZIP');
        }
        $zip->extractTo($extractPath);
        $zip->close();
    }

    /**
     * Descarga una referencia fija (tag o commit SHA), nunca un branch.
     * El ref ya fue validado contra la whitelist antes de llegar acá.
     */
    private function cloneGithub(string $owner, string $repository, string $ref, string $tempPath): void
    {
        $url = sprintf('https://github.com/%s/%s.git', $owner, $repository);
        $commands = [
            sprintf('git init -q %s', escapeshellarg($tempPath)),
            sprintf('git -C %s remote add origin %s', escapeshellarg($tempPath), escapeshellarg($url)),
            sprintf('git -C %s fetch --depth 1 origin %s', escapeshellarg($tempPath), escapeshellarg($ref)),
            sprintf('git -C %s checkout -q FETCH_HEAD', escapeshellarg($tempPath)),
        ];

        foreach ($commands as $command) {
            $output = [];
            $returnCode = 0;
            exec($command . ' 2>&1', $output, $returnCode);

            if ($returnCode !== 0) {
                throw new \Exception('Error al descargar la versión solicitada: ' . implode("\n", $output));
            }
        }
    }

    private function cleanTemp(string $path): void
    {
        if (is_dir($path)) {
            $this->deleteDirectory($path);
        }
    }

    private function showError(Response $response, string $message): void
    {
        $this->render($response, 'temas/mensaje', [
            'title' => 'Error',
            'mensaje' => $message
        ]);
    }
}
