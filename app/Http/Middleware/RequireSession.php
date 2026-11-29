<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Middleware
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Middleware;

use App\Auth\AuthService;
use App\Http\Request;
use App\Http\Response;

/**
 * Require Session Middleware
 * Redirects to login if user is not authenticated
 */
final class RequireSession implements Middleware
{
    private AuthService $auth;

    public function __construct(AuthService $auth)
    {
        $this->auth = $auth;
    }

    public function handle(Request $request, Response $response, callable $next): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $next($request, $response);
    }
}
