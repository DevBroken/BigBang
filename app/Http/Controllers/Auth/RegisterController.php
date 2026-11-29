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
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Repository\SettingsRepository;
use App\Support\Captcha;
use App\Support\Csrf;

/**
 * Register Controller
 */
final class RegisterController extends BaseController
{
    private Csrf $csrf;
    private MemberRepository $members;
    private SettingsRepository $settings;
    private Captcha $captcha;

    public function __construct(AuthService $auth, Csrf $csrf, MemberRepository $members, SettingsRepository $settings, Captcha $captcha)
    {
        parent::__construct($auth);
        $this->csrf = $csrf;
        $this->members = $members;
        $this->settings = $settings;
        $this->captcha = $captcha;
    }

    public function showForm(Request $request, Response $response): void
    {
        if ($this->auth->isLoggedIn()) {
            $response->redirect('/');
            return;
        }

        $settings = [
            'registration' => [
                'min_username_length' => (int) $this->settings->get('registration', 'min_username_length'),
                'min_password_length' => (int) $this->settings->get('registration', 'min_password_length'),
            ]
        ];

        $this->render($response, 'register', [
            'title' => 'Registro',
            'currentPage' => 'register',
            'csrf' => $this->csrf->generate(),
            'settings' => $settings,
            'captcha_provider' => $this->captcha->getProvider(),
            'captcha_site_key' => $this->captcha->getSiteKey(),
        ]);
    }

    public function register(Request $request, Response $response): void
    {
        if ($this->auth->isLoggedIn()) {
            $response->redirect('/');
            return;
        }

        $settings = [
            'registration' => [
                'min_username_length' => (int) $this->settings->get('registration', 'min_username_length'),
                'min_password_length' => (int) $this->settings->get('registration', 'min_password_length'),
            ]
        ];

        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'register', [
                'title' => 'Registro',
                'currentPage' => 'register',
                'errors' => ['Token CSRF inválido'],
                'old' => $request->all(),
                'settings' => $settings,
                'captcha_provider' => $this->captcha->getProvider(),
                'captcha_site_key' => $this->captcha->getSiteKey(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        // Validate captcha
        $captchaToken = $request->input('captcha_token', '');
        if ($this->captcha->isEnabled() && !$this->captcha->verify($captchaToken)) {
            $this->render($response, 'register', [
                'title' => 'Registro',
                'currentPage' => 'register',
                'errors' => ['Verificación captcha fallida. Intenta de nuevo.'],
                'old' => $request->all(),
                'settings' => $settings,
                'captcha_provider' => $this->captcha->getProvider(),
                'captcha_site_key' => $this->captcha->getSiteKey(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $result = $this->auth->register([
            'username' => $request->input('username', ''),
            'email' => $request->input('email', ''),
            'password' => $request->input('password', ''),
            'password_confirm' => $request->input('password_confirm', ''),
        ]);

        if (!$result['success']) {
            $this->render($response, 'register', [
                'title' => 'Registro',
                'currentPage' => 'register',
                'errors' => $result['errors'],
                'old' => $request->all(),
                'settings' => $settings,
                'captcha_provider' => $this->captcha->getProvider(),
                'captcha_site_key' => $this->captcha->getSiteKey(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $this->auth->login(
            $result['member']->username,
            $request->input('password', '')
        );

        $response->redirect('/');
    }

    public function checkUsername(Request $request, Response $response): void
    {
        $ip = $this->auth->clientIp();
        if ($this->auth->authIsLocked('lookup', $ip)) {
            $response->status(429)->json(['valid' => false, 'message' => 'Demasiadas consultas. Inténtalo más tarde.']);
            return;
        }
        $this->auth->authRecordFailure('lookup', $ip);

        $input = $this->getJsonInput($request);
        $username = trim($input['username'] ?? '');

        if (strlen($username) < 6) {
            $response->json(['valid' => false, 'message' => 'Mínimo 6 caracteres']);
            return;
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $response->json(['valid' => false, 'message' => 'Solo letras, números y guiones bajos']);
            return;
        }

        $exists = $this->members->existsByUsername($username);
        if ($exists) {
            $response->json(['valid' => false, 'message' => 'Este nombre de usuario ya está en uso']);
            return;
        }

        $response->json(['valid' => true, 'message' => 'Nombre de usuario disponible']);
    }

    public function checkEmail(Request $request, Response $response): void
    {
        $ip = $this->auth->clientIp();
        if ($this->auth->authIsLocked('lookup', $ip)) {
            $response->status(429)->json(['valid' => false, 'message' => 'Demasiadas consultas. Inténtalo más tarde.']);
            return;
        }
        $this->auth->authRecordFailure('lookup', $ip);

        $input = $this->getJsonInput($request);
        $email = trim($input['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response->json(['valid' => false, 'message' => 'Email no válido']);
            return;
        }

        $exists = $this->members->existsByEmail($email);
        if ($exists) {
            $response->json(['valid' => false, 'message' => 'Este email ya está registrado']);
            return;
        }

        $response->json(['valid' => true, 'message' => 'Email disponible']);
    }

    private function getJsonInput(Request $request): array
    {
        $contentType = $request->server('Content-Type') ?? $request->server('CONTENT_TYPE') ?? '';
        if (str_contains($contentType, 'application/json')) {
            $body = file_get_contents('php://input');
            $data = json_decode($body, true);
            if (is_array($data)) {
                return $data;
            }
        }
        return $request->all();
    }
}
