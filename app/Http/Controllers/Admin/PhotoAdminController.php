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
use App\Domain\Services\PhotoService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\PhotoRepository;
use App\Support\Csrf;

/**
 * Gestión de fotos del panel (permiso admin.photos).
 */
final class PhotoAdminController extends BaseController
{
    private PhotoRepository $photos;
    private PhotoService $service;
    private Csrf $csrf;

    public function __construct(
        AuthService $auth,
        PhotoRepository $photos,
        PhotoService $service,
        Csrf $csrf
    ) {
        parent::__construct($auth);
        $this->photos = $photos;
        $this->service = $service;
        $this->csrf = $csrf;
    }

    public function index(Request $request, Response $response): void
    {
        $search = trim((string) $request->input('search', ''));
        $photos = $this->photos->paginateAdmin($search !== '' ? $search : null);

        $items = array_map(fn ($photo): array => [
            'photo' => $photo->toArray(),
            'url' => $this->service->url($photo),
        ], $photos);

        $this->render($response, 'admin_fotos/index', [
            'title' => 'Gestión de Fotos',
            'currentPage' => 'admin/fotos',
            'items' => $items,
            'total' => $this->photos->countAll(),
            'search' => $search,
            'deleted' => $request->query('deleted') === '1',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function destroy(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $photo = $this->photos->findById($id);

        if (!$this->csrf->validate((string) $request->input('_token', '')) || $photo === null) {
            $response->redirect('/admin/fotos');
            return;
        }

        // Se pasa el propio autor para reutilizar el borrado del servicio
        // (borra archivo en el almacenamiento correspondiente y la fila).
        $this->service->delete($photo, $photo->user_id);
        $response->redirect('/admin/fotos?deleted=1');
    }
}
