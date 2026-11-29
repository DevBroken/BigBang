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
use App\Support\Csrf;
use App\Support\Mailer;

/**
 * Forgot Password Controller
 */
final class ForgotPasswordController extends BaseController
{
    private Csrf $csrf;
    private Mailer $mailer;

    public function __construct(AuthService $auth, Csrf $csrf, Mailer $mailer)
    {
        parent::__construct($auth);
        $this->csrf = $csrf;
        $this->mailer = $mailer;
    }

    public function showForm(Request $request, Response $response): void
    {
        $this->render($response, 'forgot-password', [
            'title' => 'Recuperar Contraseña',
            'currentPage' => 'forgot-password',
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function sendResetLink(Request $request, Response $response): void
    {
        // Validate CSRF
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'forgot-password', [
                'title' => 'Recuperar Contraseña',
                'currentPage' => 'forgot-password',
                'errors' => ['Token CSRF inválido. Recarga la página e inténtalo de nuevo.'],
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $email = $request->input('email', '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->render($response, 'forgot-password', [
                'title' => 'Recuperar Contraseña',
                'currentPage' => 'forgot-password',
                'errors' => ['El email no es válido'],
                'old' => $request->all(),
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $result = $this->auth->requestPasswordReset($email);

        if (!empty($result['token'])) {
            $baseUrl = rtrim((string) ($_ENV['APP_URL'] ?? ''), '/');
            $link = $baseUrl . '/reset-password?token=' . urlencode($result['token']);
            $body = '<p>Hola,</p>'
                . '<p>Recibimos una solicitud para restablecer tu contraseña en BigBang.</p>'
                . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Restablecer contraseña</a></p>'
                . '<p>Si no fuiste vos, ignorá este mensaje. El enlace vence en 1 hora.</p>';
            $this->mailer->send($email, $email, 'Restablece tu contraseña de BigBang', $body);
        }

        // Always show success message (security)
        $this->render($response, 'forgot-password-sent', [
            'title' => 'Email Enviado',
            'currentPage' => 'forgot-password',
        ]);
    }

    public function showResetForm(Request $request, Response $response): void
    {
        $token = $request->input('token', '');

        if (empty($token)) {
            $response->redirect('/forgot-password');
            return;
        }

        $this->render($response, 'reset-password', [
            'title' => 'Restablecer Contraseña',
            'currentPage' => 'reset-password',
            'token' => $token,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function resetPassword(Request $request, Response $response): void
    {
        // Validate CSRF
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $this->render($response, 'reset-password', [
                'title' => 'Restablecer Contraseña',
                'currentPage' => 'reset-password',
                'token' => $request->input('token', ''),
                'errors' => ['Token CSRF inválido. Recarga la página e inténtalo de nuevo.'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $resetToken = $request->input('token', '');
        $password = $request->input('password', '');
        $passwordConfirm = $request->input('password_confirm', '');

        if (empty($resetToken)) {
            $response->redirect('/forgot-password');
            return;
        }

        if (empty($password) || strlen($password) < 8) {
            $this->render($response, 'reset-password', [
                'title' => 'Restablecer Contraseña',
                'currentPage' => 'reset-password',
                'token' => $resetToken,
                'errors' => ['La contraseña debe tener al menos 8 caracteres'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        if ($password !== $passwordConfirm) {
            $this->render($response, 'reset-password', [
                'title' => 'Restablecer Contraseña',
                'currentPage' => 'reset-password',
                'token' => $resetToken,
                'errors' => ['Las contraseñas no coinciden'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $result = $this->auth->resetPassword($resetToken, $password);

        if (!$result['success']) {
            $this->render($response, 'reset-password', [
                'title' => 'Restablecer Contraseña',
                'currentPage' => 'reset-password',
                'token' => $resetToken,
                'errors' => $result['errors'],
                'csrf' => $this->csrf->generate(),
            ]);
            return;
        }

        $this->render($response, 'reset-password-success', [
            'title' => 'Contraseña Restablecida',
            'currentPage' => 'reset-password',
        ]);
    }
}
