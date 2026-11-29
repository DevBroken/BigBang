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
use App\Repository\RankRepository;
use App\Repository\MemberRepository;
use App\Domain\Entities\Rank;
use App\Support\Csrf;
use App\Support\ErrorHandler;

final class RankController extends BaseController
{
    private RankRepository $ranks;
    private MemberRepository $members;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(
        AuthService $auth,
        RankRepository $ranks,
        MemberRepository $members,
        Csrf $csrf,
        ErrorHandler $errorHandler
    ) {
        parent::__construct($auth);
        $this->ranks = $ranks;
        $this->members = $members;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    public function index(Request $request, Response $response): void
    {
        $ranks = $this->ranks->findAll();

        $ranksData = array_map(function ($rank) {
            return [
                'id' => $rank->id,
                'slug' => $rank->slug,
                'name' => $rank->name,
                'min_points' => $rank->minPoints,
                'min_days' => $rank->minDays,
                'min_posts' => $rank->minPosts,
                'min_photos' => $rank->minPhotos,
                'min_comments' => $rank->minComments,
                'badge_icon' => $rank->badgeIcon,
                'badge_color' => $rank->badgeColor,
                'sort_order' => $rank->sortOrder,
                'is_active' => $rank->isActive,
                'users_count' => $this->ranks->countUsersByRank($rank->id),
            ];
        }, $ranks);

        $this->render($response, 'ranks/index', [
            'title' => 'Rangos',
            'currentPage' => 'admin/ranks',
            'ranks' => $ranksData,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function new(Request $request, Response $response): void
    {
        $this->render($response, 'ranks/form', [
            'title' => 'Nuevo Rango',
            'currentPage' => 'admin/ranks',
            'rank' => null,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function store(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/ranks');
            return;
        }

        $name = trim($request->input('name', ''));
        $slug = $this->generateSlug($name);

        if (empty($name)) {
            $response->redirect('/admin/ranks/new');
            return;
        }

        if ($this->ranks->existsBySlug($slug)) {
            $response->redirect('/admin/ranks/new');
            return;
        }

        $rank = new Rank();
        $rank->slug = $slug;
        $rank->name = $name;
        $rank->minPoints = (int) $request->input('min_points', 0);
        $rank->minDays = (int) $request->input('min_days', 0);
        $rank->minPosts = (int) $request->input('min_posts', 0);
        $rank->minPhotos = (int) $request->input('min_photos', 0);
        $rank->minComments = (int) $request->input('min_comments', 0);
        $rank->badgeIcon = $request->input('badge_icon', 'icon-award');
        $rank->badgeColor = $request->input('badge_color', '#6366f1');
        $rank->sortOrder = (int) $request->input('sort_order', 0);
        $rank->isActive = true;

        $id = $this->ranks->create($rank);
        $response->redirect('/admin/ranks/edit/' . $id);
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $rank = $this->ranks->findById($id);

        if ($rank === null) {
            $this->errorHandler->render($response, 404, 'Rango no encontrado');
            return;
        }

        $this->render($response, 'ranks/form', [
            'title' => 'Editar: ' . $rank->name,
            'currentPage' => 'admin/ranks',
            'rank' => $rank->toArray(),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function update(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/ranks');
            return;
        }

        $id = (int) $request->param('id', 0);
        $rank = $this->ranks->findById($id);

        if ($rank === null) {
            $this->errorHandler->render($response, 404, 'Rango no encontrado');
            return;
        }

        $name = trim($request->input('name', $rank->name));
        $slug = $this->generateSlug($name);

        if ($this->ranks->existsBySlug($slug, $id)) {
            $response->redirect('/admin/ranks/edit/' . $id);
            return;
        }

        $this->ranks->update($id, [
            'slug' => $slug,
            'name' => $name,
            'min_points' => (int) $request->input('min_points', $rank->minPoints),
            'min_days' => (int) $request->input('min_days', $rank->minDays),
            'min_posts' => (int) $request->input('min_posts', $rank->minPosts),
            'min_photos' => (int) $request->input('min_photos', $rank->minPhotos),
            'min_comments' => (int) $request->input('min_comments', $rank->minComments),
            'badge_icon' => $request->input('badge_icon', $rank->badgeIcon),
            'badge_color' => $request->input('badge_color', $rank->badgeColor),
            'sort_order' => (int) $request->input('sort_order', $rank->sortOrder),
            'is_active' => $request->input('is_active') === '1' ? 1 : 0,
        ]);

        $response->redirect('/admin/ranks');
    }

    public function delete(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/ranks');
            return;
        }

        $id = (int) $request->param('id', 0);
        $this->ranks->delete($id);
        $response->redirect('/admin/ranks');
    }

    public function assigns(Request $request, Response $response): void
    {
        $rankId = (int) $request->input('rank', 0);
        $ranks = array_map(fn($r) => $r->toArray(), $this->ranks->findAll());

        $users = [];
        $selectedRank = null;
        if ($rankId > 0) {
            $selectedRank = $this->ranks->findById($rankId);
            $users = $this->ranks->getUsersByRank($rankId);
        }

        $this->render($response, 'ranks/assigns', [
            'title' => 'Usuarios por Rango',
            'currentPage' => 'admin/ranks',
            'ranks' => $ranks,
            'selected_rank' => $rankId,
            'selected_rank_data' => $selectedRank ? $selectedRank->toArray() : null,
            'users' => $users,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function promote(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $userId = (int) $request->input('user_id', 0);
        $member = $this->members->findById($userId);

        if ($member === null) {
            $response->json($this->errorHandler->toArray(404, 'Usuario no encontrado'), 404);
            return;
        }

        $nextRank = $this->ranks->getNextRank($member->rankId);
        if ($nextRank === null) {
            $response->json(['ok' => false, 'error' => 'No hay siguiente rango disponible']);
            return;
        }

        $this->ranks->updateMemberRank($userId, $nextRank->id);
        $response->json(['ok' => true, 'rank' => $nextRank->toArray()]);
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-') ?: 'rank-' . time();
    }
}
