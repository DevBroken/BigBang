<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http;

use App\Core\ThemeLoader;
use App\Repository\MenuRepository;
use App\Support\NavbarRenderer;
use App\Smarty\BigBangExtension;
use DI\Container;
use Smarty\Smarty;

/**
 * View rendering with Smarty and theme support
 * Supports multiple areas: public, auth, dashboard
 */
final class View
{
    private Smarty $smarty;
    private ThemeLoader $themeLoader;
    private string $compileDir = '/storage/cache/compiler';
    private string $cacheDir = '/storage/cache/templates';
    private string $resourcePath;
    private string $systemPath;
    private bool $statusEnv;
    private Container $container;
    private array $pageTemplateDirs = [];

    public function __construct(
        ThemeLoader $themeLoader,
        Container $container,
        ?string $compileDir = NULL,
        ?string $cacheDir = NULL
    ) {
        $this->themeLoader  = $themeLoader;
        $this->container    = $container;
        $this->resourcePath = BASE_PATH . '/resources';
        $this->systemPath   = $this->resourcePath . '/system';
        $this->statusEnv    = ($_ENV['APP_ENV'] ?? 'production') === 'development';

        foreach (['compileDir' => $compileDir, 'cacheDir' => $cacheDir] as $key => $val) {
            $this->$key = !empty($val) ? str_replace('BASE_PATH', '', $val) : $this->$key;
        }

        $this->smarty = new Smarty();
        # Show errors
        $this->smarty->error_reporting = $this->statusEnv ? E_ALL : 0;
        # Configure Smarty caching
        $this->loadSmartyCache();
        # Escape .tpl
        $this->smarty->setEscapeHtml(true);
        $this->smarty->addExtension(new BigBangExtension());
        $this->setupTemplateDirs();
        $this->setupSecurityPolicy();
        $this->assignThemeVariables();
        $this->assignGlobalVariables();
    }

    /**
     * Configure the Smarty security policy.
     *
     * Templates coming from installed extensions (themes, pages, mods) are
     * untrusted code. Without a security policy a template could read any
     * file on the server (e.g. .env with the DB credentials) or execute
     * arbitrary PHP via {eval}.
     *
     * @see .wiki/15-auditoria-seguridad-extensiones.md (V4, V11)
     */
    private function setupSecurityPolicy(): void
    {
        $policy = new \Smarty\Security($this->smarty);

        // Only templates inside the template dirs (system + theme + pages)
        // may be included/extended. Reading anything else (e.g. ../../.env)
        // throws a Security exception.
        $policy->secure_dir = array_values(array_filter([
            $this->systemPath,
            $this->resourcePath,
            $this->themeLoader->getThemesPath(),
            $this->pagesPath(),
        ], 'is_dir'));

        // No PHP tags in templates.
        $policy->disabled_tags = ['php'];

        // Block the {eval} tag: a template must not build code at runtime.
        $policy->disabled_tags[] = 'eval';

        // Do not expose the super globals to templates.
        $policy->allow_super_globals = false;

        // Do not expose arbitrary PHP constants to templates.
        $policy->allow_constants = false;

        // Only 'file' streams are allowed (no remote fetches from templates).
        $policy->streams = ['file'];

        // Limit template nesting to avoid DoS through recursive includes.
        $policy->max_template_nesting = 32;

        $this->smarty->enableSecurity($policy);
    }

    /**
     * Path where modular pages live (extends/pages).
     */
    private function pagesPath(): string
    {
        return BASE_PATH . '/extends/pages';
    }

    /**
     * Configure Smarty directory paths and disable output caching.
     *
     * Smarty's output cache stores the fully rendered HTML of a template under a
     * single cache id. Every page of this app contains per-request data (post
     * body, comments, logged-in user, CSRF token, ...), so caching the output
     * makes the first rendered response be served to every later request until
     * it expires. That is why opening any /posts/{slug} showed the first cached
     * post instead of the requested one.
     *
     * Template compilation (which is safe and fast) stays enabled in every
     * environment; only the rendered-output cache is disabled.
     */
    private function loadSmartyCache(): void
    {
        $this->smarty->setCaching(Smarty::CACHING_OFF);

        $this->smarty->setCompileDir(BASE_PATH . $this->compileDir);
        $this->smarty->setCacheDir(BASE_PATH . $this->cacheDir);
    }

    /**
     * Render a template and return the HTML
     */
    public function render(string $template, array $data = []): string
    {
        // El View se construye antes de iniciar la sesión (lo crea el bootstrap
        // al cargar extensiones), así que el estado de auth hay que recalcularlo
        // en cada render. Sin esto, las páginas que no pasan `user` (home,
        // páginas con closures) ven el navbar sin avatar.
        $this->refreshAuthState();
        $this->smarty->assign($data);

        if (!str_contains($template, '.') && !str_contains($template, ':')) {
            $template .= '.tpl';
        }

        // Pages under extends/pages/ have their own namespace, so a template
        // named index.tpl in one page doesn't shadow the same name in another.
        $resource = $this->resolvePageTemplate($template, $data);

        // Note: Smarty::fetch()'s second argument is the output *cache id*, not
        // the compile id. Passing currentPage here made every post share one
        // cache entry. Output caching is disabled, so no cache id is needed.
        $html = $this->smarty->fetch($resource);

        // Minificar HTML: en desarrollo nunca; en producción según el ajuste
        // app.minify_html de /admin/settings (default: activo).
        if (!$this->statusEnv && $this->shouldMinifyHtml()) {
            $html = $this->minifyHtml($html);
        }

        return $html;
    }

    /**
     * Resolve a template to a page's own directory when it belongs to a page.
     */
    private function resolvePageTemplate(string $template, array $data): string
    {
        $slug = $data['currentPage'] ?? null;

        if (!is_string($slug) || $slug === '' || !isset($this->pageTemplateDirs[$slug])) {
            return $template;
        }

        // Only simple names are page-scoped (no subpaths, no resource prefixes)
        if (str_contains($template, '/') || str_contains($template, ':')) {
            return $template;
        }

        $file = $this->pageTemplateDirs[$slug] . '/' . $template;

        return file_exists($file) ? $file : $template;
    }

    private function shouldMinifyHtml(): bool
    {
        try {
            $raw = $this->container->get(\App\Repository\SettingsRepository::class)->get('app', 'minify_html');

            return $raw === null || $raw === '1';
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Minify HTML output - removes unnecessary whitespace
     * Preserves content inside <pre>, <textarea>, <script>, <style>
     */
    private function minifyHtml(string $html): string
    {
        // Protect content that should not be minified
        $protected = [];
        $placeholder = '___MINIFY_PROTECTED_%d___';

        $html = preg_replace_callback(
            '/<(pre|textarea|script|style)[^>]*>.*?<\/\1>/is',
            function ($matches) use (&$protected, $placeholder) {
                $index = count($protected);
                $protected[] = $matches[0];
                return sprintf($placeholder, $index);
            },
            $html
        );

        // Remove whitespace between tags
        $html = preg_replace('/>\s+</', '><', $html);

        // Collapse multiple whitespace to single space (but not newlines in attributes)
        $html = preg_replace('/\s{2,}/', ' ', $html);

        // Remove leading/trailing whitespace on lines
        $html = preg_replace('/^\s+|\s+$/m', '', $html);

        // Restore protected content
        foreach ($protected as $index => $content) {
            $html = str_replace(sprintf($placeholder, $index), $content, $html);
        }

        return $html;
    }

    /**
     * Get Smarty instance for advanced usage
     */
    public function getSmarty(): Smarty
    {
        return $this->smarty;
    }

    /**
     * Add a template directory at runtime (e.g. for page modules).
     * Added directories have higher priority than theme defaults.
     */
    public function addTemplateDir(string $path, ?string $key = null): void
    {
        $dirs = $this->smarty->getTemplateDir();
        $dirs = is_array($dirs) ? $dirs : [$dirs];

        if ($key !== null) {
            $dirs[$key] = $path;
        } else {
            // Insert after system dirs but before theme
            array_unshift($dirs, $path);
        }

        $this->smarty->setTemplateDir($dirs);
    }

    /**
     * Register a page's templates directory, isolated by page slug.
     *
     * Each page gets its own namespace so templates with the same name
     * (e.g. index.tpl) in different pages don't collide.
     */
    public function registerPageTemplates(string $slug, string $path): void
    {
        $this->pageTemplateDirs[$slug] = $path;
    }

    /**
     * Get theme loader
     */
    public function getThemeLoader(): ThemeLoader
    {
        return $this->themeLoader;
    }

    /**
     * Setup template directories with theme inheritance
     * Priority: system/auth > system/dashboard > system/shared > system/installer > theme > parent theme > default theme
     */
    private function setupTemplateDirs(): void
    {
        $dirs = [];

        // System templates (highest priority for auth/dashboard)
        $dirs[] = $this->systemPath . '/auth/templates';
        $dirs[] = $this->systemPath . '/dashboard/templates';
        $dirs[] = $this->systemPath . '/dashboard/layout';
        $dirs[] = $this->systemPath . '/shared';
        $dirs[] = $this->systemPath . '/shared/layout';
        $dirs[] = $this->systemPath . '/shared/templates';
        $dirs[] = $this->resourcePath . '/components';
        $dirs[] = $this->systemPath . '/installer/templates';  // Installer templates

        // Active theme templates (public area)
        $activeThemePath = $this->themeLoader->getThemesPath() . '/' . $this->themeLoader->getActiveTheme() . '/templates';
        if (is_dir($activeThemePath)) {
            $dirs[] = $activeThemePath;
        }

        // Parent theme templates (if child theme)
        if ($this->themeLoader->isChildTheme()) {
            $parentTheme = $this->themeLoader->getConfig()['child'];
            $parentThemePath = $this->themeLoader->getThemesPath() . '/' . $parentTheme . '/templates';
            if (is_dir($parentThemePath)) {
                $dirs[] = $parentThemePath;
            }
        }

        // Default theme templates (fallback)
        $defaultThemePath = $this->themeLoader->getThemesPath() . '/default/templates';
        if (is_dir($defaultThemePath) && !in_array($defaultThemePath, $dirs)) {
            $dirs[] = $defaultThemePath;
        }

        $this->smarty->setTemplateDir($dirs);
    }

    /**
     * Assign theme variables to all templates
     */
    private function assignThemeVariables(): void
    {
        $config = $this->themeLoader->getConfig();
        $colors = $config['colors'] ?? [];
        $cssVariables = $this->themeLoader->getCssVariables();

        $this->smarty->assign('theme', $config);
        $this->smarty->assign('theme_colors', $colors);
        $this->smarty->assign('theme_css_variables', $cssVariables);
        $this->smarty->assign('active_theme', $this->themeLoader->getActiveTheme());
    }

    /**
     * Assign global variables available in all templates
     */
    private function assignGlobalVariables(): void
    {
        $html = new \App\Support\Html();

        $this->smarty->assign('baseUrl', function (string $path = '/') use ($html) {
            return $html->url($path);
        });

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $page = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $page = trim($page, '/');
        $pageName = $page === '' ? 'home' : explode('/', $page)[0];
        $this->smarty->assign('currentPage', $pageName);

        $this->smarty->assign('html', $html);
        $this->smarty->assign('site_name', $_ENV['APP_NAME'] ?? 'BigBang');
        $this->smarty->assign('site_url', $html->url('/'));

        // Google Analytics: solo se inyecta un ID con formato válido. El valor
        // del panel se guarda en app.google_analytics_id.
        try {
            $rawId = trim((string) ($this->container->get(\App\Repository\SettingsRepository::class)
                ->get('app', 'google_analytics_id') ?? ''));
            $valid = preg_match('/^(G-[A-Z0-9]{8,12}|UA-[0-9]+-[0-9]+|GTM-[A-Z0-9]+)$/i', $rawId) === 1;
            $this->smarty->assign('google_analytics_id', $valid ? $rawId : '');
        } catch (\Exception $e) {
            $this->smarty->assign('google_analytics_id', '');
        }

        // Meta tags de verificación configuradas en /admin/settings → SEO.
        try {
            $this->smarty->assign('verification_tags', $this->container->get(\App\Support\SeoService::class)->verificationTags());
        } catch (\Exception $e) {
            $this->smarty->assign('verification_tags', []);
        }

        // CSRF token global para scripts (meta[name="csrf-token"]) y para los
        // formularios de los componentes del layout (navbar, comentarios, etc.).
        // Es el mismo token por sesión que validan los controladores; no se
        // regenera acá. Antes solo existía $csrf_token, por lo que el form de
        // logout del navbar enviaba un token vacío en las páginas cuyo
        // controlador no pasaba 'csrf' explícitamente (p. ej. el home).
        try {
            $token = $this->container->get(\App\Support\Csrf::class)->generate();
            $this->smarty->assign('csrf_token', $token);
            $this->smarty->assign('csrf', $token);
        } catch (\Exception $e) {
            $this->smarty->assign('csrf_token', '');
            $this->smarty->assign('csrf', '');
        }

        $this->refreshAuthState();

        // Permisos granulares del usuario actual para el panel admin
        // (el sidebar muestra solo las secciones que el rol puede abrir).
        try {
            $auth = $this->container->get(\App\Auth\AuthService::class);
            $permissions = $auth->currentPermissions();
            $this->smarty->assign('admin_permissions', $permissions);
            $this->smarty->assign('admin_can', [
                'access' => in_array('admin.access', $permissions, true),
                'users' => in_array('admin.users', $permissions, true),
                'posts' => in_array('admin.posts', $permissions, true),
                'photos' => in_array('admin.photos', $permissions, true) || $auth->hasRoleLevel(2),
                'categories' => in_array('admin.categories', $permissions, true),
                'roles' => in_array('admin.roles', $permissions, true),
                'ranks' => in_array('admin.ranks', $permissions, true),
                'settings' => in_array('admin.settings', $permissions, true),
                'themes' => in_array('admin.themes', $permissions, true),
                'reports' => in_array('admin.reports', $permissions, true) || $auth->hasRoleLevel(2),
                'superadmin' => $auth->hasRoleLevel(3),
                // Moderador (2) o administrador (3): ve translúcido lo oculto.
                'staff' => $auth->hasRoleLevel(2),
            ]);
            try {
                $this->smarty->assign(
                    'admin_reports_pending',
                    (in_array('admin.reports', $permissions, true) || $auth->hasRoleLevel(2))
                        ? $this->container->get(\App\Repository\ReportRepository::class)->countByStatus('pending')
                        : 0
                );
            } catch (\Throwable) {
                $this->smarty->assign('admin_reports_pending', 0);
            }
        } catch (\Throwable) {
            $this->smarty->assign('admin_permissions', []);
            $this->smarty->assign('admin_can', []);
        }
    }

    /**
     * Recalcula usuario, permisos y menú con la sesión ya iniciada.
     */
    private function refreshAuthState(): void
    {
        try {
            $auth = $this->container->get(\App\Auth\AuthService::class);
            $member = $auth->user();
            $this->smarty->assign('user', $member ? \App\Support\MemberFormatter::toArray($member) : null);
            $this->smarty->assign('isLoggedIn', $auth->isLoggedIn());
        } catch (\Exception $e) {
            $this->smarty->assign('user', null);
            $this->smarty->assign('isLoggedIn', false);
        }

        try {
            $db = $this->container->get(\App\Database\DatabaseInterface::class);
            $menuRepo = new MenuRepository($db);
            $auth = $this->container->get(\App\Auth\AuthService::class);
            $navbar = new NavbarRenderer($menuRepo, $auth);
            $this->smarty->assign('menu_items', $navbar->getFilteredItems());
        } catch (\Exception $e) {
            $this->smarty->assign('menu_items', []);
        }
    }

}
