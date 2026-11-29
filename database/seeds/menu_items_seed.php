<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Seeds
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Database\DatabaseFactory;

require_once __DIR__ . '/../../vendor/autoload.php';

// Load environment
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$config = [
    'driver' => $_ENV['DB_DRIVER'] ?? 'mysql',
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['DB_DATABASE'] ?? 'bigbang',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    'prefix' => $_ENV['DB_TABLE_PREFIX'] ?? 'bb_',
];

$db = DatabaseFactory::create($config);

// Check if table already has data
$existing = $db->fetch("SELECT COUNT(*) as count FROM @menu_items");
if ($existing && $existing['count'] > 0) {
    echo "Menu items already exist. Skipping seed.\n";
    exit(0);
}

// Default menu items (padres + submenús)
$ids = [];
foreach (\App\Support\DefaultMenu::parents() as $item) {
    $ids[$item['url']] = $db->insert('menu_items', [
        'label' => $item['label'],
        'url' => $item['url'],
        'icon' => $item['icon'],
        'parent_id' => null,
        'position' => $item['position'],
        'visibility' => $item['visibility'],
        'min_rank_id' => $item['min_rank_id'] ?? null,
        'is_active' => 1,
    ]);
}

foreach (\App\Support\DefaultMenu::children() as $child) {
    $parentUrl = $child['parent_url'];
    unset($child['parent_url']);
    $db->insert('menu_items', [
        'label' => $child['label'],
        'url' => $child['url'],
        'icon' => $child['icon'] ?? 'link',
        'parent_id' => $ids[$parentUrl] ?? null,
        'position' => $child['position'] ?? 0,
        'visibility' => $child['visibility'] ?? 'public',
        'min_rank_id' => $child['min_rank_id'] ?? null,
        'is_active' => 1,
    ]);
}

echo "Default menu items seeded successfully!\n";
