<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Bin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

$root = dirname(__DIR__);
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = '/' . ltrim(rawurldecode($uri), '/');

/**
 * Send a static file with the right content type.
 */
$serve = static function (string $file): void {
    static $types = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'mjs' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
        'map' => 'application/json',
        'txt' => 'text/plain',
    ];

    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($file));

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        readfile($file);
    }

    exit;
};

// 1) Clean theme assets: /{theme}/css/file.css
if (preg_match('#^/([a-zA-Z0-9_\-]+)/(css|js|images|img|fonts)/(.+)$#', $uri, $m)) {
    $candidate = $root . '/extends/themes/' . $m[1] . '/assets/' . $m[2] . '/' . $m[3];

    if (is_file($candidate)) {
        $serve($candidate);
    }
}

// 2) Clean dashboard assets: /system/...
if (str_starts_with($uri, '/system/')) {
    $candidate = $root . '/resources/system/dashboard/assets/' . substr($uri, strlen('/system/'));

    if (is_file($candidate)) {
        $serve($candidate);
    }
}

// 3) User uploads live under storage/uploads (mirrors the .htaccess rewrite)
if (str_starts_with($uri, '/uploads/')) {
    $candidate = $root . '/storage/uploads/' . substr($uri, strlen('/uploads/'));

    if (is_file($candidate)) {
        $serve($candidate);
    }
}

// 4) Real files that exist on disk (assets/, etc.)
$realPath = $root . $uri;

if ($uri !== '/' && is_file($realPath)) {
    $serve($realPath);
}

// 4) Everything else goes through the front controller.
require $root . '/index.php';
