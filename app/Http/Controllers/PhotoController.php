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

    public function __construct(
        AuthService $auth,
        PhotoRepository $photos,
        PhotoService $service,
        Csrf $csrf,
        NotificationService $notifications,
        MemberRepository $members
    ) {
        parent::__construct($auth);
        $this->photos = $photos;
        $this->service = $service;
        $this->csrf = $csrf;
        $this->notifications = $notifications;
        $this->members = $members;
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
        $this->render($response, 'fotos/show', [
            'title' => $photo->title,
            'currentPage' => 'fotos',
            'photo' => $photo->toArray(),
            'url' => $this->service->url($photo),
            'aspect' => $this->aspect($photo->width, $photo->height),
            'isFavorite' => $this->photos->isFavorite($photo->id, $userId),
            'isOwner' => $photo->user_id === $userId,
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
        $result = $this->service->upload(is_array($file) ? $file : [], $userId, $title, $description);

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
