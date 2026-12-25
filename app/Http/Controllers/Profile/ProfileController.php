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
use App\Domain\Services\PhotoService;
use App\Domain\Services\PostService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\CommentRepository;
use App\Repository\MemberRepository;
use App\Repository\ProfileActionRepository;
use App\Repository\ProfileActivityRepository;
use App\Repository\RoleRepository;
use App\Repository\ShoutRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\MessageThrottle;
use App\Support\PhotoStorage\PhotoStorageFactory;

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
    private ProfileActivityRepository $activity;
    private ShoutRepository $shouts;
    private PhotoService $photoService;
    private PhotoStorageFactory $photoStorage;
    private RoleRepository $roles;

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
        MessageThrottle $throttle,
        ProfileActivityRepository $activity,
        ShoutRepository $shouts,
        PhotoService $photoService,
        PhotoStorageFactory $photoStorage,
        RoleRepository $roles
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
        $this->activity = $activity;
        $this->shouts = $shouts;
        $this->photoService = $photoService;
        $this->photoStorage = $photoStorage;
        $this->roles = $roles;
    }

    private function notifyStaffReport(int $reportId, int $reporterId): void
    {
        if ($reportId > 0) {
            $staffIds = $this->roles->userIdsWithPermission('admin.reports');
            $this->notifications->notifyReportCreated($staffIds, $reportId, $reporterId);
        }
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
        // Feed del perfil: ?tipo=todos|shouts|posts|comentarios|reacciones
        $activityFilter = ProfileActivityRepository::normalizeFilter(
            (string) ($request->input('tipo') ?? $request->input('actividad') ?? '')
        );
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
            'activity_groups' => $this->activity->getGroupedByUser(
                $member->id,
                $activityFilter,
                12,
                $viewerId,
                $this->auth->hasPermission('mod'),
                $this->auth->hasPermission('shout.edit_own'),
                $this->auth->hasPermission('shout.delete_own')
            ),
            'activity_filter' => $activityFilter,
            'activity_counts' => $this->activity->countsByUser(
                $member->id,
                $viewerId,
                $this->auth->hasPermission('mod')
            ),
            'followers' => $this->relatedToArray($this->members->getFollowers($member->id, 16)),
            'following' => $this->relatedToArray($this->members->getFollowing($member->id, 16)),
            'comments' => $this->comments->getLatestByUser($member->id, 5),
            'isOwnProfile' => $viewerId === $member->id,
            'canPostOnWall' => $viewerId > 0 && $this->actions->canPostOnWall($viewerId, $member->id),
            'canEditOwnShout' => $this->auth->hasPermission('shout.edit_own'),
            'canDeleteOwnShout' => $this->auth->hasPermission('shout.delete_own'),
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
     * Contexto de las acciones de shouts: sesión, CSRF y permiso de muro.
     * El dueño siempre puede; un tercero solo si privacy_wall lo permite.
     *
     * @return array{0: int, 1: Member}|null Null si ya se respondió el error
     */
    private function shoutContext(Request $request, Response $response): ?array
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
        if (!$this->actions->canPostOnWall($viewerId, $member->id)) {
            $response->json(['success' => false, 'error' => 'Este usuario no permite publicaciones en su muro'], 403);
            return null;
        }

        return [$viewerId, $member];
    }

    /**
     * Publica un shout en el perfil propio (cuadro «¿Qué estás pensando?»),
     * con adjuntos opcionales: imágenes, enlace y/o video (JSON en `attachments`).
     * El texto solo es obligatorio si no hay adjuntos.
     */
    public function createShout(Request $request, Response $response): void
    {
        $context = $this->shoutContext($request, $response);
        if ($context === null) return;
        [$viewerId, $member] = $context;

        try {
            $attachments = ShoutRepository::normalizeAttachments($request->input('attachments', []));
        } catch (\InvalidArgumentException $e) {
            $response->json(['success' => false, 'error' => $e->getMessage()], 400);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) > ShoutRepository::MAX_LENGTH) {
            $response->json(
                ['success' => false, 'error' => 'El shout debe tener como máximo ' . ShoutRepository::MAX_LENGTH . ' caracteres'],
                400
            );
            return;
        }
        if ($body === '' && $attachments === []) {
            $response->json(
                ['success' => false, 'error' => 'Escribe algo o adjunta una imagen, un enlace o un video'],
                400
            );
            return;
        }

        $throttle = $this->throttle->allowShout($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $isWallPost = $viewerId !== $member->id;
        $id = $this->shouts->create($viewerId, $body, $attachments, $isWallPost ? $member->id : null);

        if ($isWallPost) {
            $this->notifications->notify(
                $member->id,
                $viewerId,
                'wall_post',
                'shout',
                $id,
                ['username' => $this->auth->user()->username]
            );
        }

        $response->json([
            'success' => true,
            'shout' => [
                'id' => $id,
                'body' => $body,
                'created_at' => time(),
                'attachments' => ShoutRepository::decodeAttachments($attachments),
            ],
            // Conteos autoritativos del muro actual: la vista los aplica sin recargar.
            'counts' => $this->activity->countsByUser($member->id, $viewerId),
        ]);
    }

    /**
     * Sube una imagen desde la PC para adjuntarla a un shout del perfil propio.
     * Usa el mismo storage (local/Imgur/Cloudinary) y validación que Fotos,
     * pero sin crear un registro en la galería.
     */
    public function uploadShoutImage(Request $request, Response $response): void
    {
        $context = $this->shoutContext($request, $response);
        if ($context === null) return;
        [$viewerId] = $context;

        $file = $request->file('image', []);
        $error = $this->photoService->validate(is_array($file) ? $file : []);
        if ($error !== null) {
            $response->json(['success' => false, 'error' => $error], 400);
            return;
        }

        $throttle = $this->throttle->allowShoutUpload($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $driver = $this->photoStorage->make();
        $stored = $driver->store(is_array($file) ? $file : [], 'shouts/' . gmdate('Y/m'));
        if (!$stored['ok']) {
            $response->json(
                ['success' => false, 'error' => (string) ($stored['error'] ?? 'No se pudo subir la imagen.')],
                500
            );
            return;
        }

        $response->json([
            'success' => true,
            'url' => $driver->url((string) ($stored['path'] ?? '')),
        ]);
    }

    /**
     * Contexto de las acciones POST sobre un shout: sesión, CSRF, existencia
     * y visibilidad (un oculto solo existe para su autor y los moderadores).
     *
     * @return array{0: int, 1: array<string, mixed>, 2: bool}|null
     */
    private function shoutAction(Request $request, Response $response): ?array
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return null;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return null;
        }

        $viewerId = (int) $this->auth->userId();
        $isMod = $this->auth->hasPermission('mod');
        $shout = $this->shouts->findForAction((int) $request->param('id', 0));

        if ($shout === null || ($shout['isHidden'] && $viewerId !== $shout['userId'] && !$isMod)) {
            $response->json(['success' => false, 'error' => 'Shout no encontrado'], 404);
            return null;
        }

        return [$viewerId, $shout, $isMod];
    }

    /** El autor solo edita/borra su shout si su rol tiene el permiso granular; el moderador siempre puede. */
    private function canEditShout(int $viewerId, array $shout, bool $isMod): bool
    {
        return $isMod || ($viewerId === $shout['userId'] && $this->auth->hasPermission('shout.edit_own'));
    }

    private function canDeleteShout(int $viewerId, array $shout, bool $isMod): bool
    {
        return $isMod || ($viewerId === $shout['userId'] && $this->auth->hasPermission('shout.delete_own'));
    }

    /** Reacción (corazón) sobre un shout: alterna la del visitante. */
    public function toggleShoutReaction(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout] = $context;

        $result = $this->shouts->toggleReaction($shout['id'], $viewerId);

        $response->json([
            'success' => true,
            'reacted' => $result['reacted'],
            'count' => $result['count'],
        ]);
    }

    /** Comentarios de un shout (lectura pública, como los comentarios de posts). */
    public function listShoutComments(Request $request, Response $response): void
    {
        $viewerId = $this->auth->isLoggedIn() ? (int) $this->auth->userId() : 0;
        $isMod = $this->auth->hasPermission('mod');
        $shout = $this->shouts->findForAction((int) $request->param('id', 0));

        if ($shout === null || ($shout['isHidden'] && $viewerId !== $shout['userId'] && !$isMod)) {
            $response->json(['success' => false, 'error' => 'Shout no encontrado'], 404);
            return;
        }

        $response->json([
            'success' => true,
            'comments' => $this->shouts->commentsByShout($shout['id']),
        ]);
    }

    public function addShoutComment(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout] = $context;

        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 1000) {
            $response->json(['success' => false, 'error' => 'El comentario debe tener entre 1 y 1000 caracteres'], 400);
            return;
        }

        $throttle = $this->throttle->allowShoutComment($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $id = $this->shouts->addComment($shout['id'], $viewerId, $body);

        $response->json(['success' => true, 'comment' => $this->shouts->findComment($id)]);
    }

    public function reportShout(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout] = $context;

        if ($viewerId === $shout['userId']) {
            $response->json(['success' => false, 'error' => 'No puedes denunciar tu propio shout'], 400);
            return;
        }

        $description = trim((string) $request->input('description', ''));
        if (mb_strlen($description) > 500) {
            $response->json(['success' => false, 'error' => 'El detalle no puede superar los 500 caracteres'], 400);
            return;
        }

        $throttle = $this->throttle->allowShoutReport($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $reportId = $this->shouts->reportShout(
            $viewerId,
            $shout['id'],
            trim((string) $request->input('reason', '')),
            $description
        );
        $this->notifyStaffReport($reportId, $viewerId);
        $ok = $reportId > 0;

        $response->json(
            $ok
                ? ['success' => true]
                : ['success' => false, 'error' => 'Motivo no válido'],
            $ok ? 200 : 400
        );
    }

    /** Edita el texto (los adjuntos no cambian). Autor o moderador. */
    public function editShout(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout, $isMod] = $context;

        if (!$this->canEditShout($viewerId, $shout, $isMod)) {
            $error = $viewerId === $shout['userId']
                ? 'Tu rol no tiene permiso para editar shouts'
                : 'Solo el autor o un moderador pueden editar este shout';
            $response->json(['success' => false, 'error' => $error], 403);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) > ShoutRepository::MAX_LENGTH) {
            $response->json(
                ['success' => false, 'error' => 'El shout debe tener como máximo ' . ShoutRepository::MAX_LENGTH . ' caracteres'],
                400
            );
            return;
        }
        if ($body === '' && ShoutRepository::decodeAttachments($shout['attachments']) === []) {
            $response->json(['success' => false, 'error' => 'El shout no puede quedar vacío'], 400);
            return;
        }

        $this->shouts->updateBody($shout['id'], $body);

        $response->json(['success' => true, 'body' => $body]);
    }

    /** Borra el shout (y en cascada sus reacciones y comentarios). Autor o moderador. */
    public function deleteShout(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout, $isMod] = $context;

        if (!$this->canDeleteShout($viewerId, $shout, $isMod)) {
            $error = $viewerId === $shout['userId']
                ? 'Tu rol no tiene permiso para borrar shouts'
                : 'Solo el autor o un moderador pueden borrar este shout';
            $response->json(['success' => false, 'error' => $error], 403);
            return;
        }

        $this->shouts->deleteShout($shout['id']);

        $response->json(['success' => true]);
    }

    /** Oculta/muestra un shout. Solo moderadores. */
    public function hideShout(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [, $shout, $isMod] = $context;

        if (!$isMod) {
            $response->json(['success' => false, 'error' => 'Solo los moderadores pueden ocultar shouts'], 403);
            return;
        }

        $hidden = filter_var($request->input('hidden', 0), FILTER_VALIDATE_BOOLEAN);
        $this->shouts->setHidden($shout['id'], $hidden);

        $response->json(['success' => true, 'hidden' => $hidden]);
    }

    /**
     * Comparte un shout en el muro propio: crea un shout nuevo que cita al
     * original (con un comentario opcional). Compartir un compartido apunta
     * al original. Las respuestas de validación van con 200 + success=false
     * para que la vista pueda mostrar el motivo.
     */
    public function shareShout(Request $request, Response $response): void
    {
        $context = $this->shoutAction($request, $response);
        if ($context === null) return;
        [$viewerId, $shout] = $context;

        $rootId = $shout['sharedShoutId'] ?? $shout['id'];

        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) > ShoutRepository::MAX_LENGTH) {
            $response->json([
                'success' => false,
                'error' => 'El comentario debe tener como máximo ' . ShoutRepository::MAX_LENGTH . ' caracteres',
            ]);
            return;
        }

        if ($this->shouts->findShareByUser($viewerId, $rootId) !== null) {
            $response->json(['success' => false, 'error' => 'Ya compartiste este shout']);
            return;
        }

        $throttle = $this->throttle->allowShout($viewerId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']]);
            return;
        }

        $newId = $this->shouts->createSharing($viewerId, $body, $rootId);
        $originals = $this->shouts->sharedOriginals([$rootId]);
        $original = $originals[$rootId] ?? null;

        $response->json([
            'success' => true,
            'shout' => [
                'id' => $newId,
                'body' => $body,
                'created_at' => time(),
                'attachments' => [],
                'shared' => $original === null ? null : [
                    'id' => $original['id'],
                    'username' => $original['username'],
                    'profileUrl' => $original['profileUrl'],
                    'body' => $original['body'],
                    'attachments' => $original['attachments'],
                ],
            ],
            'profileUrl' => '/perfil/' . $this->auth->user()->username,
            'counts' => $this->activity->countsByUser($viewerId, $viewerId),
        ]);
    }

    /**
     * Shouts de toda la comunidad que usan un hashtag: /hashtag/{tag}.
     */
    public function hashtag(Request $request, Response $response): void
    {
        $tag = ShoutRepository::normalizeHashtag((string) $request->param('tag', ''));
        if ($tag === '') {
            $this->errorHandler->render($response, 404, 'Hashtag no válido');
            return;
        }

        $viewerId = $this->auth->isLoggedIn() ? (int) $this->auth->userId() : 0;

        $this->render($response, 'perfil/hashtag', [
            'title' => '#' . $tag,
            'meta_description' => 'Shouts con #' . $tag . ' en BigBang',
            'currentPage' => 'perfil',
            'hashtag' => $tag,
            'shouts' => $this->shouts->byHashtag(
                $tag,
                20,
                $viewerId,
                $this->auth->hasPermission('mod'),
                $this->auth->hasPermission('shout.edit_own'),
                $this->auth->hasPermission('shout.delete_own')
            ),
            'reportReasons' => $this->actions->getReportReasons(),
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

        $reportId = $this->actions->reportUser($viewerId, $member->id, $reason, $description);
        $this->notifyStaffReport($reportId, $viewerId);
        $ok = $reportId > 0;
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
