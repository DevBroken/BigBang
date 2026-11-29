<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Profile
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Profile;

use App\Auth\AuthService;
use App\Core\WidgetRegistry;
use App\Domain\Entities\Member;
use App\Domain\Services\NotificationService;
use App\Domain\Services\PostService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\CommentRepository;
use App\Repository\MemberRepository;
use App\Repository\ProfileActionRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\MessageThrottle;

/**
 * Profile Controller - Public profile pages
 */
final class ProfileController extends BaseController
{
    private MemberRepository $members;
    private CommentRepository $comments;
    private PostService $postService;
    private ErrorHandler $errorHandler;
    private WidgetRegistry $widgets;
    private ProfileActionRepository $actions;
    private NotificationService $notifications;
    private Csrf $csrf;
    private MessageThrottle $throttle;

    public function __construct(
        AuthService $auth,
        MemberRepository $members,
        CommentRepository $comments,
        PostService $postService,
        ErrorHandler $errorHandler,
        WidgetRegistry $widgets,
        ProfileActionRepository $actions,
        NotificationService $notifications,
        Csrf $csrf,
        MessageThrottle $throttle
    ) {
        parent::__construct($auth);
        $this->members = $members;
        $this->comments = $comments;
        $this->postService = $postService;
        $this->errorHandler = $errorHandler;
        $this->widgets = $widgets;
        $this->actions = $actions;
        $this->notifications = $notifications;
        $this->csrf = $csrf;
        $this->throttle = $throttle;
    }

    private function memberToArray($member): array
    {
        return [
            'id' => $member->id,
            'username' => $member->username,
            'email' => $member->email,
            'role' => $member->role,
            'rankId' => $member->rankId,
            'points' => $member->points,
            'postsCount' => $member->postsCount,
            'commentsCount' => $member->commentsCount,
            'isActive' => $member->isActive,
            'isBanned' => $member->isBanned,
            'registerIp' => $member->registerIp,
            'lastIp' => $member->lastIp,
            'lastActive' => $member->lastActive,
            'lastLogin' => $member->lastLogin,
            'registeredAt' => $member->registeredAt,
            'createdAt' => $member->createdAt,
            'updatedAt' => $member->updatedAt,
            'avatar' => $member->avatar,
            'cover' => $member->cover,
            'bio' => $member->bio,
            'website' => $member->website,
            'location' => $member->location,
            'gender' => $member->gender,
            'countryCode' => $member->countryCode,
            'birthdate' => $member->birthdate,
            'signature' => $member->signature,
            'socialLinks' => $member->socialLinks ?? [],
            // Computed values (methods called in templates)
            'avatarUrl' => $member->getAvatarUrl(120),
            'avatarFallback' => $member->getAvatarFallback(120),
            'coverUrl' => $member->getCoverUrl(),
            'coverFallback' => $member->getCoverFallback(),
            'isOnline' => $member->isOnline(),
        ];
    }

    public function show(Request $request, Response $response): void
    {
        $username = $request->param('username', '');

        $member = $this->members->findByUsernameWithConfig($username);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        if ($member->isBanned && !$this->auth->hasPermission('mod')) {
            $this->errorHandler->render($response, 403, 'Usuario baneado');
            return;
        }

        $posts = $this->postService->getByUser($member->id, 6);
        $profileUrl = '/perfil/' . $member->username;
        $coverUrl = $member->cover ? $member->getCoverUrl() : null;
        $viewerId = $this->auth->isLoggedIn() ? (int) $this->auth->userId() : 0;

        $this->render($response, 'perfil/index', [
            'title' => 'Perfil de ' . $member->username,
            'meta_description' => 'Perfil de ' . $member->username . ($member->bio ? ' - ' . $member->bio : ''),
            'canonical_url' => $profileUrl,
            'og_url' => $profileUrl,
            'og_image' => $coverUrl,
            'og_type' => 'profile',
            'twitter_card' => 'summary_large_image',
            'profile' => $this->memberToArray($member),
            'posts' => $posts,
            'followers' => $this->relatedToArray($this->members->getFollowers($member->id, 16)),
            'following' => $this->relatedToArray($this->members->getFollowing($member->id, 16)),
            'comments' => $this->comments->getLatestByUser($member->id, 5),
            'isOwnProfile' => $viewerId === $member->id,
            'isFollowing' => $viewerId > 0 && $this->actions->isFollowing($viewerId, $member->id),
            'isBlocked' => $viewerId > 0 && $this->actions->isBlocking($viewerId, $member->id),
            'canMessage' => $viewerId > 0 && !$this->actions->hasBlockBetween($viewerId, $member->id)
                && $this->actions->canMessage($viewerId, $member->id),
            'reportReasons' => $this->actions->getReportReasons(),
            'csrf' => $this->csrf->generate(),
            'sidebar_widgets' => $this->widgets->getOrderedWidgets(WidgetRegistry::PROFILE_ZONE),
        ]);
    }

    /**
     * Acciones POST: requieren sesión y CSRF. Resuelven al usuario objetivo
     * desde el username de la ruta.
     */
    private function actionContext(Request $request, Response $response): ?array
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return null;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return null;
        }

        $member = $this->members->findByUsernameWithConfig((string) $request->param('username', ''));
        if ($member === null) {
            $response->json(['success' => false, 'error' => 'Usuario no encontrado'], 404);
            return null;
        }

        $viewerId = (int) $this->auth->userId();
        if ($viewerId === $member->id) {
            $response->json(['success' => false, 'error' => 'No puedes hacer esto en tu propio perfil'], 400);
            return null;
        }

        return [$viewerId, $member];
    }

    public function toggleFollow(Request $request, Response $response): void
    {
        $context = $this->actionContext($request, $response);
        if ($context === null) return;
        [$viewerId, $member] = $context;

        if ($this->actions->hasBlockBetween($viewerId, $member->id)) {
            $response->json(['success' => false, 'error' => 'No puedes seguir a este usuario'], 403);
            return;
        }

        $following = $this->actions->toggleFollow($viewerId, $member->id);

        if ($following) {
            $this->notifications->notify(
                $member->id,
                $viewerId,
                'user_followed',
                'user',
                $member->id,
                ['username' => $this->auth->user()->username]
            );
        }

        $response->json(['success' => true, 'following' => $following]);
    }

    public function sendMessage(Request $request, Response $response): void
    {
        $context = $this->actionContext($request, $response);
        if ($context === null) return;
        [$viewerId, $member] = $context;

        if ($this->actions->hasBlockBetween($viewerId, $member->id)
            || !$this->actions->canMessage($viewerId, $member->id)) {
            $response->json(['success' => false, 'error' => 'Este usuario no acepta mensajes nuevos'], 403);
            return;
        }

        $throttle = $this->throttle->allow($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) < 5 || mb_strlen($body) > 2000) {
            $response->json(['success' => false, 'error' => 'El mensaje debe tener entre 5 y 2000 caracteres'], 400);
            return;
        }

        $conversationId = $this->actions->startConversation($viewerId, $member->id);
        $this->actions->sendMessage($conversationId, $viewerId, $body);

        $this->notifications->notify(
            $member->id,
            $viewerId,
            'message_received',
            'message',
            $conversationId,
            ['username' => $this->auth->user()->username, 'conversation_id' => $conversationId]
        );

        $response->json(['success' => true, 'conversation_id' => $conversationId]);
    }

    public function toggleBlock(Request $request, Response $response): void
    {
        $context = $this->actionContext($request, $response);
        if ($context === null) return;
        [$viewerId, $member] = $context;

        $blocked = $this->actions->toggleBlock($viewerId, $member->id);
        $response->json(['success' => true, 'blocked' => $blocked]);
    }

    public function report(Request $request, Response $response): void
    {
        $context = $this->actionContext($request, $response);
        if ($context === null) return;
        [$viewerId, $member] = $context;

        $reason = (string) $request->input('reason', '');
        $allowed = array_column($this->actions->getReportReasons(), 'slug');
        if (!in_array($reason, $allowed, true)) {
            $response->json(['success' => false, 'error' => 'Motivo no válido'], 400);
            return;
        }

        $description = trim((string) $request->input('description', ''));
        if (mb_strlen($description) > 1000) {
            $response->json(['success' => false, 'error' => 'La descripción es demasiado larga'], 400);
            return;
        }

        $ok = $this->actions->reportUser($viewerId, $member->id, $reason, $description);
        $response->json(
            $ok ? ['success' => true] : ['success' => false, 'error' => 'No se pudo enviar el reporte'],
            $ok ? 200 : 500
        );
    }

    /**
     * Convierte las filas ligeras de seguidores/seguidos en datos de template
     * con la URL de avatar calculada.
     */
    private function relatedToArray(array $rows): array
    {
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'username' => $row['username'],
            'role' => $row['role'],
            'avatarUrl' => Member::avatarUrl($row['avatar'] ?? null, 64),
            'avatarFallback' => Member::avatarFallback($row['avatar'] ?? null, 64),
        ], $rows);
    }

    public function posts(Request $request, Response $response): void
    {
        $username = $request->param('username', '');

        $member = $this->members->findByUsernameWithConfig($username);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        $page = max(1, (int) $request->input('page', 1));
        $posts = $this->postService->getByUser($member->id, 12, $page);

        $this->render($response, 'perfil/posts', [
            'title' => 'Posts de ' . $member->username,
            'profile' => $this->memberToArray($member),
            'posts' => $posts,
            // 'currentPage' se usa en base-head para cargar perfil.css / perfil.js
            'currentPage' => 'perfil',
            'page' => $page,
            'sidebar_widgets' => $this->widgets->getOrderedWidgets(WidgetRegistry::PROFILE_ZONE),
        ]);
    }
}
