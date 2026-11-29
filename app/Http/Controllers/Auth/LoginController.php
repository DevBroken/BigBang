<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Auth;

use App\Auth\AuthService;
use App\Auth\TwoFactorAuth;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Support\Csrf;

/**
 * Login Controller
 */
final class LoginController extends BaseController
{
    private Csrf $csrf;
    private MemberRepository $members;
    private TwoFactorAuth $twoFactorAuth;

    public function __construct(AuthService $auth, Csrf $csrf, MemberRepository $members, TwoFactorAuth $twoFactorAuth)
    {
        parent::__construct($auth);
        $this->csrf = $csrf;
        $this->members = $members;
        $this->twoFactorAuth = $twoFactorAuth;
    }

    public function showForm(Request $request, Response $response): void
    {
        if ($this->auth->isLoggedIn()) {
            $response->redirect('/');
            return;
        }

        $this->render($response, 'login', [
            'title' => 'Iniciar Sesión',
            'currentPage' => 'login',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function login(Request $request, Response $response): void
    {
        if ($this->auth->isLoggedIn()) {
            $response->redirect('/');
            return;
        }

        // Validate CSRF
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'login', [
                'title' => 'Iniciar Sesión',
                'currentPage' => 'login',
                'errors' => ['Token CSRF inválido. Recarga la página e inténtalo de nuevo.'],
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        // Login (password verification only - session not started yet)
        $result = $this->auth->login(
            $request->input('username', ''),
            $request->input('password', ''),
            (bool) $request->input('remember', false)
        );

        if (!$result['success']) {
            $this->render($response, 'login', [
                'title' => 'Iniciar Sesión',
                'currentPage' => 'login',
                'errors' => $result['errors'],
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        // Check if 2FA is enabled
        $member = $this->members->findWithConfig($result['member']->id);

        if ($member !== null && $member->twoFactorEnabled) {
            // Store user ID in session for 2FA verification (partial auth)
            $this->auth->logout();
            $_SESSION['2fa_pending_user_id'] = $member->id;
            $_SESSION['2fa_pending_remember'] = (bool) $request->input('remember', false);

            $response->redirect('/login/2fa');
            return;
        }

        $response->redirect('/');
    }

    /**
     * Show 2FA verification form
     */
    public function show2FA(Request $request, Response $response): void
    {
        $pendingUserId = $_SESSION['2fa_pending_user_id'] ?? null;
        if ($pendingUserId === null) {
            $response->redirect('/login');
            return;
        }

        $this->render($response, 'login-2fa', [
            'title' => 'Verificación 2FA',
            'currentPage' => 'login',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    /**
     * Verify 2FA code
     */
    public function verify2FA(Request $request, Response $response): void
    {
        $pendingUserId = $_SESSION['2fa_pending_user_id'] ?? null;
        if ($pendingUserId === null) {
            $response->redirect('/login');
            return;
        }

        $throttleSubject = $pendingUserId . '|' . $this->auth->clientIp();
        if ($this->auth->authIsLocked('2fa', $throttleSubject)) {
            $this->render($response, 'login-2fa', [
                'title' => 'Verificación 2FA',
                'errors' => ['Demasiados intentos fallidos. Inténtalo de nuevo en unos minutos.'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'login-2fa', [
                'title' => 'Verificación 2FA',
                'currentPage' => 'login',
                'errors' => ['Token CSRF inválido'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $code = trim($request->input('code', ''));
        $member = $this->members->findWithConfig($pendingUserId);

        if ($member === null || !$member->twoFactorEnabled) {
            unset($_SESSION['2fa_pending_user_id'], $_SESSION['2fa_pending_remember']);
            $response->redirect('/login');
            return;
        }

        $verified = false;

        // Try TOTP code
        if ($this->twoFactorAuth->verify($code, $member->twoFactorSecret)) {
            $verified = true;
        }

        // Try backup code
        if (!$verified && $member->twoFactorBackupCodes !== null) {
            if ($this->twoFactorAuth->verifyBackupCode($code, $member->twoFactorBackupCodes)) {
                $verified = true;
                $newBackupCodes = $this->twoFactorAuth->removeBackupCode($code, $member->twoFactorBackupCodes);
                $this->members->updateConfig($member->id, ['two_factor_backup_codes' => $newBackupCodes]);
            }
        }

        if (!$verified) {
            $this->auth->authRecordFailure('2fa', $throttleSubject);
            $this->render($response, 'login-2fa', [
                'title' => 'Verificación 2FA',
                'currentPage' => 'login',
                'errors' => ['Código incorrecto. Intenta de nuevo.'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        // Complete login - regenerate session and set user
        $this->auth->authClearThrottle('2fa', $throttleSubject);
        $remember = $_SESSION['2fa_pending_remember'] ?? false;
        unset($_SESSION['2fa_pending_user_id'], $_SESSION['2fa_pending_remember']);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $member->id;
        $_SESSION['username'] = $member->username;
        $_SESSION['role'] = $member->role;

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $this->members->updateLastLogin($member->id, $ip);

        // The persistent cookie is created only after the second factor.
        if ($remember) {
            $this->auth->enableRememberMe($member->id);
        }

        $response->redirect('/');
    }

    public function logout(Request $request, Response $response): void
    {
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->status(403)->json(['error' => 'Token CSRF inválido']);
            return;
        }

        $this->auth->logout();
        $response->redirect('/login');
    }
}
