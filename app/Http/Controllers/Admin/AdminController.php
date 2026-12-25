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
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Repository\PhotoRepository;
use App\Repository\PostRepository;
use App\Repository\CategoryRepository;

/**
 * Admin Dashboard Controller
 */
final class AdminController extends BaseController
{
    private MemberRepository $members;
    private PostRepository $posts;
    private PhotoRepository $photos;
    private CategoryRepository $categories;

    public function __construct(
        AuthService $auth,
        MemberRepository $members,
        PostRepository $posts,
        PhotoRepository $photos,
        CategoryRepository $categories
    ) {
        parent::__construct($auth);
        $this->members = $members;
        $this->posts = $posts;
        $this->photos = $photos;
        $this->categories = $categories;
    }

    public function dashboard(Request $request, Response $response): void
    {
        $db = $this->members;

        $stats = [
            'total_users' => $db->count(),
            'active_users' => $db->countByCondition('is_active = 1'),
            'banned_users' => $db->countByCondition('is_banned = 1'),
            'total_posts' => $this->posts->countPublished(),
            'total_photos' => $this->photos->countAll(),
            'total_categories' => $this->categories->count(),
        ];

        $recentUsers = $db->findRecent(5);
        $recentPosts = $this->posts->getLatest(5);

        $this->render($response, 'estadisticas/index', [
            'title' => 'Administración',
            'currentPage' => 'admin',
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'recentPosts' => $recentPosts,
        ]);
    }
}
