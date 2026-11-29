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
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Admin User Management Controller
 */
final class UserController extends BaseController
{
    private MemberRepository $members;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(AuthService $auth, MemberRepository $members, Csrf $csrf, ErrorHandler $errorHandler)
    {
        parent::__construct($auth);
        $this->members = $members;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    /**
     * A principal may only manage accounts strictly below its own role level,
     * and never itself. Prevents moderators from taking over administrator
     * accounts even if they reach an admin endpoint.
     */
    private function canManage(int $targetId): bool
    {
        $actor = $this->auth->user();
        if ($actor === null || $actor->id === $targetId) {
            return false;
        }

        $target = $this->members->findById($targetId);
        if ($target === null) {
            return false;
        }

        // El propio usuario ya se descartó arriba. Un admin sí puede gestionar
        // a otro admin; un mod no puede gestionar a alguien de nivel superior.
        return $this->auth->currentRoleLevel() >= $this->auth->roleLevel($target->role);
    }

    private function deny(Response $response, bool $json): void
    {
        if ($json) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }
        $this->errorHandler->render($response, 403, 'Permiso denegado');
    }

    public function index(Request $request, Response $response): void
    {
        $search = $request->input('search', '');
        $role = $request->input('role', '');

        $cursor = null;
        if ($request->input('cursor')) {
            $cursorData = json_decode(base64_decode($request->input('cursor')), true);
            if ($cursorData) {
                $cursor = $cursorData;
            }
        }

        $result = $this->members->paginate($search, $role, 20, $cursor);

        $this->render($response, 'usuarios/index', [
            'title' => 'Gestión de Usuarios',
            'currentPage' => 'admin/users',
            'users' => $result['items'],
            'next_cursor' => $result['next_cursor'] ? base64_encode(json_encode($result['next_cursor'])) : null,
            'search' => $search,
            'role' => $role,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function show(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $member = $this->members->findWithConfig($id);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        $this->render($response, 'usuarios/show', [
            'title' => 'Usuario: ' . $member->username,
            'currentPage' => 'admin/users',
            'profile' => $this->memberToArray($member),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $member = $this->members->findWithConfig($id);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        $this->render($response, 'usuarios/edit', [
            'title' => 'Editar: ' . $member->username,
            'currentPage' => 'admin/users',
            'member' => $member,
            'csrf' => $this->csrf->generate(),
            'generatedPassword' => null,
        ]);
    }

    public function update(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/users');
            return;
        }

        $id = (int) $request->param('id', 0);
        $member = $this->members->findById($id);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        if (!$this->canManage($id)) {
            $this->deny($response, false);
            return;
        }

        $username = trim($request->input('username', $member->username));
        $email = strtolower(trim($request->input('email', $member->email)));
        $role = $request->input('role', $member->role);
        $allowedRoles = ['user', 'vip', 'mod', 'admin'];

        if (strlen($username) < 3) {
            $response->redirect('/admin/users/edit/' . $id);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response->redirect('/admin/users/edit/' . $id);
            return;
        }
        if (!in_array($role, $allowedRoles, true)) {
            $response->redirect('/admin/users/edit/' . $id);
            return;
        }

        if ($this->auth->currentRoleLevel() < $this->auth->roleLevel($role)) {
            $this->deny($response, false);
            return;
        }

        if ($username !== $member->username && $this->members->existsByUsername($username, $id)) {
            $response->redirect('/admin/users/edit/' . $id);
            return;
        }
        if ($email !== $member->email && $this->members->existsByEmail($email, $id)) {
            $response->redirect('/admin/users/edit/' . $id);
            return;
        }

        $this->members->updateUsername($id, $username);
        $this->members->updateEmail($id, $email);
        $this->members->updateRole($id, $role);
        $this->members->setActive($id, $request->input('is_active') === '1');
        $this->members->setBanned($id, $request->input('is_banned') === '1');

        $response->redirect('/admin/users/edit/' . $id);
    }

    public function resetPassword(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/users');
            return;
        }

        $id = (int) $request->param('id', 0);
        $member = $this->members->findById($id);

        if ($member === null) {
            $this->errorHandler->render($response, 404, 'Usuario no encontrado');
            return;
        }

        if (!$this->canManage($id)) {
            $this->deny($response, false);
            return;
        }

        $password = $this->generateRandomPassword(12);
        $this->members->updatePassword($id, $this->auth->password()->create($password));

        $member = $this->members->findWithConfig($id);

        $this->render($response, 'usuarios/edit', [
            'title' => 'Editar: ' . $member->username,
            'currentPage' => 'admin/users',
            'member' => $member,
            'csrf' => $this->csrf->generate(),
            'generatedPassword' => $password,
        ]);
    }

    private function generateRandomPassword(int $length = 12): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }

    public function updateRole(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $role = $request->input('role', 'user');
        $allowed = ['user', 'vip', 'mod', 'admin'];

        if (!in_array($role, $allowed, true)) {
            $response->json($this->errorHandler->toArray(422, 'Rol inválido'), 422);
            return;
        }

        if (!$this->canManage($id) || $this->auth->currentRoleLevel() < $this->auth->roleLevel($role)) {
            $this->deny($response, true);
            return;
        }

        $this->members->updateRole($id, $role);
        $response->json(['ok' => true]);
    }

    public function toggleBan(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $member = $this->members->findById($id);

        if ($member === null) {
            $response->json($this->errorHandler->toArray(404, 'Usuario no encontrado'), 404);
            return;
        }

        if (!$this->canManage($id)) {
            $this->deny($response, true);
            return;
        }

        $this->members->setBanned($id, !$member->isBanned);
        $response->json(['ok' => true, 'is_banned' => !$member->isBanned]);
    }

    public function toggleActive(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $id = (int) $request->input('id', 0);
        $member = $this->members->findById($id);

        if ($member === null) {
            $response->json($this->errorHandler->toArray(404, 'Usuario no encontrado'), 404);
            return;
        }

        if (!$this->canManage($id)) {
            $this->deny($response, true);
            return;
        }

        $this->members->setActive($id, !$member->isActive);
        $response->json(['ok' => true, 'is_active' => !$member->isActive]);
    }

    private function memberToArray($member): array
    {
        return [
            'id' => $member->id,
            'username' => $member->username,
            'email' => $member->email,
            'role' => $member->role,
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
            'avatarUrl' => $member->getAvatarUrl(120),
            'avatarFallback' => $member->getAvatarFallback(120),
            'isOnline' => $member->isOnline(),
        ];
    }
}
