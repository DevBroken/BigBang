<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers;

use App\Auth\AuthService;
use App\Domain\Services\NotificationService;
use App\Domain\Services\PhotoService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Repository\PhotoRepository;
use App\Repository\RoleRepository;
use App\Support\Csrf;

/**
 * Galería de fotos: subida, colección propia y favoritos.
 */
final class PhotoController extends BaseController
{
    private PhotoRepository $photos;
    private PhotoService $service;
    private Csrf $csrf;
    private NotificationService $notifications;
    private MemberRepository $members;
    private RoleRepository $roles;

    public function __construct(
        AuthService $auth,
        PhotoRepository $photos,
        PhotoService $service,
        Csrf $csrf,
        NotificationService $notifications,
        MemberRepository $members,
        RoleRepository $roles
    ) {
        parent::__construct($auth);
        $this->photos = $photos;
        $this->service = $service;
        $this->csrf = $csrf;
        $this->notifications = $notifications;
        $this->members = $members;
        $this->roles = $roles;
    }

    public function index(Request $request, Response $response): void
    {
        $this->listing($request, $response, 'all', 'Fotos');
    }

    public function mine(Request $request, Response $response): void
    {
        $this->listing($request, $response, 'mine', 'Mis fotos');
    }

    public function favorites(Request $request, Response $response): void
    {
        $this->listing($request, $response, 'favorites', 'Mis favoritos');
    }

    public function show(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if ($photo === null) {
            $response->redirect('/fotos');
            return;
        }

        $userId = (int) $this->auth->userId();

        // Otras fotos del autor (mínimo 5 si las tiene), sin la actual.
        $authorPhotos = [];
        foreach ($this->photos->byUser($photo->user_id, 7) as $other) {
            if ($other->id === $photo->id) {
                continue;
            }
            $authorPhotos[] = [
                'photo' => $other->toArray(),
                'url' => $this->service->url($other),
                'aspect' => $this->aspect($other->width, $other->height),
            ];
            if (count($authorPhotos) >= 6) {
                break;
            }
        }

        $this->render($response, 'fotos/show', [
            'title' => $photo->title,
            'currentPage' => 'fotos',
            'photo' => $photo->toArray(),
            'url' => $this->service->url($photo),
            'aspect' => $this->aspect($photo->width, $photo->height),
            'descriptionLong' => $photo->description !== null
                && (mb_strlen($photo->description) > 240 || substr_count($photo->description, "\n") >= 3),
            'isFavorite' => $this->photos->isFavorite($photo->id, $userId),
            'isVoted' => $this->photos->isVoted($photo->id, $userId),
            'isOwner' => $photo->user_id === $userId,
            'authorPhotos' => $authorPhotos,
            'comments' => $this->photos->commentsByPhoto($photo->id),
            'reportReasons' => $this->photos->getReportReasons(),
            'reported' => $request->query('reported') === '1',
            'edited' => $request->query('edited') === '1',
            'error' => (string) $request->query('error', ''),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function uploadForm(Request $request, Response $response): void
    {
        $this->renderUpload($response, []);
    }

    public function store(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $title = (string) $request->input('title', '');
        $description = (string) $request->input('description', '');
        $file = $request->file('image', []);

        if (!$this->csrf->validate($token)) {
            $this->renderUpload($response, ['Permiso denegado (token inválido).']);
            return;
        }

        $userId = (int) $this->auth->userId();
        $allowDownloads = (string) $request->input('allow_downloads', '') === '1';
        $result = $this->service->upload(is_array($file) ? $file : [], $userId, $title, $description, $allowDownloads);

        if (!$result['ok'] || $result['photo'] === null) {
            $this->renderUpload($response, [(string) $result['error']]);
            return;
        }

        // Notificar solo a los seguidores: el autor ya sabe que subió la foto.
        $followers = $this->members->getFollowers($userId, 200);
        $ids = array_map(static fn (array $f): int => (int) $f['id'], $followers);
        if ($ids !== []) {
            $this->notifications->broadcastToUsers($ids, $userId, 'photo_created', 'photo', $result['photo']->id);
        }

        $response->redirect('/fotos/' . $result['photo']->id . '?created=1');
    }

    public function toggleFavorite(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate($token) || $photo === null) {
            $response->redirect('/fotos/' . $id);
            return;
        }

        $userId = (int) $this->auth->userId();
        $result = $this->photos->toggleFavorite($id, $userId);

        if ($result['favorite'] && $photo->user_id !== $userId) {
            $this->notifications->notify($photo->user_id, $userId, 'photo_favorited', 'photo', $id);
        }

        $response->redirect('/fotos/' . $id);
    }

    public function toggleVote(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate($token) || $photo === null) {
            $response->redirect('/fotos/' . $id);
            return;
        }

        $userId = (int) $this->auth->userId();
        $result = $this->photos->toggleVote($id, $userId);

        if ($result['voted'] && $photo->user_id !== $userId) {
            $this->notifications->notify($photo->user_id, $userId, 'photo_liked', 'photo', $id, ['target_title' => $photo->title]);
        }

        $response->redirect('/fotos/' . $id);
    }

    public function storeComment(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);
        $redirect = '/fotos/' . $id . '#comentarios';

        if (!$this->csrf->validate($token) || $photo === null) {
            $response->redirect($redirect);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 1000) {
            $response->redirect('/fotos/' . $id . '?error=comentario#comentarios');
            return;
        }

        $userId = (int) $this->auth->userId();
        $this->photos->addComment($id, $userId, $body);

        if ($photo->user_id !== $userId) {
            $this->notifications->notify($photo->user_id, $userId, 'photo_commented', 'photo', $id, ['target_title' => $photo->title]);
        }

        $response->redirect($redirect);
    }

    public function reportPhoto(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate($token) || $photo === null) {
            $response->redirect('/fotos/' . $id);
            return;
        }

        $userId = (int) $this->auth->userId();
        $description = trim((string) $request->input('description', ''));

        if ($photo->user_id === $userId || mb_strlen($description) > 500) {
            $response->redirect('/fotos/' . $id . '?error=denuncia');
            return;
        }

        $reportId = $this->photos->reportPhoto(
            $userId,
            $id,
            trim((string) $request->input('reason', '')),
            $description
        );

        if ($reportId > 0) {
            $staffIds = $this->roles->userIdsWithPermission('admin.reports');
            $this->notifications->notifyReportCreated($staffIds, $reportId, $userId);
        }

        $response->redirect($reportId > 0 ? '/fotos/' . $id . '?reported=1' : '/fotos/' . $id . '?error=denuncia');
    }

    /**
     * Sirve la imagen solo dentro del sitio: si alguien copia el enlace y
     * lo abre en una pestaña nueva (navegación directa) o lo enlaza desde
     * otro sitio, recibe la imagen genérica en vez de la foto.
     */
    public function image(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if ($photo === null || $this->isDirectNavigation($request)) {
            $this->sendPlaceholder($response, $photo === null ? 404 : 200);
            return;
        }

        $contents = $this->service->contents($photo);
        if ($contents === null || $contents === '') {
            $this->sendPlaceholder($response);
            return;
        }

        $this->sendBytes($response, $contents, $this->service->mimeType($photo, $contents));
    }

    /**
     * Descarga el archivo original. Solo si el autor lo permitió al subir
     * la foto (o si pide su propia foto).
     */
    public function download(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if ($photo === null) {
            $response->redirect('/fotos');
            return;
        }

        $userId = (int) $this->auth->userId();
        if (!$photo->allow_downloads && $photo->user_id !== $userId) {
            $response->redirect('/fotos/' . $id . '?error=descarga');
            return;
        }

        $contents = $this->service->contents($photo);
        if ($contents === null || $contents === '') {
            $response->redirect('/fotos/' . $id . '?error=descarga');
            return;
        }

        $mime = $this->service->mimeType($photo, $contents);
        $slug = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $photo->title), '-');
        $filename = ($slug !== '' ? $slug : 'foto') . '.' . $this->service->extensionFor($mime);

        $response->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->sendBytes($response, $contents, $mime);
    }

    /**
     * Apertura directa de la URL de imagen (pestaña nueva, «copiar imagen»)
     * o enlace desde otro dominio: no es una carga dentro de la galería.
     */
    private function isDirectNavigation(Request $request): bool
    {
        $dest = strtolower((string) $request->header('Sec-Fetch-Dest', ''));
        $mode = strtolower((string) $request->header('Sec-Fetch-Mode', ''));
        if ($dest === 'document' || $dest === 'iframe' || $mode === 'navigate') {
            return true;
        }

        $accept = strtolower((string) $request->header('Accept', ''));
        if ($accept !== '' && str_contains($accept, 'text/html') && !str_contains($accept, 'image/')) {
            return true;
        }

        $referer = (string) $request->header('Referer', '');
        if ($referer !== '') {
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $host = parse_url('http://' . (string) $request->server('HTTP_HOST', ''), PHP_URL_HOST);
            if (is_string($refererHost) && is_string($host) && $refererHost !== '' && $host !== '' && strcasecmp($refererHost, $host) !== 0) {
                return true;
            }
        }

        return false;
    }

    private function sendPlaceholder(Response $response, int $status = 200): void
    {
        $response->status($status);
        $this->sendBytes($response, PhotoService::placeholderSvg(), 'image/svg+xml');
    }

    private function sendBytes(Response $response, string $contents, string $mime): void
    {
        $response->header('Content-Type', $mime);
        $response->header('Content-Length', (string) strlen($contents));
        $response->header('Cache-Control', 'private, max-age=3600');
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->text($contents);
        $response->header('Content-Type', $mime);
    }

    public function editForm(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if ($photo === null || $photo->user_id !== (int) $this->auth->userId()) {
            $response->redirect($photo === null ? '/fotos' : '/fotos/' . $id);
            return;
        }

        $this->renderEdit($response, $photo, []);
    }

    public function update(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate($token) || $photo === null || $photo->user_id !== (int) $this->auth->userId()) {
            $response->redirect($photo === null ? '/fotos' : '/fotos/' . $id);
            return;
        }

        $title = trim((string) $request->input('title', ''));
        $description = trim((string) $request->input('description', ''));
        $allowDownloads = (string) $request->input('allow_downloads', '') === '1';

        if ($title === '' || mb_strlen($title) > 150) {
            $photo->title = $title !== '' ? $title : $photo->title;
            $photo->description = $description !== '' ? $description : null;
            $photo->allow_downloads = $allowDownloads;
            $this->renderEdit($response, $photo, ['El título es obligatorio y no puede superar los 150 caracteres.']);
            return;
        }

        $this->photos->updateData(
            $id,
            (int) $this->auth->userId(),
            $title,
            $description !== '' ? $description : null,
            $allowDownloads
        );

        $response->redirect('/fotos/' . $id . '?edited=1');
    }

    private function renderEdit(Response $response, \App\Domain\Entities\Photo $photo, array $errors): void
    {
        $this->render($response, 'fotos/edit', [
            'title' => 'Editar foto',
            'currentPage' => 'fotos',
            'photo' => $photo->toArray(),
            'errors' => $errors,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function destroy(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate($token) || $photo === null) {
            $response->redirect('/fotos/mias');
            return;
        }

        $this->service->delete($photo, (int) $this->auth->userId());
        $response->redirect('/fotos/mias');
    }

    private function listing(Request $request, Response $response, string $mode, string $title): void
    {
        $userId = (int) $this->auth->userId();
        $photos = match ($mode) {
            'mine' => $this->photos->byUser($userId, 24),
            'favorites' => $this->photos->favoritesByUser($userId, 24),
            default => $this->photos->latest(24),
        };

        $favoriteIds = $this->photos->favoriteIds($userId, array_map(
            static fn ($photo): int => $photo->id,
            $photos
        ));

        $items = [];
        foreach ($photos as $photo) {
            $items[] = [
                'photo' => $photo->toArray(),
                'url' => $this->service->url($photo),
                'aspect' => $this->aspect($photo->width, $photo->height),
                'is_favorite' => in_array($photo->id, $favoriteIds, true),
            ];
        }

        $this->render($response, 'fotos/index', [
            'title' => $title,
            'currentPage' => 'fotos',
            'mode' => $mode,
            'items' => $items,
            'created' => $request->query('created') === '1',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    private function aspect(?int $width, ?int $height): string
    {
        if ($width === null || $height === null || $width < 1 || $height < 1) {
            return '1.333';
        }

        return number_format($width / $height, 3, '.', '');
    }

    /**
     * @param string[] $errors
     */
    private function renderUpload(Response $response, array $errors): void
    {
        $this->render($response, 'fotos/upload', [
            'title' => 'Subir foto',
            'currentPage' => 'fotos',
            'errors' => $errors,
            'csrf' => $this->csrf->generate(),
        ]);
    }
}
