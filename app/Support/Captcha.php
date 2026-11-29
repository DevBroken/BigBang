<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

use App\Repository\SettingsRepository;

/**
 * Captcha validation service
 * Supports: recaptcha v3, hcaptcha, turnstile
 */
final class Captcha
{
    private SettingsRepository $settings;

    public function __construct(SettingsRepository $settings)
    {
        $this->settings = $settings;
    }

    public function getProvider(): string
    {
        return $this->settings->get('registration', 'captcha_provider') ?: 'none';
    }

    public function getSiteKey(): string
    {
        return $this->settings->get('registration', 'captcha_site_key') ?: '';
    }

    public function isEnabled(): bool
    {
        return $this->getProvider() !== 'none' && $this->getSiteKey() !== '';
    }

    /**
     * Verify captcha token server-side
     */
    public function verify(string $token, ?string $remoteIp = null): bool
    {
        $provider = $this->getProvider();

        if ($provider === 'none' || empty($token)) {
            return !$this->isEnabled();
        }

        $secretKey = $this->settings->get('registration', 'captcha_secret_key') ?: '';
        if (empty($secretKey)) {
            return false;
        }

        return match ($provider) {
            'recaptcha' => $this->verifyRecaptcha($token, $secretKey, $remoteIp),
            'hcaptcha' => $this->verifyHcaptcha($token, $secretKey, $remoteIp),
            'turnstile' => $this->verifyTurnstile($token, $secretKey, $remoteIp),
            default => false,
        };
    }

    private function verifyRecaptcha(string $token, string $secretKey, ?string $remoteIp): bool
    {
        $params = [
            'secret' => $secretKey,
            'response' => $token,
        ];
        if ($remoteIp) {
            $params['remoteip'] = $remoteIp;
        }

        $data = $this->postVerify('https://www.google.com/recaptcha/api/siteverify', $params);

        // reCAPTCHA v3 only reports "success" for a well-formed token; the
        // actual anti-bot signal is `score` and the bound `action`.
        return $data !== null
            && ($data['success'] ?? false) === true
            && ($data['action'] ?? null) === 'register'
            && (float) ($data['score'] ?? 0) >= 0.5;
    }

    private function verifyHcaptcha(string $token, string $secretKey, ?string $remoteIp): bool
    {
        $params = [
            'secret' => $secretKey,
            'response' => $token,
        ];
        if ($remoteIp) {
            $params['remoteip'] = $remoteIp;
        }

        $data = $this->postVerify('https://hcaptcha.com/siteverify', $params);
        return $data !== null && ($data['success'] ?? false) === true;
    }

    private function verifyTurnstile(string $token, string $secretKey, ?string $remoteIp): bool
    {
        $params = [
            'secret' => $secretKey,
            'response' => $token,
        ];
        if ($remoteIp) {
            $params['remoteip'] = $remoteIp;
        }

        $data = $this->postVerify('https://challenges.cloudflare.com/turnstile/v0/siteverify', $params);
        return $data !== null && ($data['success'] ?? false) === true;
    }

    private function postVerify(string $url, array $params): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        // curl_close() deprecated in PHP 8.5+, handle released automatically

        if ($httpCode !== 200 || $response === false) {
            return null;
        }

        $data = json_decode($response, true);
        return is_array($data) ? $data : null;
    }
}
