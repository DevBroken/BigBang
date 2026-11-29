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
use App\Repository\RoleRepository;
use App\Repository\MemberRepository;
use App\Domain\Entities\Role;
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Admin Role Controller
 */
final class RoleController extends BaseController
{
    private RoleRepository $roles;
    private MemberRepository $members;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(
        AuthService $auth,
        RoleRepository $roles,
        MemberRepository $members,
        Csrf $csrf,
        ErrorHandler $errorHandler
    ) {
        parent::__construct($auth);
        $this->roles = $roles;
        $this->members = $members;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    /**
     * Only roles strictly below the actor's level may be modified.
     */
    private function canManageRole(int $roleId): bool
    {
        $role = $this->roles->findById($roleId);
        return $role !== null && $role->level < $this->auth->currentRoleLevel();
    }

    /**
     * Only users strictly below the actor's level may be reassigned, and
     * never the actor themselves.
     */
    private function canManageUser(int $userId): bool
    {
        $actor = $this->auth->user();
        if ($actor === null || $actor->id === $userId) {
            return false;
        }

        $target = $this->members->findById($userId);
        return $target !== null
            && $this->auth->currentRoleLevel() > $this->auth->roleLevel($target->role);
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
        $roles = $this->roles->findAll();

        $rolesData = array_map(function ($role) {
            return [
                'id' => $role->id,
                'slug' => $role->slug,
                'name' => $role->name,
                'color' => $role->color,
                'icon' => $role->icon,
                'level' => $role->level,
                'is_default' => $role->isDefault,
                'is_active' => $role->isActive,
                'permissions_count' => count($role->permissions),
                'users_count' => $this->roles->countUsersByRole($role->slug),
            ];
        }, $roles);

        $this->render($response, 'roles/index', [
            'title' => 'Roles',
            'currentPage' => 'admin/roles',
            'roles' => $rolesData,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function new(Request $request, Response $response): void
    {
        $this->render($response, 'roles/form', [
            'title' => 'Nuevo Rol',
            'currentPage' => 'admin/roles',
            'role' => null,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function store(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/roles');
            return;
        }

        $name = trim($request->input('name', ''));
        $slug = $this->generateSlug($name);

        if (empty($name)) {
            $response->redirect('/admin/roles/new');
            return;
        }

        if ($this->roles->existsBySlug($slug)) {
            $response->redirect('/admin/roles/new');
            return;
        }

        $role = new Role();
        $role->slug = $slug;
        $role->name = $name;
        $role->color = $request->input('color', '#6366f1');
        $role->icon = $request->input('icon', 'icon-user');
        $role->level = (int) $request->input('level', 0);
        if ($role->level >= $this->auth->currentRoleLevel()) {
            $this->deny($response, false);
            return;
        }
        $role->isDefault = $request->input('is_default') === '1';
        $role->isActive = true;

        $id = $this->roles->create($role);
        $response->redirect('/admin/roles/edit/' . $id);
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $role = $this->roles->findById($id);

        if ($role === null) {
            $this->errorHandler->render($response, 404, 'Rol no encontrado');
            return;
        }

        $this->render($response, 'roles/form', [
            'title' => 'Editar: ' . $role->name,
            'currentPage' => 'admin/roles',
            'role' => $role->toArray(),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function update(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/roles');
            return;
        }

        $id = (int) $request->param('id', 0);
        $role = $this->roles->findById($id);

        if ($role === null) {
            $this->errorHandler->render($response, 404, 'Rol no encontrado');
            return;
        }

        if (!$this->canManageRole($id)) {
            $this->deny($response, false);
            return;
        }

        $name = trim($request->input('name', $role->name));
        $slug = $this->generateSlug($name);

        if ($this->roles->existsBySlug($slug, $id)) {
            $response->redirect('/admin/roles/edit/' . $id);
            return;
        }

        $newLevel = (int) $request->input('level', $role->level);
        if ($newLevel >= $this->auth->currentRoleLevel()) {
            $this->deny($response, false);
            return;
        }

        $this->roles->update($id, [
            'slug' => $slug,
            'name' => $name,
            'color' => $request->input('color', $role->color),
            'icon' => $request->input('icon', $role->icon),
            'level' => $newLevel,
            'is_default' => $request->input('is_default') === '1' ? 1 : 0,
            'is_active' => $request->input('is_active') === '1' ? 1 : 0,
        ]);

        $response->redirect('/admin/roles');
    }

    public function delete(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/roles');
            return;
        }

        $id = (int) $request->param('id', 0);

        if ($this->roles->isDefault($id)) {
            $response->redirect('/admin/roles');
            return;
        }

        if (!$this->canManageRole($id)) {
            $this->deny($response, false);
            return;
        }

        $this->roles->delete($id);
        $response->redirect('/admin/roles');
    }

    public function assigns(Request $request, Response $response): void
    {
        $roleSlug = $request->input('role', '');
        $roles = array_map(fn($r) => $r->toArray(), $this->roles->findAll());

        $users = [];
        if (!empty($roleSlug)) {
            $result = $this->roles->getUsersByRole($roleSlug);
            $users = $result['items'];
        }

        $this->render($response, 'roles/assigns', [
            'title' => 'Asignar Roles',
            'currentPage' => 'admin/roles',
            'roles' => $roles,
            'selected_role' => $roleSlug,
            'users' => $users,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateUserRole(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $userId = (int) $request->input('user_id', 0);
        $roleSlug = $request->input('role', '');

        $role = $this->roles->findBySlug($roleSlug);
        if ($role === null) {
            $response->json(['ok' => false, 'error' => 'Rol inválido'], 422);
            return;
        }

        $member = $this->members->findById($userId);
        if ($member === null) {
            $response->json($this->errorHandler->toArray(404, 'Usuario no encontrado'), 404);
            return;
        }

        if (!$this->canManageUser($userId) || $role->level >= $this->auth->currentRoleLevel()) {
            $this->deny($response, true);
            return;
        }

        $this->members->updateRole($userId, $roleSlug);
        $response->json(['ok' => true, 'role' => $roleSlug]);
    }

    public function savePermissions(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $roleId = (int) $request->input('role_id', 0);
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            $response->json(['ok' => false, 'error' => 'Rol no encontrado'], 404);
            return;
        }

        if (!$this->canManageRole($roleId)) {
            $this->deny($response, true);
            return;
        }

        $permissions = $request->input('permissions', []);
        if (!is_array($permissions)) {
            $permissions = [];
        }

        // A principal cannot grant permissions it does not hold itself.
        $ownPermissions = $this->auth->currentPermissions();
        $permissions = array_values(array_intersect($permissions, $ownPermissions));

        $this->roles->syncPermissions($roleId, $permissions);
        $response->json(['ok' => true, 'permissions' => $permissions]);
    }

    public function getPermissions(Request $request, Response $response): void
    {
        $roleId = (int) $request->input('role_id', 0);
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            $response->json(['ok' => false, 'error' => 'Rol no encontrado'], 404);
            return;
        }

        $response->json(['ok' => true, 'permissions' => $role->permissions]);
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-') ?: 'role-' . time();
    }
}
