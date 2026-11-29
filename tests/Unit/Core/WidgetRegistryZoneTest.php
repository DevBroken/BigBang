<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Core;

use App\Core\HookManager;
use App\Core\ThemeLoader;
use App\Core\WidgetRegistry;
use App\Database\DatabaseInterface;
use App\Repository\ExtensionRepository;
use App\Repository\SettingsRepository;
use PHPUnit\Framework\TestCase;

/**
 * Cobertura del registro de widgets por zonas (home, posts, perfil y páginas).
 */
final class WidgetRegistryZoneTest extends TestCase
{
    private FakeWidgetDb $db;
    private string $themesDir;
    private WidgetRegistry $registry;

    protected function setUp(): void
    {
        $this->db = new FakeWidgetDb();
        $this->db->extensions = [
            $this->extensionRow(1, 'demo-widget', 'mod', 'Demo'),
            $this->extensionRow(2, 'comunidades', 'page', 'Comunidades'),
        ];
        $this->db->hooks = [
            $this->hookRow(1, 'home.sidebar', 10),
            $this->hookRow(1, 'posts.sidebar', 10),
        ];

        $this->themesDir = sys_get_temp_dir() . '/bigbang-widget-zones-' . bin2hex(random_bytes(6));
        mkdir($this->themesDir . '/default', 0777, true);
        file_put_contents($this->themesDir . '/default/.theme.json', json_encode([
            'sidebar_widgets' => [
                ['key' => 'top_posts', 'label' => 'Top Posts', 'template' => 'home/widget_top_posts.tpl', 'priority' => 10],
            ],
            'widget_zones' => [
                'page.comunidades.sidebar' => [
                    ['key' => 'comunidades_info', 'label' => 'Info', 'template' => 'home/widget_comments.tpl'],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->registry = new WidgetRegistry(
            new SettingsRepository($this->db),
            new ExtensionRepository($this->db),
            new ThemeLoader($this->themesDir, 'default'),
            HookManager::getInstance()
        );
    }

    protected function tearDown(): void
    {
        $file = $this->themesDir . '/default/.theme.json';
        if (is_file($file)) {
            unlink($file);
        }
        if (is_dir($this->themesDir . '/default')) {
            rmdir($this->themesDir . '/default');
        }
        if (is_dir($this->themesDir)) {
            rmdir($this->themesDir);
        }
    }

    public function testZonesIncludeHomePostsProfileAndInstalledPages(): void
    {
        $zones = $this->registry->getZones();

        self::assertArrayHasKey('home.sidebar', $zones);
        self::assertArrayHasKey('posts.sidebar', $zones);
        self::assertArrayHasKey('perfil.sidebar', $zones);
        self::assertArrayHasKey('page.comunidades.sidebar', $zones);
    }

    public function testGlobalWidgetsAreAvailableInEveryZoneButOnlyEnabledByDefaultOnHome(): void
    {
        $home = $this->registry->getWidgets('home.sidebar');
        $posts = $this->registry->getWidgets('posts.sidebar');

        self::assertArrayHasKey('top_posts', $home);
        self::assertSame('global', $home['top_posts']['scope']);
        self::assertArrayHasKey('top_posts', $posts);
        self::assertArrayHasKey('mod_demo-widget', $posts);

        self::assertContains('top_posts', $this->registry->getOrder('home.sidebar'));
        self::assertNotContains('top_posts', $this->registry->getOrder('posts.sidebar'));
        self::assertSame(['mod_demo-widget'], $this->registry->getOrder('posts.sidebar'));
    }

    public function testZoneSpecificThemeWidgetIsEnabledByDefault(): void
    {
        $widgets = $this->registry->getWidgets('page.comunidades.sidebar');

        self::assertArrayHasKey('comunidades_info', $widgets);
        self::assertSame('zone', $widgets['comunidades_info']['scope']);
        self::assertContains('comunidades_info', $this->registry->getOrder('page.comunidades.sidebar'));
        self::assertArrayNotHasKey('comunidades_info', $this->registry->getWidgets('posts.sidebar'));
    }

    public function testToggleAndMovePersistPerZone(): void
    {
        self::assertTrue($this->registry->toggle('top_posts', 'posts.sidebar'));
        self::assertContains('top_posts', $this->registry->getOrder('posts.sidebar'));

        self::assertTrue($this->registry->move('top_posts', 'down', 'posts.sidebar'));
        self::assertSame('mod_demo-widget', $this->registry->getOrder('posts.sidebar')[0]);
        self::assertArrayHasKey('widgets|order_posts_sidebar', $this->db->settings);
        self::assertArrayHasKey('widgets|enabled_posts_sidebar', $this->db->settings);

        self::assertTrue($this->registry->toggle('top_posts', 'posts.sidebar'));
        self::assertNotContains('top_posts', $this->registry->getOrder('posts.sidebar'));

        // El home no se ve afectado por los cambios en Posts.
        self::assertContains('top_posts', $this->registry->getOrder('home.sidebar'));
    }

    public function testOnlyEnabledModCallbacksAreExecuted(): void
    {
        // Un mod global (solo home) y otro con hook específico de Posts.
        $this->db->extensions[] = $this->extensionRow(3, 'weather', 'mod', 'Weather');
        $this->db->hooks[] = $this->hookRow(3, 'home.sidebar', 5);

        $hooks = HookManager::getInstance();
        $hooks->flush();

        $calls = [];
        $hooks->addAction('home.sidebar', static function () use (&$calls): string {
            $calls[] = 'weather';
            return '<div class="weather">Clima</div>';
        }, 5, 'weather');
        $hooks->addAction('posts.sidebar', static function () use (&$calls): string {
            $calls[] = 'posts';
            return '<div class="demo">Hola</div>';
        }, 10, 'demo-widget');

        $widgets = $this->registry->getOrderedWidgets('posts.sidebar');
        self::assertSame(['posts'], $calls, 'un widget global desactivado no se ejecuta en Posts');
        $html = array_column($widgets, 'html', 'key');
        self::assertSame('<div class="demo">Hola</div>', $html['mod_demo-widget']);

        $calls = [];
        $this->registry->toggle('mod_weather', 'posts.sidebar');
        $this->registry->getOrderedWidgets('posts.sidebar');
        self::assertSame(['posts', 'weather'], $calls, 'el widget global se ejecuta al activarlo');

        $hooks->flush();
    }

    public function testAdminZonesContainAllAvailableWidgetsWithTheirState(): void
    {
        $admin = $this->registry->getAdminZones();

        self::assertCount(4, $admin);
        self::assertSame('posts.sidebar', $admin[1]['zone']);

        $keys = array_column($admin[1]['widgets'], 'key');
        self::assertContains('top_posts', $keys);
        self::assertContains('mod_demo-widget', $keys);
    }

    private function extensionRow(int $id, string $slug, string $type, string $name): array
    {
        return [
            'id' => $id,
            'slug' => $slug,
            'name' => $name,
            'ext_type' => $type,
            'status' => 'active',
            'version' => '1.0.0',
            'description' => '',
            'author' => '',
            'config' => '[]',
            'installed_at' => '',
            'updated_at' => '',
        ];
    }

    private function hookRow(int $extensionId, string $hookName, int $priority): array
    {
        return [
            'extension_id' => $extensionId,
            'hook_name' => $hookName,
            'callback_class' => 'Extends\\Mods\\DemoWidget\\DemoWidget',
            'callback_method' => 'render',
            'priority' => $priority,
            'is_filter' => 0,
            'status' => 1,
        ];
    }
}

/**
 * Base de datos en memoria con solo las consultas que usan los repositorios.
 */
final class FakeWidgetDb implements DatabaseInterface
{
    public array $settings = [];
    public array $extensions = [];
    public array $hooks = [];
    private int $nextId = 1;

    public function connect(): void {}
    public function disconnect(): void {}
    public function query(string $sql, array $params = []): \PDOStatement
    {
        throw new \RuntimeException('Consulta no soportada por el doble de prueba');
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        if (str_contains($sql, 'FROM @settings')) {
            return $this->settings[($params['grp'] ?? '') . '|' . ($params['k'] ?? '')] ?? null;
        }

        return null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        if (str_contains($sql, 'FROM @extensions')) {
            return array_values(array_filter(
                $this->extensions,
                static fn (array $row): bool => $row['ext_type'] === ($params['type'] ?? $row['ext_type'])
                    && ($params['status'] ?? $row['status']) === $row['status']
            ));
        }

        if (str_contains($sql, 'FROM @hooks_register hr')) {
            $rows = [];
            foreach ($this->hooks as $hook) {
                if ($hook['hook_name'] !== ($params['hook'] ?? '')) {
                    continue;
                }
                foreach ($this->extensions as $extension) {
                    if ($extension['id'] === $hook['extension_id'] && $extension['status'] === 'active') {
                        $rows[] = $hook + [
                            'slug' => $extension['slug'],
                            'ext_name' => $extension['name'],
                            'ext_type' => $extension['ext_type'],
                            'ext_status' => $extension['status'],
                        ];
                    }
                }
            }
            usort($rows, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);
            return $rows;
        }

        return [];
    }

    public function insert(string $table, array $data): int
    {
        if ($table === 'settings') {
            $key = ($data['group'] ?? '') . '|' . ($data['key'] ?? '');
            $this->settings[$key] = [
                'id' => $this->nextId,
                'value' => $data['value'] ?? '',
                'type' => $data['type'] ?? 'string',
            ];
            return $this->nextId++;
        }

        return 0;
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if ($table === 'settings') {
            $key = ($whereParams['grp'] ?? '') . '|' . ($whereParams['k'] ?? '');
            if (isset($this->settings[$key])) {
                $this->settings[$key] = array_merge($this->settings[$key], $data);
                return 1;
            }
        }

        return 0;
    }

    public function delete(string $table, string $where, array $params = []): int { return 0; }
    public function count(string $table, string $where = '', array $params = []): int { return 0; }
    public function begin(): void {}
    public function commit(): void {}
    public function rollback(): void {}
    public function inTransaction(): bool { return false; }
    public function lastInsertId(): int { return $this->nextId; }
    public function escape(string $value): string { return $value; }
    public function prefix(): string { return 'bigbang_'; }
    public function table(string $name): string { return 'bigbang_' . $name; }
    public function replacePrefix(string $sql): string { return $sql; }
}
