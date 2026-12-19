<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Post
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Post;

use App\Auth\AuthService;
use App\Core\WidgetRegistry;
use App\Domain\Entities\Comment;
use App\Domain\Services\MediaService;
use App\Domain\Services\NotificationService;
use App\Domain\Services\PostService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\MemberRepository;
use App\Repository\RankRepository;
use App\Repository\RoleRepository;
use App\Http\View;
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Post Controller
 */
final class PostController extends BaseController
{
    private PostService $postService;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;
    private CommentRepository $commentRepo;
    private View $view;
    private CategoryRepository $categories;
    private MediaService $media;
    private WidgetRegistry $widgets;
    private NotificationService $notifications;
    private MemberRepository $members;
    private RoleRepository $roles;
    private RankRepository $ranks;

    public function __construct(AuthService $auth, PostService $postService, Csrf $csrf, ErrorHandler $errorHandler, CommentRepository $commentRepo, View $view, CategoryRepository $categories, MediaService $media, WidgetRegistry $widgets, NotificationService $notifications, MemberRepository $members, RoleRepository $roles, RankRepository $ranks)
    {
        parent::__construct($auth);
        $this->postService = $postService;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
        $this->commentRepo = $commentRepo;
        $this->view = $view;
        $this->categories = $categories;
        $this->media = $media;
        $this->widgets = $widgets;
        $this->notifications = $notifications;
        $this->members = $members;
        $this->roles = $roles;
        $this->ranks = $ranks;
    }

    /**
     * Show all posts (home page)
     */
    public function index(Request $request, Response $response): void
    {
        $filters = ['status' => 'published'];
        $categoryId = (int) $request->input('category', 0);
        if ($categoryId > 0) {
            $filters['category_id'] = $categoryId;
        }
        $direction = $request->input('direction', 'next');
        $nextCursor = $request->input('next_cursor') ? $this->decodeCursor($request->input('next_cursor')) : null;
        $prevCursor = $request->input('prev_cursor') ? $this->decodeCursor($request->input('prev_cursor')) : null;

        if ($prevCursor !== null) {
            // Navegando hacia atrás (posts más nuevos)
            $result = $this->postService->getPaginated($filters, $prevCursor, 10, 'prev');
            $hasMore = $result['has_more'];
            $hasPrev = true;
        } elseif ($nextCursor !== null) {
            // Navegando hacia adelante (posts más antiguos)
            $result = $this->postService->getPaginated($filters, $nextCursor, 10, 'next');
            $hasMore = $result['has_more'];
            // Verificar si hay posts más nuevos
            $firstPost = !empty($result['items']) ? $result['items'][0] : null;
            $hasPrev = $firstPost !== null && $this->postService->hasNewerPosts($filters, $firstPost->createdAt, $firstPost->id);
        } else {
            // Primera página
            $result = $this->postService->getPaginated($filters, null, 10, 'next');
            $hasMore = $result['has_more'];
            $hasPrev = false;
        }

        $sticky = $this->postService->getSticky(3);

        // Calcular cursors
        $nextCursorEncoded = null;
        $prevCursorEncoded = null;

        if ($hasMore && !empty($result['items'])) {
            $lastPost = end($result['items']);
            $nextCursorEncoded = $this->encodeCursor([
                'id' => $lastPost->id,
                'created_at' => $lastPost->createdAt,
            ]);
        }

        if ($hasPrev && !empty($result['items'])) {
            $firstPost = $result['items'][0];
            $prevCursorEncoded = $this->encodeCursor([
                'id' => $firstPost->id,
                'created_at' => $firstPost->createdAt,
            ]);
        }

        $this->render($response, 'posts/index', [
            'title' => 'Posts',
            'currentPage' => 'posts',
            'posts' => $result['items'],
            'sticky' => $sticky,
            'hasMore' => $hasMore,
            'hasPrev' => $hasPrev,
            'nextCursor' => $nextCursorEncoded,
            'prevCursor' => $prevCursorEncoded,
            'sidebar_widgets' => $this->widgets->getOrderedWidgets(WidgetRegistry::POSTS_ZONE),
            'categories' => $this->categories->findActive(),
            'active_category' => $categoryId,
        ]);
    }

    /**
     * Show posts filtered by tag
     */
    public function byTag(Request $request, Response $response): void
    {
        $tag = $request->param('tag', '');
        $filters = ['status' => 'published', 'tag' => $tag];
        $direction = $request->input('direction', 'next');
        $nextCursor = $request->input('next_cursor') ? $this->decodeCursor($request->input('next_cursor')) : null;
        $prevCursor = $request->input('prev_cursor') ? $this->decodeCursor($request->input('prev_cursor')) : null;

        if ($prevCursor !== null) {
            $result = $this->postService->getPaginated($filters, $prevCursor, 10, 'prev');
            $hasMore = $result['has_more'];
            $hasPrev = true;
        } elseif ($nextCursor !== null) {
            $result = $this->postService->getPaginated($filters, $nextCursor, 10, 'next');
            $hasMore = $result['has_more'];
            $firstPost = !empty($result['items']) ? $result['items'][0] : null;
            $hasPrev = $firstPost !== null && $this->postService->hasNewerPosts($filters, $firstPost->createdAt, $firstPost->id);
        } else {
            $result = $this->postService->getPaginated($filters, null, 10, 'next');
            $hasMore = $result['has_more'];
            $hasPrev = false;
        }

        $sticky = $this->postService->getSticky(3);

        $nextCursorEncoded = null;
        $prevCursorEncoded = null;

        if ($hasMore && !empty($result['items'])) {
            $lastPost = end($result['items']);
            $nextCursorEncoded = $this->encodeCursor([
                'id' => $lastPost->id,
                'created_at' => $lastPost->createdAt,
            ]);
        }

        if ($hasPrev && !empty($result['items'])) {
            $firstPost = $result['items'][0];
            $prevCursorEncoded = $this->encodeCursor([
                'id' => $firstPost->id,
                'created_at' => $firstPost->createdAt,
            ]);
        }

        $this->render($response, 'posts/index', [
            'title' => "Posts tagged #{$tag}",
            'currentPage' => 'posts',
            'posts' => $result['items'],
            'sticky' => $sticky,
            'activeTag' => $tag,
            'hasMore' => $hasMore,
            'hasPrev' => $hasPrev,
            'nextCursor' => $nextCursorEncoded,
            'prevCursor' => $prevCursorEncoded,
            'sidebar_widgets' => $this->widgets->getOrderedWidgets(WidgetRegistry::POSTS_ZONE),
        ]);
    }

    /**
     * Show create post form
     */
    public function create(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $this->render($response, 'posts/form', [
            'title' => 'Crear Post',
            'currentPage' => 'posts',
            'csrf' => $this->csrf->generate(),
            'categories' => $this->categories->findActive(),
        ]);
    }

    /**
     * Store a new post
     */
    public function store(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'posts/form', [
                'title' => 'Crear Post',
                'currentPage' => 'posts',
                'errors' => ['Token CSRF inválido'],
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $errors = [];
        $cover = $this->handleCoverUpload($request, $this->auth->userId(), $errors);

        if (!empty($errors)) {
            $this->render($response, 'posts/form', [
                'title' => 'Crear Post',
                'currentPage' => 'posts',
                'errors' => $errors,
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $result = $this->postService->create([
            'title' => $request->input('title', ''),
            'body' => $request->input('body', ''),
            'excerpt' => $request->input('excerpt', ''),
            'category_id' => $request->input('category_id', ''),
            'tags' => $request->input('tags', ''),
            'status' => $request->input('status', 'draft'),
            'cover' => $cover,
        ], $this->auth->userId());

        if (!$result['success']) {
            $this->render($response, 'posts/form', [
                'title' => 'Crear Post',
                'currentPage' => 'posts',
                'errors' => $result['errors'],
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $response->redirect('/posts/' . $result['post']->slug);
    }

    /**
     * Show a single post
     */
    public function show(Request $request, Response $response): void
    {
        $slug = (string) $request->param('slug', '');

        // Enlaces viejos o redirects datos pueden traer el ID en vez del slug.
        // Si no existe un post con ese slug, lo resolvemos por ID y hacemos
        // una redirección canónica a /posts/{slug}.
        if ($slug !== '' && ctype_digit($slug) && $this->postService->getBySlug($slug) === null) {
            $byId = $this->postService->getById((int) $slug);
            if ($byId !== null && $byId->slug !== '') {
                $response->redirect('/posts/' . $byId->slug);
                return;
            }
        }

        $post = $this->postService->getBySlug($slug);

        if ($post === null) {
            $this->errorHandler->render($response, 404, 'Post no encontrado');
            return;
        }

        // Visita única en 24h (por usuario logueado o IP hasheada).
        // Si el tracking falla (p. ej. tabla sin migrar), la página carga igual.
        try {
            $viewerId = $this->auth->isLoggedIn() ? $this->auth->userId() : null;
            if ($this->postService->recordView($post->id, $viewerId, $request->ip())) {
                $post->viewsCount++;
            }
        } catch (\Throwable) {
        }

        // Determinar dirección de paginación
        $nextCursor = $request->input('next_cursor') ? $this->decodeCursor($request->input('next_cursor')) : null;
        $prevCursor = $request->input('prev_cursor') ? $this->decodeCursor($request->input('prev_cursor')) : null;

        if ($prevCursor !== null) {
            // Navegando hacia atrás (comentarios más nuevos)
            $comments = $this->commentRepo->getByPostNewer($post->id, $prevCursor, 10);
            $hasMore = $comments['has_more'];
            $hasPrev = true; // Siempre hay más nuevos arriba cuando navegamos hacia atrás
        } elseif ($nextCursor !== null) {
            // Navegando hacia adelante (comentarios más antiguos)
            $comments = $this->commentRepo->getByPost($post->id, $nextCursor, 10);
            $hasMore = $comments['has_more'];
            // Verificar si hay comentarios más nuevos que el primer comentario actual
            $firstComment = !empty($comments['items']) ? $comments['items'][0] : null;
            $hasPrev = $firstComment !== null && $this->hasNewerComments($post->id, $firstComment);
        } else {
            // Primera página (sin cursor)
            $comments = $this->commentRepo->getByPost($post->id, null, 10);
            $hasMore = $comments['has_more'];
            $hasPrev = false;
        }

        // Calcular cursor para siguiente página (más antiguos)
        $nextCursorEncoded = null;
        if ($hasMore && !empty($comments['items'])) {
            $lastComment = end($comments['items']);
            $nextCursorEncoded = $this->encodeCursor([
                'id' => $lastComment->id,
                'created_at' => $lastComment->createdAt,
            ]);
        }

        // Calcular cursor para página anterior (más nuevos)
        $prevCursorEncoded = null;
        if ($hasPrev && !empty($comments['items'])) {
            $firstComment = $comments['items'][0];
            $prevCursorEncoded = $this->encodeCursor([
                'id' => $firstComment->id,
                'created_at' => $firstComment->createdAt,
            ]);
        }

        // Árbol de comentarios: las respuestas se cuelgan de su padre cuando
        // ambos vinieron en la misma página; si no, se muestran como raíz.
        $commentItems = $comments['items'];
        $byId = [];
        foreach ($commentItems as $c) {
            $byId[$c->id] = $c;
        }
        foreach ($commentItems as $c) {
            if ($c->parentId !== null && isset($byId[$c->parentId])) {
                $byId[$c->parentId]->children[] = $c;
            }
        }
        $rootComments = array_values(array_filter(
            $commentItems,
            static fn ($c): bool => $c->parentId === null || !isset($byId[$c->parentId])
        ));

        // --- Datos del sidebar: autor, estadísticas y más contenido ---
        $author = $this->members->findWithConfig($post->userId);
        $authorData = null;
        if ($author !== null) {
            $role = $this->roles->findBySlug($author->role);
            $rank = $author->rankId > 0 ? $this->ranks->findById($author->rankId) : null;
            $authorData = [
                'id' => $author->id,
                'username' => $author->username,
                'role' => $author->role,
                'role_label' => $role !== null && $role->name !== '' ? $role->name : ucfirst($author->role),
                'rank_name' => $rank !== null ? $rank->name : '',
                'avatar_url' => $author->getAvatarUrl(120),
                'avatar_fallback' => $author->getAvatarFallback(120),
                'posts_count' => $author->postsCount,
                'points' => $author->points,
                'followers' => $this->members->countFollowers($author->id),
                'is_online' => $author->isOnline(),
            ];
        }

        $authorPosts = array_values(array_filter(
            $this->postService->getByUser($post->userId, 6),
            static fn ($p): bool => $p->id !== $post->id
        ));
        $relatedPosts = $this->postService->getRelated($post->id, $post->categoryId, 6);

        $tags = [];
        foreach (array_merge([$post], $relatedPosts) as $item) {
            if (!$item->tags) {
                continue;
            }
            foreach (explode(',', $item->tags) as $tag) {
                $tag = trim($tag);
                if ($tag !== '') {
                    $tags[$tag] = ($tags[$tag] ?? 0) + 1;
                }
            }
        }
        arsort($tags);
        $topTags = array_slice(array_keys($tags), 0, 8);

        $this->render($response, 'posts/show', [
            'title' => $post->title,
            'meta_description' => $post->excerpt,
            '_type' => 'article',
            '_url' => '/posts/' . $post->slug,
            '_image' => $post->cover ?? '',
            'currentPage' => 'posts',
            'post' => $post,
            'authorData' => $authorData,
            'authorPosts' => $authorPosts,
            'postFollowers' => $this->postService->countFollowers($post->id),
            'isFavorite' => $this->auth->isLoggedIn()
                && $this->postService->isFavorite($post->id, (int) $this->auth->userId()),
            'myVote' => $this->auth->isLoggedIn()
                ? $this->postService->myVote($post->id, (int) $this->auth->userId())
                : 0,
            'relatedPosts' => $relatedPosts,
            'topTags' => $topTags,
            'comments' => $rootComments,
            'hasMoreComments' => $hasMore,
            'hasPrevComments' => $hasPrev,
            'nextCursor' => $nextCursorEncoded,
            'prevCursor' => $prevCursorEncoded,
            'csrf' => $this->csrf->generate(),
            'sidebar_widgets' => $this->widgets->getOrderedWidgets(WidgetRegistry::POSTS_ZONE),
        ]);
    }

    /**
     * Store a new comment (AJAX)
     */
    public function storeComment(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return;
        }

        $id = (int) $request->param('id', 0);
        $post = $this->postService->getById($id);

        if ($post === null) {
            $response->json(['success' => false, 'error' => 'Post no encontrado'], 404);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return;
        }

        $body = trim($request->input('body', ''));

        if (empty($body) || strlen($body) < 10) {
            $response->json(['success' => false, 'error' => 'El comentario debe tener al menos 10 caracteres'], 400);
            return;
        }

        $parentId = (int) $request->input('parent_id', 0);
        $parent = null;
        if ($parentId > 0) {
            $parent = $this->commentRepo->findById($parentId);
            if ($parent === null || $parent->postId !== $post->id || $parent->status !== 'approved') {
                $parent = null;
            }
        }

        $comment = new Comment();
        $comment->postId = $post->id;
        $comment->userId = $this->auth->userId();
        $comment->parentId = $parent?->id;
        $comment->body = $body;
        $comment->status = 'approved';
        $comment->points = 0;
        $comment->createdAt = time();
        $comment->updatedAt = time();

        $commentId = $this->commentRepo->create($comment);

        // Actualizar contador de comentarios del post
        $this->postService->incrementCommentsCount($post->id);

        // Notificar al autor (el servicio ignora autonotificaciones y agrupa
        // comentarios del mismo post dentro de la última hora).
        $this->notifications->notify(
            $post->userId,
            (int) $this->auth->userId(),
            'post_commented',
            'post',
            $post->id,
            ['target_title' => $post->title, 'target_slug' => $post->slug]
        );

        // Si es una respuesta, avisar también a quien escribió el comentario padre.
        if ($parent !== null) {
            $this->notifications->notify(
                $parent->userId,
                (int) $this->auth->userId(),
                'post_comment_replied',
                'post',
                $post->id,
                [
                    'target_title' => $post->title,
                    'target_slug' => $post->slug,
                    'comment_id' => $parent->id,
                ]
            );
        }

        // Obtener el username del usuario actual
        $user = $this->auth->user();
        $comment->username = $user->username;
        $comment->role = $user->role;
        $rank = $user->rankId > 0 ? $this->ranks->findById($user->rankId) : null;
        $comment->rankName = $rank !== null ? $rank->name : '';
        $comment->avatar = $user->avatar;
        $comment->avatarUrl = \App\Domain\Entities\Member::avatarUrl($user->avatar, 64);
        $comment->avatarFallback = \App\Domain\Entities\Member::avatarFallback($user->avatar, 64);
        $comment->id = (int) $commentId;
        $comment->time_ago = 'ahora mismo';

        // Renderizar el comentario con el template
        $html = $this->view->render('components/comment-item', [
            'comment' => $comment,
            'isLoggedIn' => true,
            'csrf' => $this->csrf->generate(),
        ]);

        // Obtener el nuevo conteo
        $post = $this->postService->getById($post->id);

        $response->json([
            'success' => true,
            'html' => $html,
            'comment_id' => $commentId,
            'parent_id' => $comment->parentId,
            'comments_count' => $post->commentsCount,
        ]);
    }

    /**
     * Vote a comment (AJAX).
     */
    public function voteComment(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return;
        }

        $id = (int) $request->param('id', 0);
        $points = (int) $request->input('points', 0) >= 0 ? 1 : -1;
        if ($id <= 0) {
            $response->json(['success' => false, 'error' => 'ID inválido'], 400);
            return;
        }

        $newPoints = $this->commentRepo->vote($id, (int) $this->auth->userId(), $points);
        $response->json(['success' => true, 'points' => $newPoints]);
    }

    /**
     * Añadir/quitar un post de favoritos (AJAX).
     */
    public function toggleFavorite(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return;
        }

        $post = $this->postService->getById((int) $request->param('id', 0));
        if ($post === null) {
            $response->json(['success' => false, 'error' => 'Post no encontrado'], 404);
            return;
        }

        $result = $this->postService->toggleFavorite($post->id, (int) $this->auth->userId());

        if ($result['favorite']) {
            $this->notifications->notify(
                $post->userId,
                (int) $this->auth->userId(),
                'post_favorited',
                'post',
                $post->id,
                ['target_title' => $post->title, 'target_slug' => $post->slug]
            );
        }

        $response->json(['success' => true] + $result);
    }

    /**
     * Votar un post (AJAX).
     */
    public function votePost(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return;
        }

        $post = $this->postService->getById((int) $request->param('id', 0));
        if ($post === null) {
            $response->json(['success' => false, 'error' => 'Post no encontrado'], 404);
            return;
        }

        $points = max(-1, min(1, (int) $request->input('points', 1)));
        $result = $this->postService->vote($post->id, (int) $this->auth->userId(), $points);

        if ($points > 0) {
            $this->notifications->notify(
                $post->userId,
                (int) $this->auth->userId(),
                'post_points',
                'post',
                $post->id,
                ['target_title' => $post->title, 'target_slug' => $post->slug, 'points' => 1]
            );
        }

        $response->json(['success' => true] + $result);
    }

    /**
     * Show edit post form
     */
    public function edit(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $id = (int) $request->param('id', 0);
        $post = $this->postService->getById($id);

        if ($post === null || $post->userId !== $this->auth->userId()) {
            $this->errorHandler->render($response, 403, 'Permiso denegado');
            return;
        }

        $this->render($response, 'posts/form', [
            'title' => 'Editar Post',
            'currentPage' => 'posts/' . $id . '/edit',
            'post' => $post,
            'csrf' => $this->csrf->generate(),
            'categories' => $this->categories->findActive(),
        ]);
    }

    /**
     * Update a post
     */
    public function update(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $id = (int) $request->param('id', 0);

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'posts/form', [
                'title' => 'Editar Post',
                'currentPage' => 'posts/' . $id . '/edit',
                'post' => $this->postService->getById($id),
                'errors' => ['Token CSRF inválido'],
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $errors = [];
        $cover = $this->handleCoverUpload($request, $this->auth->userId(), $errors, true);

        if (!empty($errors)) {
            $this->render($response, 'posts/form', [
                'title' => 'Editar Post',
                'currentPage' => 'posts/' . $id . '/edit',
                'post' => $this->postService->getById($id),
                'errors' => $errors,
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $data = [
            'title' => $request->input('title', ''),
            'body' => $request->input('body', ''),
            'excerpt' => $request->input('excerpt', ''),
            'category_id' => $request->input('category_id', ''),
            'tags' => $request->input('tags', ''),
            'status' => $request->input('status', 'draft'),
        ];
        // Only override cover if a new one was uploaded or URL provided
        if ($cover !== null) {
            $data['cover'] = $cover;
        } elseif ($request->filled('cover_url')) {
            $data['cover'] = trim($request->input('cover_url', ''));
        }

        $result = $this->postService->update($id, $data, $this->auth->userId());

        if (!$result['success']) {
            $this->render($response, 'posts/form', [
                'title' => 'Editar Post',
                'currentPage' => 'posts/' . $id . '/edit',
                'post' => $this->postService->getById($id),
                'errors' => $result['errors'],
                'old' => $request->all(),
                'categories' => $this->categories->findActive(),
            ]);
            return;
        }

        $response->redirect('/posts/' . $result['post']->slug);
    }

    /**
     * Delete a post
     */
    public function delete(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $id = (int) $request->param('id', 0);

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/posts/' . $id . '/edit');
            return;
        }

        $this->postService->delete($id, $this->auth->userId());

        $response->redirect('/posts');
    }

    /**
     * Load more comments (AJAX)
     */
    public function loadComments(Request $request, Response $response): void
    {
        $postId = (int) $request->input('post_id', 0);

        if ($postId === 0) {
            $response->json(['success' => false, 'error' => 'Post inválido'], 400);
            return;
        }

        $direction = $request->input('direction', 'next');
        $cursor = null;
        if ($request->input('cursor')) {
            $cursor = $this->decodeCursor($request->input('cursor'));
        }

        if ($direction === 'prev' && $cursor !== null) {
            // Cargar comentarios más nuevos
            $comments = $this->commentRepo->getByPostNewer($postId, $cursor, 10);
            $hasMore = $comments['has_more'];
            $hasPrev = true;
        } else {
            // Cargar comentarios más antiguos
            $comments = $this->commentRepo->getByPost($postId, $cursor, 10);
            $hasMore = $comments['has_more'];
            $firstComment = !empty($comments['items']) ? $comments['items'][0] : null;
            $hasPrev = $firstComment !== null && $this->hasNewerComments($postId, $firstComment);
        }

        // Calcular cursors
        $nextCursor = null;
        $prevCursor = null;

        if ($hasMore && !empty($comments['items'])) {
            $lastComment = end($comments['items']);
            $nextCursor = $this->encodeCursor([
                'id' => $lastComment->id,
                'created_at' => $lastComment->createdAt,
            ]);
        }

        if ($hasPrev && !empty($comments['items'])) {
            $firstComment = $comments['items'][0];
            $prevCursor = $this->encodeCursor([
                'id' => $firstComment->id,
                'created_at' => $firstComment->createdAt,
            ]);
        }

        $commentsHtml = '';
        foreach ($comments['items'] as $comment) {
            $commentsHtml .= $this->view->render('components/comment-item', [
                'comment' => $comment,
                'isLoggedIn' => $this->auth->isLoggedIn(),
                'csrf' => $this->csrf->generate(),
            ]);
        }

        $response->json([
            'success' => true,
            'html' => $commentsHtml,
            'has_more' => $hasMore,
            'has_prev' => $hasPrev,
            'next_cursor' => $nextCursor,
            'prev_cursor' => $prevCursor,
        ]);
    }

    /**
     * Handle an optional cover image upload.
     *
     * @param Request $request
     * @param int $userId
     * @param string[] $errors
     * @param bool $isUpdate
     * @return string|null Path to the uploaded cover (or null)
     */
    private function handleCoverUpload(Request $request, int $userId, array &$errors, bool $isUpdate = false): ?string
    {
        $file = $request->file('cover');
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $filename = $this->media->uploadCover($file, $userId);
                return "/uploads/covers/{$filename}.webp";
            } catch (\RuntimeException $e) {
                $errors[] = $e->getMessage();
                return null;
            }
        }

        // Allow a direct URL as fallback
        $url = trim((string) $request->input('cover_url', ''));
        if ($url !== '') {
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $errors[] = 'La URL de portada no es válida';
                return null;
            }
            return $url;
        }

        return null;
    }

    /**
     * Decode a base64 JSON cursor
     */
    private function decodeCursor(string $encoded): ?array
    {
        $data = json_decode(base64_decode($encoded), true);
        if ($data && isset($data['created_at']) && isset($data['id'])) {
            return [
                'created_at' => (int) $data['created_at'],
                'id' => (int) $data['id'],
            ];
        }
        return null;
    }

    /**
     * Encode a cursor array to base64 JSON
     */
    private function encodeCursor(array $cursor): string
    {
        return base64_encode(json_encode($cursor));
    }

    /**
     * Check if there are comments newer than the given comment
     */
    private function hasNewerComments(int $postId, $comment): bool
    {
        return $this->commentRepo->countNewer($postId, $comment->createdAt, $comment->id) > 0;
    }
}
