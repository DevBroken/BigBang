<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Home
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Auth\AuthService;
use App\Core\WidgetRegistry;
use App\Domain\Services\PostService;
use App\Repository\MemberRepository;
use App\Repository\CommentRepository;
use App\Support\MemberFormatter;

/**
 * Home route (root /)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$auth = $container->get(AuthService::class);
$postService = $container->get(PostService::class);
$memberRepo = $container->get(MemberRepository::class);
$commentRepo = $container->get(CommentRepository::class);
$widgets = $container->get(WidgetRegistry::class);
$categories = $container->get(\App\Repository\CategoryRepository::class)->findActive();

$router->get('/', function ($request, $response) use ($auth, $postService, $memberRepo, $commentRepo, $widgets, $categories) {
    $sidebarWidgets = $widgets->getOrderedWidgets(WidgetRegistry::HOME_ZONE);

    $user = $auth->user();
    // Usar el mismo formateador que el resto del sitio: incluye avatarUrl y
    // avatarFallback, que el navbar necesita para pintar la imagen.
    $userData = $user ? MemberFormatter::toArray($user) : null;

    $response->html('home/index', [
        'title' => 'BigBang | Inicio',
        'meta_description' => 'BigBang - Tu red social de link-sharing favorita. Descubre y comparte enlaces interesantes.',
        'canonical_url' => '/',
        'og_type' => 'website',
        'og_url' => '/',
        'currentPage' => 'home',
        'user' => $userData,
        'isLoggedIn' => $auth->isLoggedIn(),
        'latest_posts' => $postService->getLatest(6),
        'sticky' => $postService->getSticky(3),
        'top_posts' => $postService->getTop(5, 'day'),
        'top_users' => $memberRepo->getTop(5, 'week'),
        'latest_comments' => $commentRepo->getLatest(5),
        'sidebar_widgets' => $sidebarWidgets,
        'categories' => $categories,
    ]);
});
