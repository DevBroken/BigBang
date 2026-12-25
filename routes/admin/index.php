<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Admin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PostAdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Middleware\RequirePermission;

/**
 * Admin routes
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$requireAdmin = $container->get(RequirePermission::class);
$requireSuperAdmin = $container->get('middleware.superadmin');
$requireUsers = $container->get('middleware.admin.users');
$requirePosts = $container->get('middleware.admin.posts');
$requireCategories = $container->get('middleware.admin.categories');
$requireSettings = $container->get('middleware.admin.settings');

// Dashboard
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->middleware('GET', '/admin', $requireAdmin);

// Users
$router->get('/admin/users', [UserController::class, 'index']);
$router->middleware('GET', '/admin/users', $requireUsers);

$router->get('/admin/users/{id}', [UserController::class, 'show']);
$router->middleware('GET', '/admin/users/{id}', $requireUsers);

$router->get('/admin/users/edit/{id}', [UserController::class, 'edit']);
$router->middleware('GET', '/admin/users/edit/{id}', $requireUsers);

$router->post('/admin/users/{id}', [UserController::class, 'update']);
$router->middleware('POST', '/admin/users/{id}', $requireUsers);

$router->post('/admin/users/{id}/reset-password', [UserController::class, 'resetPassword']);
$router->middleware('POST', '/admin/users/{id}/reset-password', $requireUsers);

$router->post('/admin/users/role', [UserController::class, 'updateRole']);
$router->middleware('POST', '/admin/users/role', $requireUsers);

$router->post('/admin/users/ban', [UserController::class, 'toggleBan']);
$router->middleware('POST', '/admin/users/ban', $requireUsers);

$router->post('/admin/users/active', [UserController::class, 'toggleActive']);
$router->middleware('POST', '/admin/users/active', $requireUsers);

// Posts
$router->get('/admin/posts', [PostAdminController::class, 'index']);
$router->middleware('GET', '/admin/posts', $requirePosts);

$router->post('/admin/posts/status', [PostAdminController::class, 'updateStatus']);
$router->middleware('POST', '/admin/posts/status', $requirePosts);

$router->post('/admin/posts/sticky', [PostAdminController::class, 'toggleSticky']);
$router->middleware('POST', '/admin/posts/sticky', $requirePosts);

$router->post('/admin/posts/locked', [PostAdminController::class, 'toggleLocked']);
$router->middleware('POST', '/admin/posts/locked', $requirePosts);

// Categories
$router->get('/admin/categories', [CategoryController::class, 'index']);
$router->middleware('GET', '/admin/categories', $requireCategories);

$router->get('/admin/categories/new', [CategoryController::class, 'new']);
$router->middleware('GET', '/admin/categories/new', $requireCategories);

$router->post('/admin/categories', [CategoryController::class, 'store']);
$router->middleware('POST', '/admin/categories', $requireCategories);

$router->get('/admin/categories/edit/{id}', [CategoryController::class, 'edit']);
$router->middleware('GET', '/admin/categories/edit/{id}', $requireCategories);

$router->post('/admin/categories/{id}', [CategoryController::class, 'update']);
$router->middleware('POST', '/admin/categories/{id}', $requireCategories);

$router->post('/admin/categories/{id}/delete', [CategoryController::class, 'delete']);
$router->middleware('POST', '/admin/categories/{id}/delete', $requireCategories);

// Settings
$router->get('/admin/settings', [SettingsController::class, 'index']);
$router->middleware('GET', '/admin/settings', $requireSettings);

$router->get('/admin/settings/{tab}', [SettingsController::class, 'index']);
$router->middleware('GET', '/admin/settings/{tab}', $requireSettings);

$router->post('/admin/settings', [SettingsController::class, 'update']);
$router->middleware('POST', '/admin/settings', $requireSettings);

// Fotos
require __DIR__ . '/fotos.php';

// Denuncias
require __DIR__ . '/reports.php';

// Roles
require __DIR__ . '/roles.php';

// Ranks
require __DIR__ . '/ranks.php';

// Themes
require __DIR__ . '/temas.php';

// Menu / Navbar
require __DIR__ . '/menu.php';

// Pages (modular pages installed in extends/pages/)
require __DIR__ . '/pages.php';

// Mods / Widgets
require __DIR__ . '/mods.php';

// Plugins
require __DIR__ . '/plugins.php';

// Catálogo de extensiones (tienda)
require __DIR__ . '/market.php';

// Creación / empaquetado de extensiones
require __DIR__ . '/extensions.php';
