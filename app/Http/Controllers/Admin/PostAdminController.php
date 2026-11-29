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
use App\Repository\PostRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Admin Post Moderation Controller
 */
final class PostAdminController extends BaseController
{
    private PostRepository $posts;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(AuthService $auth, PostRepository $posts, Csrf $csrf, ErrorHandler $errorHandler)
    {
        parent::__construct($auth);
        $this->posts = $posts;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    public function index(Request $request, Response $response): void
    {
        $status = $request->input('status', '');
        $search = $request->input('search', '');

        $cursor = null;
        if ($request->input('cursor')) {
            $cursorData = json_decode(base64_decode($request->input('cursor')), true);
            if ($cursorData) {
                $cursor = $cursorData;
            }
        }

        $filters = [];
        if (!empty($status)) {
            $filters['status'] = $status;
        }
        if (!empty($search)) {
            $filters['search'] = $search;
        }
        $filters['all_statuses'] = true;

        $result = $this->posts->paginateAdmin($filters, $cursor, 20);
        $result['items'] = array_map(fn($p) => $p->toArray(), $result['items']);

        $this->render($response, 'admin_posts/index', [
            'title' => 'Moderación de Posts',
            'currentPage' => 'admin/posts',
            'posts' => $result['items'],
            'next_cursor' => $result['next_cursor'] ? base64_encode(json_encode($result['next_cursor'])) : null,
            'status' => $status,
            'search' => $search,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateStatus(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $status = $request->input('status', '');
        $allowed = ['published', 'draft', 'hidden', 'deleted'];

        if (!in_array($status, $allowed, true)) {
            $response->json($this->errorHandler->toArray(422, 'Estado inválido'), 422);
            return;
        }

        $post = $this->posts->findById($id);
        if ($post === null) {
            $response->json($this->errorHandler->toArray(404, 'Post no encontrado'), 404);
            return;
        }

        $this->posts->updateStatus($id, $status);
        $response->json(['ok' => true, 'status' => $status]);
    }

    public function toggleSticky(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $post = $this->posts->findById($id);

        if ($post === null) {
            $response->json($this->errorHandler->toArray(404, 'Post no encontrado'), 404);
            return;
        }

        $this->posts->toggleSticky($id);
        $response->json(['ok' => true, 'is_sticky' => !$post->isSticky]);
    }

    public function toggleLocked(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $post = $this->posts->findById($id);

        if ($post === null) {
            $response->json($this->errorHandler->toArray(404, 'Post no encontrado'), 404);
            return;
        }

        $this->posts->toggleLocked($id);
        $response->json(['ok' => true, 'is_locked' => !$post->isLocked]);
    }
}
