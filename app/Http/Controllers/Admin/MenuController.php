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
use App\Repository\MenuRepository;
use App\Repository\RankRepository;
use App\Support\Csrf;

final class MenuController extends BaseController
{
    private MenuRepository $menu;
    private RankRepository $ranks;
    private Csrf $csrf;

    public function __construct(
        AuthService $auth,
        MenuRepository $menu,
        RankRepository $ranks,
        Csrf $csrf
    ) {
        parent::__construct($auth);
        $this->menu = $menu;
        $this->ranks = $ranks;
        $this->csrf = $csrf;
    }

    public function index(Request $request, Response $response): void
    {
        $items = $this->menu->getAllAdmin();
        $itemsArray = array_map(fn($item) => $item->toArray(), $items);

        $this->render($response, 'menu/index', [
            'title' => 'Navegación',
            'currentPage' => 'admin/menu',
            'items' => $itemsArray,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function createForm(Request $request, Response $response): void
    {
        $parents = $this->menu->getAll();
        $ranks = $this->ranks->findAll();

        $parentsArray = array_map(fn($item) => $item->toArray(), $parents);

        $parentOptions = [['value' => '', 'label' => '-- Sin padre (nivel principal) --']];
        foreach ($parentsArray as $p) {
            $parentOptions[] = ['value' => $p['id'], 'label' => $p['label']];
        }

        $rankOptions = [['value' => '', 'label' => '-- Sin rango mínimo --']];
        foreach ($ranks as $r) {
            $rankOptions[] = ['value' => $r->id, 'label' => $r->name];
        }

        $this->render($response, 'menu/form', [
            'title' => 'Nuevo Elemento de Menú',
            'currentPage' => 'admin/menu',
            'item' => null,
            'parent_options' => $parentOptions,
            'rank_options' => $rankOptions,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function store(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $data = [
            'label' => $request->input('label', ''),
            'url' => $request->input('url', ''),
            'icon' => $request->input('icon', 'link'),
            'parent_id' => $request->input('parent_id', null),
            'position' => (int) $request->input('position', 0),
            'visibility' => $request->input('visibility', 'public'),
            'min_rank_id' => $request->input('min_rank_id', null),
            'is_active' => (int) $request->input('is_active', 1),
        ];

        if (empty($data['label']) || empty($data['url'])) {
            $response->redirect('/admin/menu/new');
            return;
        }

        $this->menu->create($data);

        $response->redirect('/admin/menu');
    }

    public function editForm(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $item = $this->menu->getById($id);

        if (!$item) {
            $response->redirect('/admin/menu');
            return;
        }

        $parents = $this->menu->getAll();
        $ranks = $this->ranks->findAll();

        $parentsArray = array_map(fn($item) => $item->toArray(), $parents);

        $parentOptions = [['value' => '', 'label' => '-- Sin padre (nivel principal) --']];
        foreach ($parentsArray as $p) {
            if ($p['id'] != $id) {
                $parentOptions[] = ['value' => $p['id'], 'label' => $p['label']];
            }
        }

        $rankOptions = [['value' => '', 'label' => '-- Sin rango mínimo --']];
        foreach ($ranks as $r) {
            $rankOptions[] = ['value' => $r->id, 'label' => $r->name];
        }

        $this->render($response, 'menu/form', [
            'title' => 'Editar Elemento de Menú',
            'currentPage' => 'admin/menu',
            'item' => $item->toArray(),
            'parent_options' => $parentOptions,
            'rank_options' => $rankOptions,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateForm(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $id = (int) $request->param('id', 0);
        if (!$id) {
            $response->redirect('/admin/menu');
            return;
        }

        $data = [
            'label' => $request->input('label', ''),
            'url' => $request->input('url', ''),
            'icon' => $request->input('icon', 'link'),
            'parent_id' => $request->input('parent_id', null),
            'position' => (int) $request->input('position', 0),
            'visibility' => $request->input('visibility', 'public'),
            'min_rank_id' => $request->input('min_rank_id', null),
            'is_active' => (int) $request->input('is_active', 1),
        ];

        $this->menu->update($id, $data);

        $response->redirect('/admin/menu');
    }

    public function toggle(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $id = (int) $request->param('id', 0);
        if (!$id) {
            $response->redirect('/admin/menu');
            return;
        }

        $item = $this->menu->getById($id);
        if (!$item) {
            $response->redirect('/admin/menu');
            return;
        }

        $this->menu->update($id, ['is_active' => $item->isActive ? 0 : 1]);

        $response->redirect('/admin/menu');
    }

    public function delete(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $id = (int) $request->param('id', 0);
        if (!$id) {
            $response->redirect('/admin/menu');
            return;
        }

        $this->menu->delete($id);

        $response->redirect('/admin/menu');
    }

    public function moveUp(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $id = (int) $request->param('id', 0);
        if (!$id) {
            $response->redirect('/admin/menu');
            return;
        }

        $items = $this->menu->getAllAdmin();
        $index = null;
        foreach (array_values($items) as $i => $item) {
            if ($item->id === $id) {
                $index = $i;
                break;
            }
        }

        if ($index !== null && $index > 0) {
            $current = $items[$index];
            $previous = $items[$index - 1];
            $this->menu->update($current->id, ['position' => $previous->position]);
            $this->menu->update($previous->id, ['position' => $current->position]);
        }

        $response->redirect('/admin/menu');
    }

    public function moveDown(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/menu');
            return;
        }

        $id = (int) $request->param('id', 0);
        if (!$id) {
            $response->redirect('/admin/menu');
            return;
        }

        $items = $this->menu->getAllAdmin();
        $index = null;
        foreach (array_values($items) as $i => $item) {
            if ($item->id === $id) {
                $index = $i;
                break;
            }
        }

        if ($index !== null && $index < count($items) - 1) {
            $current = $items[$index];
            $next = $items[$index + 1];
            $this->menu->update($current->id, ['position' => $next->position]);
            $this->menu->update($next->id, ['position' => $current->position]);
        }

        $response->redirect('/admin/menu');
    }

    public function get(Request $request, Response $response): void
    {
        $id = (int) $request->input('id', 0);
        $item = $this->menu->getById($id);

        if (!$item) {
            $response->json(['ok' => false, 'error' => 'No encontrado'], 404);
            return;
        }

        $response->json(['ok' => true, 'item' => $item->toArray()]);
    }

    public function reorder(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json(['ok' => false, 'error' => 'Token inválido'], 403);
            return;
        }

        $positions = $request->input('positions', []);
        if (!empty($positions)) {
            $this->menu->reorder($positions);
        }

        $response->json(['ok' => true]);
    }
}
