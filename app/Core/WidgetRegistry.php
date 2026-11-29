<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Core;

use App\Repository\ExtensionRepository;
use App\Repository\SettingsRepository;
use App\Support\Logger;

/**
 * Registro de widgets por zonas.
 *
 * Una "zona" es el nombre de un hook donde se pueden mostrar widgets. Las
 * zonas conocidas son:
 *
 *  - `home.sidebar`              → columna lateral del home
 *  - `posts.sidebar`             → columna lateral dePosts
 *  - `perfil.sidebar`            → columna lateral del perfil
 *  - `page.<slug>.sidebar`       → columna lateral de una página instalada
 *                                  (p. ej. `page.comunidades.sidebar`)
 *
 * Hay dos tipos de widget:
 *
 *  1. Los del tema (declarados en `.theme.json`), que se renderizan con
 *     plantillas Smarty.
 *  2. Los de los mods, que devuelven HTML desde un hook.
 *
 * Un widget puede ser:
 *  - `global`: se registra con el hook `home.sidebar` (o sin `zone` en el
 *    tema) y se puede activar en cualquier zona desde el panel de admin.
 *  - `zone`: se registra con el hook de una zona concreta (o con `zone`/
 *    `zones` en `.theme.json`) y solo pertenece a esa zona.
 *
 * El orden y los widgets activos se guardan en `settings` por zona:
 *
 *  - `home` / `sidebar_widgets`  → orden del home (clave histórica)
 *  - `widgets` / `order_<zona>`   → orden del resto de zonas
 *  - `widgets` / `enabled_<zona>` → widgets activados en cada zona (JSON)
 *
 * Posiciones declaradas en el manifiesto: `first`, `last`, `before:<clave>`
 * y `after:<clave>`.
 *
 * @see .wiki/17-widgets-y-posiciones.md
 */
final class WidgetRegistry
{
    /** Zona histórica del home. */
    public const HOME_ZONE = 'home.sidebar';
    public const POSTS_ZONE = 'posts.sidebar';
    public const PROFILE_ZONE = 'perfil.sidebar';

    /** Prefijo/sufijo de las zonas de páginas instaladas. */
    public const PAGE_ZONE_PREFIX = 'page.';
    public const PAGE_ZONE_SUFFIX = '.sidebar';

    /** @deprecated Usar HOME_ZONE. Se mantiene por compatibilidad. */
    public const SIDEBAR_HOOK = self::HOME_ZONE;

    /** Clave histórica donde se guardaba el orden del home. */
    public const SETTINGS_GROUP = 'home';
    public const SETTINGS_KEY = 'sidebar_widgets';

    /** Grupo de settings de las zonas nuevas. */
    private const ZONE_SETTINGS_GROUP = 'widgets';

    /** @var array<string, string> */
    private const STATIC_ZONES = [
        self::HOME_ZONE => 'Home (barra lateral)',
        self::POSTS_ZONE => 'Posts (barra lateral)',
        self::PROFILE_ZONE => 'Perfil (barra lateral)',
    ];

    private SettingsRepository $settings;
    private ExtensionRepository $extensions;
    private ThemeLoader $themeLoader;
    private HookManager $hooks;
    private ?Logger $logger;

    /** @var array<string, array<string, array<string, mixed>>> */
    private array $widgetCache = [];

    /** @var array<string, string[]> */
    private array $orderCache = [];

    /** @var array<string, string[]> */
    private array $enabledCache = [];

    public function __construct(
        SettingsRepository $settings,
        ExtensionRepository $extensions,
        ThemeLoader $themeLoader,
        HookManager $hooks,
        ?Logger $logger = null
    ) {
        $this->settings = $settings;
        $this->extensions = $extensions;
        $this->themeLoader = $themeLoader;
        $this->hooks = $hooks;
        $this->logger = $logger;
    }

    /**
     * Zonas disponibles: las fijas del sistema + una por página instalada.
     *
     * @return array<string, string> zone => etiqueta legible
     */
    public function getZones(): array
    {
        $zones = self::STATIC_ZONES;

        foreach ($this->extensions->getByType('page') as $page) {
            $status = $page->status ?? null;
            if ($status !== null && $status !== 'active') {
                continue;
            }

            $slug = trim((string) ($page->slug ?? ''));
            if ($slug === '') {
                continue;
            }

            $zone = self::pageZone($slug);
            $zones[$zone] = 'Página: ' . ((string) ($page->name ?? '') !== '' ? $page->name : $slug);
        }

        return $zones;
    }

    /**
     * Nombre de la zona lateral de una página instalada.
     */
    public static function pageZone(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9_-]/', '', $slug) ?? '';

        return self::PAGE_ZONE_PREFIX . $slug . self::PAGE_ZONE_SUFFIX;
    }

    public static function pageSlugFromZone(string $zone): ?string
    {
        $prefix = self::PAGE_ZONE_PREFIX;
        $suffix = self::PAGE_ZONE_SUFFIX;

        if (!str_starts_with($zone, $prefix) || !str_ends_with($zone, $suffix)) {
            return null;
        }

        $slug = substr($zone, strlen($prefix), -strlen($suffix));

        return preg_match('/^[a-z0-9_-]+$/', $slug) === 1 ? $slug : null;
    }

    public static function isValidZone(string $zone): bool
    {
        return isset(self::STATIC_ZONES[$zone]) || self::pageSlugFromZone($zone) !== null;
    }

    /**
     * Widgets disponibles en una zona, indexados por clave.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getWidgets(?string $zone = null): array
    {
        $zone = $this->normalizeZone($zone);

        if (isset($this->widgetCache[$zone])) {
            return $this->widgetCache[$zone];
        }

        $widgets = [];

        // 1) Widgets del tema.
        foreach ($this->themeDefinitions($zone) as [$definition, $scope]) {
            $key = trim((string) ($definition['key'] ?? ''));
            if ($key === '') {
                $key = 'theme_widget_' . count($widgets);
            }

            // Una definición concreta de zona gana a la global con la misma clave.
            if (isset($widgets[$key]) && $widgets[$key]['scope'] === 'global' && $scope === 'zone') {
                // se reemplaza abajo
            } elseif (isset($widgets[$key])) {
                continue;
            }

            $widgets[$key] = [
                'key' => $key,
                'label' => (string) ($definition['label'] ?? $key),
                'type' => 'theme',
                'template' => (string) ($definition['template'] ?? ''),
                'position' => (string) ($definition['position'] ?? 'last'),
                'priority' => (int) ($definition['priority'] ?? 0),
                'group' => 0,
                'source' => 'theme',
                'slug' => null,
                'scope' => $scope,
            ];
        }

        // 2) Widgets de los mods. Primero los globales (hook home.sidebar) y
        //    después los específicos de la zona, que pueden reemplazarlos.
        $hookSources = $zone === self::HOME_ZONE
            ? [[self::HOME_ZONE, 'global']]
            : [[self::HOME_ZONE, 'global'], [$zone, 'zone']];

        foreach ($hookSources as [$hookName, $scope]) {
            foreach ($this->extensions->getHooksByName($hookName) as $hook) {
                $slug = trim((string) ($hook['slug'] ?? ''));
                if ($slug === '') {
                    continue;
                }

                $base = 'mod_' . $slug;

                // Un mod puede declarar un hook específico para la zona y otro
                // global: gana el específico.
                if ($scope === 'zone' && isset($widgets[$base]) && $widgets[$base]['scope'] === 'global') {
                    $key = $base;
                } else {
                    $key = $base;
                    $n = 2;
                    while (isset($widgets[$key])) {
                        $key = $base . '_' . $n++;
                    }
                }

                $extType = (string) ($hook['ext_type'] ?? 'mod');
                $meta = $this->findHookMeta(
                    $this->readManifest($extType, $slug),
                    (string) ($hook['callback_class'] ?? ''),
                    (string) ($hook['callback_method'] ?? '')
                );

                $widgets[$key] = [
                    'key' => $key,
                    'label' => $meta['label'] ?? (string) ($hook['ext_name'] ?? $slug),
                    'type' => 'mod',
                    'template' => null,
                    'position' => $meta['position'] ?? 'last',
                    'priority' => (int) ($hook['priority'] ?? 10),
                    'group' => 1,
                    'source' => 'mod',
                    'slug' => $slug,
                    'scope' => $scope,
                ];
            }
        }

        $this->widgetCache[$zone] = $widgets;

        return $widgets;
    }

    /**
     * Definiciones de widgets del tema que aplican a una zona.
     *
     * @return array<int, array{0: array<string, mixed>, 1: string}>
     */
    private function themeDefinitions(string $zone): array
    {
        $config = $this->themeLoader->getConfig();
        $zonesConfig = $config['widget_zones'] ?? [];
        $definitions = [];

        // Declarados directamente bajo widget_zones[<zona>].
        if (is_array($zonesConfig) && isset($zonesConfig[$zone]) && is_array($zonesConfig[$zone])) {
            foreach ($zonesConfig[$zone] as $widget) {
                if (is_array($widget)) {
                    $definitions[] = [$widget, 'zone'];
                }
            }
        }

        // Declarados con "zone" o "zones" en cualquier lista del tema.
        foreach ([$config['widgets'] ?? [], $config['sidebar_widgets'] ?? []] as $list) {
            if (!is_array($list)) {
                continue;
            }

            foreach ($list as $widget) {
                if (!is_array($widget)) {
                    continue;
                }

                if (trim((string) ($widget['zone'] ?? '')) === $zone) {
                    $definitions[] = [$widget, 'zone'];
                    continue;
                }

                $declared = $widget['zones'] ?? [];
                if (is_string($declared)) {
                    $declared = [$declared];
                }

                if (is_array($declared) && in_array($zone, $declared, true)) {
                    $definitions[] = [$widget, 'zone'];
                }
            }
        }

        // Widgets globales históricos (sin zone/zones): están en todas las zonas
        // y el administrador decide dónde se activan.
        if (is_array($config['sidebar_widgets'] ?? null)) {
            foreach ($config['sidebar_widgets'] as $widget) {
                if (is_array($widget) && empty($widget['zone']) && empty($widget['zones'])) {
                    $definitions[] = [$widget, 'global'];
                }
            }
        }

        return $definitions;
    }

    /**
     * Claves de los widgets activos en una zona.
     *
     * Si no hay nada guardado se activan todos en el home (comportamiento
     * histórico) y solo los específicos de la zona en el resto.
     *
     * @return string[]
     */
    public function getEnabledKeys(?string $zone = null): array
    {
        $zone = $this->normalizeZone($zone);

        if (isset($this->enabledCache[$zone])) {
            return $this->enabledCache[$zone];
        }

        $widgets = $this->getWidgets($zone);
        [$group, $key] = $this->enabledSettings($zone);
        $raw = $this->settings->get($group, $key);

        if ($raw === null || $raw === '') {
            $keys = $this->defaultEnabled($zone);
        } else {
            $decoded = json_decode($raw, true);
            $keys = is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : $this->defaultEnabled($zone);
            $keys = array_values(array_filter(
                $keys,
                static fn (string $widgetKey): bool => isset($widgets[$widgetKey])
            ));
        }

        $this->enabledCache[$zone] = $keys;

        return $keys;
    }

    /**
     * @param string[] $keys
     */
    public function setEnabled(array $keys, ?string $zone = null): void
    {
        $zone = $this->normalizeZone($zone);
        $widgets = $this->getWidgets($zone);
        $clean = [];

        foreach ($keys as $key) {
            $key = trim((string) $key);
            if (isset($widgets[$key]) && !in_array($key, $clean, true)) {
                $clean[] = $key;
            }
        }

        [$group, $key] = $this->enabledSettings($zone);
        $this->settings->set($group, $key, (string) json_encode($clean), 'json');

        unset($this->enabledCache[$zone], $this->orderCache[$zone]);

        $this->logger?->info('Widget availability updated', ['zone' => $zone, 'enabled' => $clean]);
    }

    /**
     * Activa o desactiva un widget en una zona.
     */
    public function toggle(string $key, ?string $zone = null): bool
    {
        $zone = $this->normalizeZone($zone);

        if (!isset($this->getWidgets($zone)[$key])) {
            return false;
        }

        $enabled = $this->getEnabledKeys($zone);
        $index = array_search($key, $enabled, true);

        if ($index === false) {
            $enabled[] = $key;
        } else {
            unset($enabled[$index]);
        }

        $this->setEnabled(array_values($enabled), $zone);

        return true;
    }

    public function isEnabled(string $key, ?string $zone = null): bool
    {
        return in_array($key, $this->getEnabledKeys($zone), true);
    }

    /**
     * Orden visible de los widgets de una zona (lista de claves).
     *
     * @return string[]
     */
    public function getOrder(?string $zone = null): array
    {
        $zone = $this->normalizeZone($zone);

        if (isset($this->orderCache[$zone])) {
            return $this->orderCache[$zone];
        }

        $widgets = $this->getWidgets($zone);
        $enabled = $this->getEnabledKeys($zone);
        $order = [];

        // El orden guardado manda: es el que el administrador fijó a mano.
        foreach ($this->getStoredOrder($zone) as $key) {
            if (isset($widgets[$key]) && in_array($key, $enabled, true) && !in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        // Los widgets activos que faltan se colocan según su manifiesto.
        $missing = array_values(array_filter(
            $enabled,
            static fn (string $key): bool => isset($widgets[$key]) && !in_array($key, $order, true)
        ));

        usort($missing, function (string $a, string $b) use ($widgets): int {
            return [$widgets[$a]['group'], $widgets[$a]['priority'], $a]
                <=> [$widgets[$b]['group'], $widgets[$b]['priority'], $b];
        });

        foreach ($missing as $key) {
            $this->insertByPosition($order, $key, (string) $widgets[$key]['position']);
        }

        $this->orderCache[$zone] = $order;

        return $order;
    }

    /**
     * Widgets ordenados y listos para renderizar en una zona.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrderedWidgets(?string $zone = null): array
    {
        $zone = $this->normalizeZone($zone);
        $widgets = $this->getWidgets($zone);
        $order = $this->getOrder($zone);
        $rendered = $this->renderModWidgets($zone);

        $result = [];

        foreach ($order as $key) {
            $widget = $widgets[$key];
            $widget['zone'] = $zone;
            $widget['html'] = $widget['type'] === 'mod' ? ($rendered[$key] ?? '') : '';
            $result[] = $widget;
        }

        return $result;
    }

    /**
     * HTML de los widgets de mods disponibles en una zona.
     *
     * @return array<string, string>
     */
    private function renderModWidgets(string $zone): array
    {
        $rendered = [];
        $widgets = $this->getWidgets($zone);

        // Solo se ejecutan los callbacks de los widgets activos en esta zona.
        $zoneIds = [];
        $globalIds = [];

        foreach ($this->getEnabledKeys($zone) as $key) {
            $widget = $widgets[$key] ?? null;
            if ($widget === null || $widget['type'] !== 'mod' || empty($widget['slug'])) {
                continue;
            }

            if (($widget['scope'] ?? 'global') === 'global') {
                $globalIds[] = (string) $widget['slug'];
            } else {
                $zoneIds[] = (string) $widget['slug'];
            }
        }

        // Primero los hooks específicos de la zona y luego los globales.
        $hookNames = $zone === self::HOME_ZONE
            ? [self::HOME_ZONE]
            : [$zone, self::HOME_ZONE];

        foreach ($hookNames as $hookName) {
            if ($zone === self::HOME_ZONE || $hookName === self::HOME_ZONE) {
                $ids = $globalIds;
            } else {
                $ids = $zoneIds;
            }

            foreach ($this->hooks->getActionOutputsFor($hookName, $ids, ['zone' => $zone]) as $output) {
                $id = (string) ($output['id'] ?? '');
                if ($id === '') {
                    continue;
                }

                $base = 'mod_' . $id;

                if ($zone !== self::HOME_ZONE && $hookName === self::HOME_ZONE && array_key_exists($base, $rendered)) {
                    continue;
                }

                $key = $base;
                $n = 2;
                while (array_key_exists($key, $rendered)) {
                    $key = $base . '_' . $n++;
                }

                $rendered[$key] = (string) $output['html'];
            }
        }

        return $rendered;
    }

    /**
     * Guarda un orden concreto (claves de widget) para una zona.
     *
     * @param string[] $keys
     */
    public function saveOrder(array $keys, ?string $zone = null): void
    {
        $zone = $this->normalizeZone($zone);
        $widgets = $this->getWidgets($zone);
        $enabled = $this->getEnabledKeys($zone);
        $clean = [];

        foreach ($keys as $key) {
            $key = trim((string) $key);
            if (isset($widgets[$key]) && in_array($key, $enabled, true) && !in_array($key, $clean, true)) {
                $clean[] = $key;
            }
        }

        // Ningún widget activo se pierde: los que falten van al final.
        foreach ($enabled as $key) {
            if (!in_array($key, $clean, true)) {
                $clean[] = $key;
            }
        }

        [$group, $key] = $this->orderSettings($zone);
        $this->settings->set($group, $key, (string) json_encode($clean), 'json');

        unset($this->orderCache[$zone]);

        $this->logger?->info('Widget order updated', ['zone' => $zone, 'order' => $clean]);
    }

    /**
     * Sube o baja un widget un puesto dentro de una zona.
     */
    public function move(string $key, string $direction, ?string $zone = null): bool
    {
        $zone = $this->normalizeZone($zone);
        $order = $this->getOrder($zone);
        $index = array_search($key, $order, true);

        if ($index === false) {
            return false;
        }

        $target = $direction === 'down' ? $index + 1 : $index - 1;

        if ($target < 0 || $target >= count($order)) {
            return false;
        }

        $order[$index] = $order[$target];
        $order[$target] = $key;

        $this->saveOrder($order, $zone);

        return true;
    }

    /**
     * Datos para el panel de administración: una entrada por zona con todos
     * sus widgets (activos y disponibles).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAdminZones(): array
    {
        $result = [];

        foreach ($this->getZones() as $zone => $label) {
            $widgets = $this->getWidgets($zone);
            $order = $this->getOrder($zone);
            $enabled = $this->getEnabledKeys($zone);

            $rows = [];

            foreach ($order as $key) {
                $rows[$key] = $widgets[$key] + [
                    'enabled' => true,
                    'position_number' => count($rows) + 1,
                ];
            }

            foreach ($widgets as $key => $widget) {
                if (!isset($rows[$key])) {
                    $rows[$key] = $widget + [
                        'enabled' => in_array($key, $enabled, true),
                        'position_number' => null,
                    ];
                }
            }

            $result[] = [
                'zone' => $zone,
                'label' => $label,
                'widgets' => array_values($rows),
            ];
        }

        return $result;
    }

    /**
     * Orden guardado en settings para una zona.
     *
     * @return string[]
     */
    private function getStoredOrder(string $zone): array
    {
        [$group, $key] = $this->orderSettings($zone);
        $raw = $this->settings->get($group, $key);

        if ($raw === null || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, 'is_string'));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function orderSettings(string $zone): array
    {
        if ($zone === self::HOME_ZONE) {
            return [self::SETTINGS_GROUP, self::SETTINGS_KEY];
        }

        return [self::ZONE_SETTINGS_GROUP, 'order_' . $this->zoneId($zone)];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function enabledSettings(string $zone): array
    {
        return [self::ZONE_SETTINGS_GROUP, 'enabled_' . $this->zoneId($zone)];
    }

    private function zoneId(string $zone): string
    {
        $id = preg_replace('/[^a-z0-9]+/i', '_', $zone) ?? '';

        return trim($id, '_');
    }

    /**
     * @return string[]
     */
    private function defaultEnabled(string $zone): array
    {
        $keys = [];

        foreach ($this->getWidgets($zone) as $key => $widget) {
            if ($zone === self::HOME_ZONE || ($widget['scope'] ?? 'global') === 'zone') {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    private function normalizeZone(?string $zone): string
    {
        $zone = trim((string) $zone);

        if ($zone === '') {
            return self::HOME_ZONE;
        }

        return self::isValidZone($zone) ? $zone : self::HOME_ZONE;
    }

    /**
     * Inserta un widget en el lugar que indica su posición declarada.
     *
     * @param string[] $order
     */
    private function insertByPosition(array &$order, string $key, string $position): void
    {
        $position = trim($position);

        if ($position === 'first') {
            array_unshift($order, $key);
            return;
        }

        if (str_starts_with($position, 'before:')) {
            $index = array_search(substr($position, 7), $order, true);

            if ($index !== false) {
                array_splice($order, (int) $index, 0, [$key]);
                return;
            }
        }

        if (str_starts_with($position, 'after:')) {
            $index = array_search(substr($position, 6), $order, true);

            if ($index !== false) {
                array_splice($order, (int) $index + 1, 0, [$key]);
                return;
            }
        }

        $order[] = $key;
    }

    /**
     * Lee el manifiesto de una extensión (mod.json / plugin.json / page.json).
     *
     * @return array<string, mixed>
     */
    private function readManifest(string $extType, string $slug): array
    {
        $dir = BASE_PATH . '/extends/' . $extType . 's/' . $slug;

        foreach (['mod.json', 'plugin.json', 'page.json'] as $file) {
            $path = $dir . '/' . $file;

            if (!is_file($path)) {
                continue;
            }

            $decoded = json_decode((string) file_get_contents($path), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Busca los metadatos (label, position) de un hook en el manifiesto.
     *
     * @param array<string, mixed> $manifest
     *
     * @return array{label: ?string, position: ?string}
     */
    private function findHookMeta(array $manifest, string $class, string $method): array
    {
        $hooks = $manifest['hooks'] ?? [];

        if (!is_array($hooks)) {
            return ['label' => null, 'position' => null];
        }

        foreach ($hooks as $hook) {
            if (!is_array($hook)) {
                continue;
            }

            $hookClass = trim((string) ($hook['class'] ?? ''));
            $hookMethod = trim((string) ($hook['method'] ?? ''));

            if ($hookClass !== '' && $hookClass !== $class) {
                continue;
            }

            if ($hookMethod !== '' && $hookMethod !== $method) {
                continue;
            }

            return [
                'label' => isset($hook['label']) ? (string) $hook['label'] : null,
                'position' => isset($hook['position']) ? (string) $hook['position'] : null,
            ];
        }

        return ['label' => null, 'position' => null];
    }
}
