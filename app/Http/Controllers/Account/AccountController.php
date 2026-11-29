<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Account
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Account;

use App\Auth\AuthService;
use App\Domain\Services\MediaService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;
use App\Support\MemberFormatter;

/**
 * Account Controller - User account settings
 */
final class AccountController extends BaseController
{
    private MemberRepository $members;
    private MediaService $media;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(
        AuthService $auth,
        MemberRepository $members,
        MediaService $media,
        Csrf $csrf,
        ErrorHandler $errorHandler
    ) {
        parent::__construct($auth);
        $this->members = $members;
        $this->media = $media;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    public function showSettings(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $config = $this->members->getConfig($user->id);

        $this->render($response, 'cuenta/settings', [
            'title' => 'Configuración de cuenta',
            'user' => MemberFormatter::toArray($user),
            'config' => $config,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function showProfileInfo(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        $this->render($response, 'cuenta/info', [
            'title' => 'Editar información',
            'user' => MemberFormatter::toArray($member),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function showPassword(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $this->render($response, 'cuenta/password', [
            'title' => 'Cambiar contraseña',
            'user' => MemberFormatter::toArray($user),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function showUsername(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $this->render($response, 'cuenta/nick', [
            'title' => 'Cambiar nombre de usuario',
            'user' => MemberFormatter::toArray($user),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function showMedia(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $config = $this->members->getConfig($user->id);

        $this->render($response, 'cuenta/avatar', [
            'title' => 'Avatar y portada',
            'user' => MemberFormatter::toArray($user),
            'config' => $config,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateInfo(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'cuenta/info', [
                'title' => 'Editar información',
                'user' => MemberFormatter::toArray($user),
                'errors' => ['Token CSRF inválido'],
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $errors = $this->validateInfo($request);

        if (!empty($errors)) {
            $this->render($response, 'cuenta/info', [
                'title' => 'Editar información',
                'user' => MemberFormatter::toArray($user),
                'errors' => $errors,
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $data = [
            'bio' => substr(trim($request->input('bio', '')), 0, 500),
            'website' => filter_var($request->input('website', ''), FILTER_VALIDATE_URL) ?: '',
            'location' => substr(trim($request->input('location', '')), 0, 100),
            'gender' => in_array($request->input('gender', 'none'), ['none', 'male', 'female', 'other'], true)
                ? $request->input('gender') : 'none',
            'country_code' => strtoupper(substr(trim($request->input('country_code', 'XX')), 0, 2)),
            'signature' => substr(trim($request->input('signature', '')), 0, 300),
        ];

        $birthdate = $request->input('birthdate', '');
        if (!empty($birthdate) && $this->isValidDate($birthdate)) {
            $data['birthdate'] = $birthdate;
        }

        $socialLinks = [];
        $allowedSocials = ['facebook', 'twitter', 'instagram', 'youtube', 'twitch'];
        foreach ($allowedSocials as $social) {
            $url = trim($request->input("social_{$social}", ''));
            if (!empty($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                $socialLinks[$social] = $url;
            }
        }
        $data['social_links'] = $socialLinks;

        $this->members->updateConfig($user->id, $data);

        $this->render($response, 'cuenta/info', [
            'title' => 'Editar información',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'success' => 'Información actualizada correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updatePassword(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'cuenta/password', [
                'title' => 'Cambiar contraseña',
                'user' => MemberFormatter::toArray($user),
                'errors' => ['Token CSRF inválido'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $currentPassword = $request->input('current_password', '');
        $newPassword = $request->input('new_password', '');
        $confirmPassword = $request->input('new_password_confirm', '');

        $errors = [];

        if (empty($currentPassword) || !$this->auth->password()->verify($currentPassword, $user->password)) {
            $errors[] = 'La contraseña actual es incorrecta';
        }

        if (strlen($newPassword) < 8) {
            $errors[] = 'La nueva contraseña debe tener al menos 8 caracteres';
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Las contraseñas no coinciden';
        }

        if (!$this->auth->password()->isStrong($newPassword)) {
            $errors[] = 'La contraseña no es lo suficientemente fuerte';
        }

        if (!empty($errors)) {
            $this->render($response, 'cuenta/password', [
                'title' => 'Cambiar contraseña',
                'user' => MemberFormatter::toArray($user),
                'errors' => $errors,
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $this->members->updatePassword($user->id, $this->auth->password()->create($newPassword));

        $this->render($response, 'cuenta/password', [
            'title' => 'Cambiar contraseña',
            'user' => MemberFormatter::toArray($user),
            'success' => 'Contraseña actualizada correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateUsername(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'cuenta/nick', [
                'title' => 'Cambiar nombre de usuario',
                'user' => MemberFormatter::toArray($user),
                'errors' => ['Token CSRF inválido'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $newUsername = trim($request->input('username', ''));
        $errors = [];

        if (strlen($newUsername) < 3) {
            $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres';
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $newUsername)) {
            $errors[] = 'Solo se permiten letras, números y guiones bajos';
        }

        if ($newUsername !== $user->username && $this->members->existsByUsername($newUsername, $user->id)) {
            $errors[] = 'El nombre de usuario ya está en uso';
        }

        if (!empty($errors)) {
            $this->render($response, 'cuenta/nick', [
                'title' => 'Cambiar nombre de usuario',
                'user' => MemberFormatter::toArray($user),
                'errors' => $errors,
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        if ($newUsername !== $user->username) {
            $this->members->updateUsername($user->id, $newUsername);
        }

        $this->render($response, 'cuenta/nick', [
            'title' => 'Cambiar nombre de usuario',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'success' => 'Nombre de usuario actualizado correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function uploadAvatar(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $file = $request->file('avatar');

        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $response->json($this->errorHandler->toArray(400, 'No se seleccionó ningún archivo'), 400);
            return;
        }

        try {
            $oldAvatar = $this->members->getConfig($user->id)['avatar'] ?? '';
            if (!empty($oldAvatar)) {
                $this->media->deleteOldMedia(BASE_PATH . '/storage/uploads/avatars/' . $oldAvatar);
            }

            $filename = $this->media->uploadAvatar($file, $user->id);
            $this->members->updateAvatar($user->id, $filename);

            $response->json([
                'success' => true,
                'avatar_url' => "/uploads/avatars/{$filename}-120.webp",
                'avatar_fallback' => "/uploads/avatars/{$filename}-120.png",
            ]);
        } catch (\Exception $e) {
            $response->json($this->errorHandler->toArray(400, $e->getMessage()), 400);
        }
    }

    public function uploadCover(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json($this->errorHandler->toArray(403, 'Permiso denegado'), 403);
            return;
        }

        $file = $request->file('cover');

        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $response->json($this->errorHandler->toArray(400, 'No se seleccionó ningún archivo'), 400);
            return;
        }

        try {
            $oldCover = $this->members->getConfig($user->id)['cover'] ?? '';
            if (!empty($oldCover)) {
                $this->media->deleteOldMedia(BASE_PATH . '/storage/uploads/covers/' . $oldCover);
            }

            $filename = $this->media->uploadCover($file, $user->id);
            $this->members->updateCover($user->id, $filename);

            $response->json([
                'success' => true,
                'cover_url' => "/uploads/covers/{$filename}.webp",
                'cover_fallback' => "/uploads/covers/{$filename}.png",
            ]);
        } catch (\Exception $e) {
            $response->json($this->errorHandler->toArray(400, $e->getMessage()), 400);
        }
    }

    private function validateInfo(Request $request): array
    {
        $errors = [];

        $website = trim($request->input('website', ''));
        if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
            $errors[] = 'El sitio web no es una URL válida';
        }

        $gender = $request->input('gender', 'none');
        if (!in_array($gender, ['none', 'male', 'female', 'other'], true)) {
            $errors[] = 'Género no válido';
        }

        $signature = trim($request->input('signature', ''));
        if (mb_strlen($signature) > 300) {
            $errors[] = 'La firma no puede superar los 300 caracteres';
        }

        return $errors;
    }

    private function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
