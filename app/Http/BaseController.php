<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http;

use App\Auth\AuthService;
use App\Http\Response;

/**
 * Base Controller
 * Provides common functionality for all controllers
 */
abstract class BaseController
{
    protected AuthService $auth;

    public function __construct(AuthService $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Convert Member entity to array for template
     */
    private function memberToArray($member): array
    {
        return \App\Support\MemberFormatter::toArray($member);
    }

    /**
     * Get common template data (user, theme variables, etc.)
     */
    protected function getCommonData(): array
    {
        $user = $this->auth->user();
        return [
            'user' => $user ? $this->memberToArray($user) : null,
            'isLoggedIn' => $this->auth->isLoggedIn(),
        ];
    }

    /**
     * Render a template with common data
     */
    protected function render(Response $response, string $template, array $data = []): void
    {
        $response->html($template, array_merge($this->getCommonData(), $data));
    }
}