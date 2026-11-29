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
use App\Auth\Session;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\SettingsRepository;
use App\Repository\ThemeRepository;
use App\Support\Csrf;
use App\Support\SeoService;
use App\Support\SettingsTabs;

/**
 * Admin Settings Controller
 */
final class SettingsController extends BaseController
{
    /**
     * Claves que NO se borran si el administrador las deja vacías.
     *
     * Los campos de tipo `password` no se recargan con su valor (por
     * seguridad), así que al guardar el formulario llegan vacíos. Si se
     * guardaran tal cual, cada guardado de la configuración borraría la
     * Secret Key del captcha y el registro dejaría de funcionar.
     *
     * Para borrarlas de verdad hay que tildar el checkbox "borrar".
     *
     * @var array<string, string[]>
     */
    private const KEEP_IF_EMPTY = [
        'registration' => ['captcha_secret_key'],
        'photos' => ['cloudinary_api_secret', 'imgur_client_id'],
    ];

    private SettingsRepository $settings;
    private ThemeRepository $themes;
    private Csrf $csrf;
    private Session $session;

    public function __construct(
        AuthService $auth,
        SettingsRepository $settings,
        ThemeRepository $themes,
        Csrf $csrf,
        Session $session
    ) {
        parent::__construct($auth);
        $this->settings = $settings;
        $this->themes = $themes;
        $this->csrf = $csrf;
        $this->session = $session;
    }

    public function index(Request $request, Response $response): void
    {
        $tab = (string) $request->param('tab', 'general');
        if ($tab === '' || !SettingsTabs::isValid($tab)) {
            $response->redirect('/admin/settings');
            return;
        }

        $settings = $this->settings->getAll();
        $themes = $this->themes->getAllThemes();
        $activeTheme = $this->themes->getActiveTheme();

        $this->render($response, 'settings/index', [
            'title' => 'Configuración',
            'currentPage' => 'admin/settings',
            'settings' => $settings,
            'seo' => array_merge(SeoService::defaults(), $settings['seo'] ?? []),
            'themes' => $themes,
            'active_theme' => $activeTheme,
            'tabs' => SettingsTabs::all(),
            'active_tab' => $tab,
            'csrf' => $this->csrf->generate(),
            'flash' => $this->session->getFlash('admin_settings'),
        ]);
    }

    public function update(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        $returnTab = (string) $request->input('return_tab', 'general');
        if (!SettingsTabs::isValid($returnTab)) {
            $returnTab = 'general';
        }

        if (!$this->csrf->validate($token)) {
            $this->session->flash('admin_settings', [
                'type' => 'error',
                'message' => 'No se pudo guardar: token no válido.',
            ]);
            $response->redirect(SettingsTabs::url($returnTab));
            return;
        }

        $existing = $this->settings->getAll();

        foreach ($existing as $group => $groupSettings) {
            foreach ($groupSettings as $key => $dbValue) {
                $fieldName = $group . '_' . $key;
                $raw = $request->input($fieldName, null);

                if ($raw === null) {
                    // Un checkbox desmarcado no viaja en el POST. Los campos
                    // booleanos del panel declaran un hidden *_seen para poder
                    // distinguir "desmarcado" de "campo no mostrado".
                    if (gettype($dbValue) === 'boolean' && $request->input($fieldName . '_seen') === '1') {
                        $this->settings->set($group, $key, '0');
                    }
                    continue;
                }

                // Borrado explícito de una clave secreta (checkbox "borrar").
                if ($request->input($fieldName . '_clear') === '1') {
                    $this->settings->set($group, $key, '');
                    continue;
                }

                // Claves secretas: si viene vacía se conserva la que hay.
                if ($raw === '' && $this->keepsValueIfEmpty($group, $key) && (string) $dbValue !== '') {
                    continue;
                }

                $value = match (gettype($dbValue)) {
                    'boolean' => $raw === '1' || $raw === 'true' || $raw === 'on' ? '1' : '0',
                    'integer' => (string) (int) $raw,
                    default => $raw,
                };

                $this->settings->set($group, $key, $value);
            }
        }

        $this->session->flash('admin_settings', [
            'type' => 'success',
            'message' => 'Configuración guardada correctamente.',
        ]);
        $response->redirect(SettingsTabs::url($returnTab));
    }

    /**
     * ¿Esta clave debe conservarse cuando el administrador la deja vacía?
     */
    private function keepsValueIfEmpty(string $group, string $key): bool
    {
        return in_array($key, self::KEEP_IF_EMPTY[$group] ?? [], true);
    }
}
