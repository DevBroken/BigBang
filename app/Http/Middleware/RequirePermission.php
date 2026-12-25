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
use App\Support\ErrorHandler;

/**
 * Require Permission Middleware
 * Checks if user has the required permission via roles system
 */
final class RequirePermission implements Middleware
{
    private AuthService $auth;
    private ErrorHandler $errorHandler;
    private string $requiredPermission;
    private int $minLevel;

    public function __construct(
        AuthService $auth,
        ErrorHandler $errorHandler,
        string $requiredPermission = 'user.view',
        int $minLevel = 0
    ) {
        $this->auth = $auth;
        $this->errorHandler = $errorHandler;
        $this->requiredPermission = $requiredPermission;
        $this->minLevel = $minLevel;
    }

    public function handle(Request $request, Response $response, callable $next): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        // admin.reports también cubre a moderadores/administradores (nivel ≥ 2)
        // aunque la migración que siembra el permiso no se haya ejecutado.
        $allowed = $this->auth->hasPermission($this->requiredPermission)
            || (in_array($this->requiredPermission, ['admin.reports', 'admin.photos'], true) && $this->auth->hasRoleLevel(2));

        if (!$allowed) {
            $this->errorHandler->render($response, 403, 'Permiso denegado');
            return;
        }

        // Some admin areas (users, roles, settings, extensions) must not be
        // reachable by a moderator even though the legacy role seed grants it
        // the generic `admin.access` permission.
        if ($this->minLevel > 0 && !$this->auth->hasRoleLevel($this->minLevel)) {
            $this->errorHandler->render($response, 403, 'Permiso denegado');
            return;
        }

        $next($request, $response);
    }
}
