<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Auth;

use App\Database\DatabaseInterface;
use App\Domain\Entities\Member;
use App\Repository\MemberRepository;
use App\Repository\RoleRepository;
use App\Repository\SettingsRepository;
use App\Auth\Session;
use App\Auth\Password;
use App\Http\Cookie;
use App\Support\IP;
use App\Support\Logger;

/**
 * Authentication Service
 */
final class AuthService
{
    private MemberRepository $members;
    private RoleRepository $roles;
    private Password $password;
    private IP $ip;
    private Session $session;
    private DatabaseInterface $db;
    private SettingsRepository $settings;
    private ?Logger $logger;
    private ?LoginThrottle $throttle;

    public function __construct(
        MemberRepository $members,
        RoleRepository $roles,
        Password $password,
        IP $ip,
        Session $session,
        DatabaseInterface $db,
        SettingsRepository $settings,
        ?Logger $logger = null,
        ?LoginThrottle $throttle = null
    ) {
        $this->members = $members;
        $this->roles = $roles;
        $this->password = $password;
        $this->ip = $ip;
        $this->session = $session;
        $this->db = $db;
        $this->settings = $settings;
        $this->logger = $logger;
        $this->throttle = $throttle;
    }

    /**
     * The server-side IP (not a spoofable forwarded header) used for throttling.
     */
    public function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function authIsLocked(string $scope, string $subject): bool
    {
        return $this->throttle?->isLocked($scope, $subject) ?? false;
    }

    public function authRecordFailure(string $scope, string $subject): void
    {
        $this->throttle?->recordFailure($scope, $subject);
    }

    public function authClearThrottle(string $scope, string $subject): void
    {
        $this->throttle?->clear($scope, $subject);
    }

    /**
     * Register a new user
     *
     * @return array{success: bool, errors: string[], member?: Member}
     */
    public function register(array $data): array
    {
        $errors = $this->validateRegistration($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ip = $this->ip->getIP();

        $member = new Member();
        $member->username = trim($data['username']);
        $member->email = strtolower(trim($data['email']));
        $member->password = $this->password->create($data['password']);
        $member->role = 'user';
        $member->rankId = 1;
        $member->registerIp = $this->ip->toBinary($ip);
        $member->registeredAt = time();
        $member->isActive = true;

        $id = $this->members->create($member);
        $member->id = $id;

        $this->logger?->info('User registered', [
            'user_id' => $id,
            'username' => $member->username,
            'email' => $member->email,
            'ip' => $ip,
        ]);

        return ['success' => true, 'errors' => [], 'member' => $member];
    }

    /**
     * Login user
     *
     * @return array{success: bool, errors: string[], member?: Member}
     */
    public function login(string $username, string $password, bool $remember = false): array
    {
        // Accept either the username or the email address.
        $identifier = trim($username);
        $ipKey = $this->clientIp();
        $subject = $identifier . '|' . $ipKey;

        if ($this->authIsLocked('login', $subject) || $this->authIsLocked('ip', $ipKey)) {
            return ['success' => false, 'errors' => ['Demasiados intentos fallidos. Inténtalo de nuevo en unos minutos.']];
        }

        $member = $this->members->findByUsername($identifier);

        if ($member === null && str_contains($identifier, '@')) {
            $member = $this->members->findByEmail($identifier);
        }

        // Generic message: don't reveal whether the account exists.
        $genericError = ['success' => false, 'errors' => ['Email/Contraseña incorrecta']];

        if ($member === null) {
            // Spend the same Argon2/bcrypt time as a real account so response
            // timing does not reveal whether the identifier exists.
            $this->password->verify($password, '$2y$12$ZOLHJ48m7hJpPZgwEMxr8OK2OXp4UesrYRRj7W7qb0qSQQGdaqZGq');
            $this->logger?->warning('Login failed: user not found', [
                'username' => $identifier,
                'ip' => $this->ip->getIP(),
            ]);
            $this->recordLoginFailure($subject, $ipKey);
            return $genericError;
        }

        if (!$member->isActive) {
            $this->logger?->warning('Login failed: account not active', [
                'user_id' => $member->id,
                'username' => $member->username,
                'ip' => $this->ip->getIP(),
            ]);
            $this->recordLoginFailure($subject, $ipKey);
            return $genericError;
        }

        if ($member->isBanned) {
            $this->logger?->warning('Login failed: account banned', [
                'user_id' => $member->id,
                'username' => $member->username,
                'ip' => $this->ip->getIP(),
            ]);
            $this->recordLoginFailure($subject, $ipKey);
            return $genericError;
        }

        if (!$this->password->verify($password, $member->password)) {
            $this->logger?->warning('Login failed: incorrect password', [
                'user_id' => $member->id,
                'username' => $member->username,
                'ip' => $this->ip->getIP(),
            ]);
            $this->recordLoginFailure($subject, $ipKey);
            return $genericError;
        }

        $ip = $this->ip->getIP();
        $this->members->updateLastLogin($member->id, $ip);

        $this->session->regenerate(true);
        $this->session->set('user_id', $member->id);
        $this->session->set('username', $member->username);
        $this->session->set('role', $member->role);

        if ($this->password->needsRehash($member->password)) {
            $this->members->updatePassword($member->id, $this->password->create($password));
        }

        $this->authClearThrottle('login', $subject);
        $this->authClearThrottle('ip', $ipKey);

        if ($remember) {
            $this->createRememberToken($member->id);
        }

        $this->logger?->info('Login successful', [
            'user_id' => $member->id,
            'username' => $member->username,
            'ip' => $ip,
            'remember' => $remember,
        ]);

        return ['success' => true, 'errors' => [], 'member' => $member];
    }

    private function recordLoginFailure(string $subject, string $ipKey): void
    {
        $this->authRecordFailure('login', $subject);
        $this->authRecordFailure('ip', $ipKey);
    }

    /**
     * Logout user
     */
    public function logout(): void
    {
        $userId = $this->session->get('user_id');
        $username = $this->session->get('username');

        $this->removeRememberToken();

        $this->session->remove('user_id');
        $this->session->remove('username');
        $this->session->remove('role');
        $this->session->destroy();

        $this->logger?->info('Logout', [
            'user_id' => $userId,
            'username' => $username,
            'ip' => $this->ip->getIP(),
        ]);
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool
    {
        if ($this->session->has('user_id')) {
            return true;
        }

        return $this->loginWithRememberToken();
    }

    /**
     * Get current user
     */
    public function user(): ?Member
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $userId = $this->session->get('user_id');
        // Con config para que avatar/bio/preferencias estén en el $user global.
        $member = $this->members->findWithConfig((int) $userId);

        // A ban must take effect immediately, not only on the next login.
        if ($member !== null && (!$member->isActive || $member->isBanned)) {
            $this->logout();
            return null;
        }

        return $member;
    }

    /**
     * Get current user ID
     */
    public function userId(): ?int
    {
        if (!$this->isLoggedIn()) {
            return null;
        }
        return (int) $this->session->get('user_id');
    }

    /**
     * Check if current user has permission
     */
    public function hasPermission(string $permission): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $role = $this->roles->findBySlug($user->role);
        if ($role === null) {
            return false;
        }

        return $role->hasPermission($permission);
    }

    /**
     * Level of a role by slug. Unknown roles have no authority.
     */
    public function roleLevel(string $roleSlug): int
    {
        $role = $this->roles->findBySlug($roleSlug);
        return $role === null ? 0 : $role->level;
    }

    /**
     * Level of the currently authenticated user's role.
     */
    public function currentRoleLevel(): int
    {
        $user = $this->user();
        return $user === null ? 0 : $this->roleLevel($user->role);
    }

    /**
     * Whether the current user's role reaches a minimum level.
     */
    public function hasRoleLevel(int $minLevel): bool
    {
        return $this->currentRoleLevel() >= $minLevel;
    }

    /**
     * Permissions granted to the current user's role.
     *
     * @return string[]
     */
    public function currentPermissions(): array
    {
        $user = $this->user();
        if ($user === null) {
            return [];
        }

        $role = $this->roles->findBySlug($user->role);
        return $role === null ? [] : $role->permissions;
    }

    /**
     * Request password reset
     *
     * @return array{success: bool, errors: string[], token?: string}
     */
    public function requestPasswordReset(string $email): array
    {
        $member = $this->members->findByEmail($email);

        if ($member === null) {
            return ['success' => true, 'errors' => []];
        }

        $token = bin2hex(random_bytes(32));
        $expires = time() + 3600;

        // Invalidate previous requests for this user so only one link is live.
        $this->db->delete('password_resets', 'user_id = :uid', ['uid' => $member->id]);

        $this->db->insert('password_resets', [
            'user_id' => $member->id,
            'token' => password_hash($token, PASSWORD_DEFAULT),
            'lookup_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', $expires),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['success' => true, 'errors' => [], 'token' => $token];
    }

    /**
     * Reset password with token
     *
     * @return array{success: bool, errors: string[]}
     */
    public function resetPassword(string $token, string $password): array
    {
        if ($this->authIsLocked('reset', $token)) {
            return ['success' => false, 'errors' => ['Demasiados intentos. Solicita un nuevo enlace.']];
        }

        try {
            $row = $this->db->fetch(
                "SELECT * FROM @password_resets WHERE lookup_hash = :h AND expires_at > NOW() LIMIT 1",
                ['h' => hash('sha256', $token)]
            );
        } catch (\Throwable $e) {
            return ['success' => false, 'errors' => ['Token inválido o expirado']];
        }

        if ($row === null || !password_verify($token, (string) $row['token'])) {
            $this->authRecordFailure('reset', $token);
            return ['success' => false, 'errors' => ['Token inválido o expirado']];
        }

        $this->members->updatePassword((int) $row['user_id'], $this->password->create($password));
        // Remove every pending reset for this user, not just this one.
        $this->db->delete('password_resets', 'user_id = :uid', ['uid' => (int) $row['user_id']]);
        $this->authClearThrottle('reset', $token);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Get Password service
     */
    public function password(): Password
    {
        return $this->password;
    }

    /**
     * Update user activity
     */
    public function updateActivity(): void
    {
        $userId = $this->userId();
        if ($userId !== null) {
            $this->members->updateLastActive($userId);
        }
    }

    private function validateRegistration(array $data): array
    {
        $errors = [];

        $minUsernameLength = (int) $this->settings->get('registration', 'min_username_length');
        $minPasswordLength = (int) $this->settings->get('registration', 'min_password_length');

        if (empty($data['username']) || strlen($data['username']) < $minUsernameLength) {
            $errors[] = 'El nombre de usuario debe tener al menos ' . $minUsernameLength . ' caracteres';
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'] ?? '')) {
            $errors[] = 'El nombre de usuario solo puede contener letras, números y guiones bajos';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El email no es válido';
        }

        if (empty($data['password']) || strlen($data['password']) < $minPasswordLength) {
            $errors[] = 'La contraseña debe tener al menos ' . $minPasswordLength . ' caracteres';
        }

        if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            $errors[] = 'Las contraseñas no coinciden';
        }

        if (!$this->password->isStrong($data['password'] ?? '')) {
            $errors[] = 'La contraseña no es lo suficientemente fuerte';
        }

        if (!empty($data['username']) && $this->members->existsByUsername($data['username'])) {
            $errors[] = 'El nombre de usuario ya está en uso';
        }

        if (!empty($data['email']) && $this->members->existsByEmail($data['email'])) {
            $errors[] = 'El email ya está registrado';
        }

        return $errors;
    }

    /**
     * Create a remember-me cookie after all authentication factors succeeded.
     */
    public function enableRememberMe(int $userId): void
    {
        $this->createRememberToken($userId);
    }

    /**
     * Revoke every persistent login for a user (or the current one).
     */
    public function revokeRememberTokens(?int $userId = null): void
    {
        if ($userId === null) {
            $userId = $this->userId();
        }

        if ($userId !== null) {
            $this->db->delete('remember_tokens', 'user_id = :user_id', ['user_id' => $userId]);
        }

        Cookie::remove('remember_token');
    }

    private function createRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = password_hash($token, PASSWORD_DEFAULT);
        $expires = time() + (30 * 24 * 60 * 60);

        $this->db->insert('remember_tokens', [
            'user_id' => $userId,
            'token' => $hashedToken,
            'expires_at' => date('Y-m-d H:i:s', $expires),
        ]);
        $tokenId = $this->db->lastInsertId();

        Cookie::set(
            'remember_token',
            $tokenId . '|' . $userId . '|' . $token,
            $expires,
            '/',
            '',
            Cookie::isSecure(),
            true,
            'Lax'
        );
    }

    private function loginWithRememberToken(): bool
    {
        $cookieValue = Cookie::get('remember_token');
        if ($cookieValue === null) {
            return false;
        }

        $parts = explode('|', (string) $cookieValue);
        $tokenId = count($parts) === 3 ? (int) $parts[0] : 0;
        $userId = count($parts) === 3 ? (int) $parts[1] : (count($parts) === 2 ? (int) $parts[0] : 0);
        $token = count($parts) === 3 ? $parts[2] : (count($parts) === 2 ? $parts[1] : '');

        if ($userId <= 0 || $token === '') {
            Cookie::remove('remember_token');
            return false;
        }

        // New cookies carry the row ID, so one device cannot invalidate
        // another one. Legacy 2-part cookies fall back to user lookup.
        if ($tokenId > 0) {
            $row = $this->db->fetch(
                "SELECT * FROM @remember_tokens WHERE id = :id AND user_id = :user_id AND expires_at > NOW()",
                ['id' => $tokenId, 'user_id' => $userId]
            );
        } else {
            $row = $this->db->fetch(
                "SELECT * FROM @remember_tokens WHERE user_id = :user_id AND expires_at > NOW() ORDER BY id DESC",
                ['user_id' => $userId]
            );
        }

        if ($row === null || !password_verify($token, (string) $row['token'])) {
            // Only drop this browser's cookie; never delete another device's
            // valid token because a stale/forged cookie was presented.
            Cookie::remove('remember_token');
            return false;
        }

        $member = $this->members->findById((int) $userId);
        if ($member === null || !$member->isActive || $member->isBanned) {
            Cookie::remove('remember_token');
            return false;
        }

        // A remember-me cookie is only a first factor. If the account has 2FA
        // enabled, the cookie must not create a fully authenticated session.
        $config = $this->members->findWithConfig($member->id);
        if ($config !== null && $config->twoFactorEnabled) {
            Cookie::remove('remember_token');
            return false;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', $member->id);
        $this->session->set('username', $member->username);
        $this->session->set('role', $member->role);

        // Rotate only this device's token.
        $this->db->delete('remember_tokens', 'id = :id', ['id' => $row['id']]);
        $this->createRememberToken($member->id);

        return true;
    }

    private function removeRememberToken(): void
    {
        $cookieValue = Cookie::get('remember_token');
        if ($cookieValue === null) {
            return;
        }

        $parts = explode('|', (string) $cookieValue);
        $tokenId = count($parts) === 3 ? (int) $parts[0] : 0;
        $userId = count($parts) === 3 ? (int) $parts[1] : (count($parts) === 2 ? (int) $parts[0] : 0);

        if (count($parts) === 3 && $tokenId > 0) {
            $this->db->delete(
                'remember_tokens',
                'id = :id AND user_id = :user_id',
                ['id' => $tokenId, 'user_id' => $userId]
            );
        } elseif ($userId > 0) {
            // Legacy cookies cannot identify a device: revoke all.
            $this->db->delete('remember_tokens', 'user_id = :user_id', ['user_id' => $userId]);
        }

        Cookie::remove('remember_token');
    }
}
