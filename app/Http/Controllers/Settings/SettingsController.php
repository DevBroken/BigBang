<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Settings
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Settings;

use App\Auth\AuthService;
use App\Auth\TwoFactorAuth;
use App\Domain\Services\MediaService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Support\Csrf;
use App\Support\MemberFormatter;

/**
 * Settings Controller - User account settings (/settings/*)
 */
final class SettingsController extends BaseController
{
    private MemberRepository $members;
    private MediaService $media;
    private Csrf $csrf;
    private TwoFactorAuth $twoFactorAuth;

    public function __construct(
        AuthService $auth,
        MemberRepository $members,
        MediaService $media,
        Csrf $csrf,
        TwoFactorAuth $twoFactorAuth
    ) {
        parent::__construct($auth);
        $this->members = $members;
        $this->media = $media;
        $this->csrf = $csrf;
        $this->twoFactorAuth = $twoFactorAuth;
    }

    protected function getCommonData(): array
    {
        return array_merge(parent::getCommonData(), [
            'currentPage' => 'settings',
        ]);
    }

    // ─── Profile ───────────────────────────────────────────

    public function showProfile(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        $this->render($response, 'settings/profile', [
            'title' => 'Perfil - Configuración',
            'user' => MemberFormatter::toArray($member),
            'active' => 'profile',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateProfile(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/settings');
            return;
        }

        $errors = $this->validateInfo($request);

        $socialLinks = $this->extractSocialLinks($request);

        if (!empty($errors)) {
            $userArr = MemberFormatter::toArray($this->members->findWithConfig($user->id));
            $userArr['socialLinks'] = $socialLinks;

            $this->render($response, 'settings/profile', [
                'title' => 'Perfil - Configuración',
                'user' => $userArr,
                'active' => 'profile',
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

        $data['social_links'] = $socialLinks;

        $this->members->updateConfig($user->id, $data);

        $this->render($response, 'settings/profile', [
            'title' => 'Perfil - Configuración',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'active' => 'profile',
            'success' => 'Perfil actualizado correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── Email ─────────────────────────────────────────────

    public function updateEmail(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/settings');
            return;
        }

        $newEmail = strtolower(trim($request->input('email', '')));
        $currentPassword = $request->input('current_password', '');

        $errors = [];

        if (empty($newEmail) || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El email no es válido';
        }

        if ($newEmail !== $user->email && $this->members->existsByEmail($newEmail, $user->id)) {
            $errors[] = 'El email ya está registrado';
        }

        if (empty($currentPassword) || !$this->auth->password()->verify($currentPassword, $user->password)) {
            $errors[] = 'La contraseña actual es incorrecta';
        }

        if (!empty($errors)) {
            $this->render($response, 'settings/profile', [
                'title' => 'Perfil - Configuración',
                'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
                'active' => 'profile',
                'errors' => $errors,
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        if ($newEmail !== $user->email) {
            $this->db()->update('members', ['email' => $newEmail], 'id = :id', ['id' => $user->id]);
        }

        $this->render($response, 'settings/profile', [
            'title' => 'Perfil - Configuración',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'active' => 'profile',
            'success' => 'Email actualizado correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── Username ──────────────────────────────────────────

    public function updateUsername(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/settings');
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
            $this->render($response, 'settings/profile', [
                'title' => 'Perfil - Configuración',
                'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
                'active' => 'profile',
                'errors' => $errors,
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        if ($newUsername !== $user->username) {
            $this->members->updateUsername($user->id, $newUsername);
        }

        $this->render($response, 'settings/profile', [
            'title' => 'Perfil - Configuración',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'active' => 'profile',
            'success' => 'Nombre de usuario actualizado correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── Security ──────────────────────────────────────────

    public function showSecurity(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        $this->render($response, 'settings/security', [
            'title' => 'Seguridad - Configuración',
            'user' => MemberFormatter::toArray($member),
            'active' => 'security',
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
            $response->redirect('/settings/security');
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
            $this->render($response, 'settings/security', [
                'title' => 'Seguridad - Configuración',
                'user' => MemberFormatter::toArray($user),
                'active' => 'security',
                'errors' => $errors,
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $this->members->updatePassword($user->id, $this->auth->password()->create($newPassword));

        $this->render($response, 'settings/security', [
            'title' => 'Seguridad - Configuración',
            'user' => MemberFormatter::toArray($user),
            'active' => 'security',
            'success' => 'Contraseña actualizada correctamente',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── 2FA ───────────────────────────────────────────────

    private function validateCsrfJson(Request $request, Response $response): bool
    {
        if ($this->csrf->validate((string) $request->input('_token', ''))) {
            return true;
        }
        $response->status(403)->json(['error' => 'Token CSRF inválido']);
        return false;
    }

    public function enable2FA(Request $request, Response $response): void
    {
        if (!$this->validateCsrfJson($request, $response)) {
            return;
        }

        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $secret = $this->twoFactorAuth->generateSecret();
        $qrUrl = $this->twoFactorAuth->getQrCodeUrl($secret, $user->email);
        $backupCodes = $this->twoFactorAuth->generateBackupCodes();

        // Store temporarily in session until verified
        $_SESSION['2fa_pending_secret'] = $secret;
        $_SESSION['2fa_pending_backup_codes'] = $backupCodes;

        $response->json([
            'secret' => $secret,
            'qr_url' => $qrUrl,
            'backup_codes' => $backupCodes,
        ]);
    }

    public function verify2FA(Request $request, Response $response): void
    {
        if (!$this->validateCsrfJson($request, $response)) {
            return;
        }

        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $code = trim($request->input('code', ''));
        $secret = $_SESSION['2fa_pending_secret'] ?? null;

        if ($secret === null) {
            $response->json(['error' => 'Sesión expirada. Intenta de nuevo.'], 400);
            return;
        }

        if (!$this->twoFactorAuth->verify($code, $secret)) {
            $response->json(['error' => 'Código incorrecto. Verifica tu app de autenticación.'], 400);
            return;
        }

        // Save to database
        $backupCodes = $_SESSION['2fa_pending_backup_codes'] ?? [];
        $this->members->updateConfig($user->id, [
            'two_factor_enabled' => 1,
            'two_factor_secret' => $secret,
            'two_factor_backup_codes' => $this->twoFactorAuth->hashBackupCodes($backupCodes),
        ]);

        unset($_SESSION['2fa_pending_secret'], $_SESSION['2fa_pending_backup_codes']);

        // Any remember-me cookie issued before 2FA was enabled would otherwise
        // bypass the new second factor on the next request.
        $this->auth->revokeRememberTokens($user->id);

        $response->json([
            'success' => true,
            'message' => 'Autenticación de dos factores activada correctamente',
        ]);
    }

    public function disable2FA(Request $request, Response $response): void
    {
        if (!$this->validateCsrfJson($request, $response)) {
            return;
        }

        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $password = $request->input('password', '');
        $code = trim($request->input('code', ''));

        if (empty($password) || !$this->auth->password()->verify($password, $user->password)) {
            $response->json(['error' => 'La contraseña es incorrecta'], 400);
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        if (!empty($code)) {
            if (!$this->twoFactorAuth->verify($code, $member->twoFactorSecret)) {
                // Try backup code
                if ($member->twoFactorBackupCodes !== null) {
                    if (!$this->twoFactorAuth->verifyBackupCode($code, $member->twoFactorBackupCodes)) {
                        $response->json(['error' => 'Código incorrecto'], 400);
                        return;
                    }
                    $newBackupCodes = $this->twoFactorAuth->removeBackupCode($code, $member->twoFactorBackupCodes);
                    $this->members->updateConfig($user->id, ['two_factor_backup_codes' => $newBackupCodes]);
                } else {
                    $response->json(['error' => 'Código incorrecto'], 400);
                    return;
                }
            }
        } else {
            $response->json(['error' => 'Ingresa un código de verificación o respaldo'], 400);
            return;
        }

        $this->members->updateConfig($user->id, [
            'two_factor_enabled' => 0,
            'two_factor_secret' => null,
            'two_factor_backup_codes' => null,
        ]);

        $response->json([
            'success' => true,
            'message' => 'Autenticación de dos factores desactivada',
        ]);
    }

    // ─── Privacy ───────────────────────────────────────────

    public function showPrivacy(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        $this->render($response, 'settings/privacy', [
            'title' => 'Privacidad - Configuración',
            'user' => MemberFormatter::toArray($member),
            'active' => 'privacy',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updatePrivacy(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/settings/privacy');
            return;
        }

        $privacyProfile = in_array($request->input('privacy_profile', 'public'), ['public', 'followers', 'private'], true)
            ? $request->input('privacy_profile') : 'public';
        $privacyPosts = in_array($request->input('privacy_posts', 'public'), ['public', 'followers', 'private'], true)
            ? $request->input('privacy_posts') : 'public';
        $privacyComments = in_array($request->input('privacy_comments', 'public'), ['public', 'followers', 'private'], true)
            ? $request->input('privacy_comments') : 'public';
        $privacyMessages = in_array($request->input('privacy_messages', 'everyone'), ['everyone', 'followers', 'nobody'], true)
            ? $request->input('privacy_messages') : 'everyone';
        $privacyWall = in_array($request->input('privacy_wall', 'everyone'), ['everyone', 'followers', 'following', 'nobody'], true)
            ? $request->input('privacy_wall') : 'everyone';

        $this->members->updateConfig($user->id, [
            'privacy_profile' => $privacyProfile,
            'privacy_posts' => $privacyPosts,
            'privacy_comments' => $privacyComments,
            'privacy_messages' => $privacyMessages,
            'privacy_wall' => $privacyWall,
        ]);

        $this->render($response, 'settings/privacy', [
            'title' => 'Privacidad - Configuración',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'active' => 'privacy',
            'success' => 'Configuración de privacidad actualizada',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── Notifications ─────────────────────────────────────

    public function showNotifications(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $member = $this->members->findWithConfig($user->id);

        $this->render($response, 'settings/notifications', [
            'title' => 'Notificaciones - Configuración',
            'user' => MemberFormatter::toArray($member),
            'active' => 'notifications',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateNotifications(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/settings/notifications');
            return;
        }

        $prefs = [
            'mentions' => (bool) $request->input('notif_mentions', false),
            'comments' => (bool) $request->input('notif_comments', false),
            'follows' => (bool) $request->input('notif_follows', false),
            'likes' => (bool) $request->input('notif_likes', false),
            'messages' => (bool) $request->input('notif_messages', false),
            'email_mentions' => (bool) $request->input('notif_email_mentions', false),
            'email_comments' => (bool) $request->input('notif_email_comments', false),
            'email_follows' => (bool) $request->input('notif_email_follows', false),
        ];

        $this->members->updateConfig($user->id, [
            'notification_prefs' => json_encode($prefs),
        ]);

        $this->render($response, 'settings/notifications', [
            'title' => 'Notificaciones - Configuración',
            'user' => MemberFormatter::toArray($this->members->findWithConfig($user->id)),
            'active' => 'notifications',
            'success' => 'Preferencias de notificación actualizadas',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    // ─── Appearance ────────────────────────────────────────

    public function showAppearance(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->redirect('/login');
            return;
        }

        $config = $this->members->getConfig($user->id);

        $this->render($response, 'settings/appearance', [
            'title' => 'Apariencia - Configuración',
            'user' => MemberFormatter::toArray($user),
            'config' => $config,
            'active' => 'appearance',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateTheme(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $theme = $request->input('theme', 'dark');
        if (!in_array($theme, ['dark', 'light'], true)) {
            $theme = 'dark';
        }

        $this->members->updateConfig($user->id, [
            'theme_preference' => $theme,
        ]);

        $response->json(['success' => true, 'theme' => $theme]);
    }

    public function uploadAvatar(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json(['error' => 'Token CSRF inválido'], 403);
            return;
        }

        $file = $request->file('avatar');
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $response->json(['error' => 'No se seleccionó ningún archivo'], 400);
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
            $response->json(['error' => $e->getMessage()], 400);
        }
    }

    public function uploadCover(Request $request, Response $response): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $response->json(['error' => 'No autenticado'], 401);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->json(['error' => 'Token CSRF inválido'], 403);
            return;
        }

        $file = $request->file('cover');
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $response->json(['error' => 'No se seleccionó ningún archivo'], 400);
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
            $response->json(['error' => $e->getMessage()], 400);
        }
    }

    // ─── Helpers ───────────────────────────────────────────

    private function db(): \App\Database\DatabaseInterface
    {
        // Access DB through member repository's underlying connection
        return $this->members->getDb();
    }

    /**
     * Extract and normalize dynamic social links submitted as parallel arrays
     * (social_network[] / social_url[]). Network names are slugified to
     * lowercase [a-z0-9_-] and capped at 30 characters.
     *
     * @return array<string, string> map of slug => url, max 20 entries
     */
    private function extractSocialLinks(Request $request): array
    {
        $networks = (array) $request->input('social_network', []);
        $urls = (array) $request->input('social_url', []);

        $links = [];

        foreach ($networks as $index => $network) {
            $key = strtolower(trim((string) $network));
            $key = substr((string) preg_replace('/[^a-z0-9_-]/', '', $key), 0, 30);

            $url = trim((string) ($urls[$index] ?? ''));

            if ($key === '' || $url === '') {
                continue;
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $links[$key] = $url;

            if (count($links) >= 20) {
                break;
            }
        }

        return $links;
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
