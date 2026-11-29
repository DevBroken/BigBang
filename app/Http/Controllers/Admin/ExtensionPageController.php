<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Admin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Admin;

use App\Auth\AuthService;
use App\Core\HookManager;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Http\View;
use App\Repository\ExtensionRepository;
use App\Support\Csrf;

/**
 * Página genérica de administración para extensiones instalables.
 *
 * Es el equivalente a la página de opciones de un plugin en WordPress: el core
 * aporta la ruta, el permiso y el layout; la extensión aporta el contenido
 * registrando un callback en `admin_page_{slug}`.
 */
final class ExtensionPageController extends BaseController
{
    public function __construct(
        AuthService $auth,
        private readonly View $view,
        private readonly ExtensionRepository $extensions,
        private readonly Csrf $csrf
    ) {
        parent::__construct($auth);
    }

    public function show(Request $request, Response $response): void
    {
        $slug = (string) $request->param('slug', '');
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $slug) !== 1) {
            $this->notFound($response);
            return;
        }

        $extension = $this->extensions->findBySlug($slug);
        if ($extension === null || !$extension->isActive()) {
            $this->notFound($response);
            return;
        }

        $html = $this->view->render('extensions/manage', [
            'title' => $extension->name,
            'slug' => $slug,
            'currentPage' => 'admin/extensions',
        ]);

        $response->html($html);
    }

    /**
     * Acción genérica de una página de extensión.
     *
     * La extensión registra `admin_page_{slug}_action_{action}`; el callback
     * recibe Request y Response y escribe su propia respuesta JSON.
     */
    public function action(Request $request, Response $response): void
    {
        $slug = (string) $request->param('slug', '');
        $action = (string) $request->input('action', '');
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $slug) !== 1
            || preg_match('/^[a-z0-9_-]+$/', $action) !== 1) {
            $response->status(400)->json(['ok' => false, 'error' => 'Parámetros no válidos']);
            return;
        }

        $extension = $this->extensions->findBySlug($slug);
        if ($extension === null || !$extension->isActive()) {
            $response->status(404)->json(['ok' => false, 'error' => 'Extensión no encontrada']);
            return;
        }

        $token = (string) $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->status(403)->json(['ok' => false, 'error' => 'Token CSRF no válido']);
            return;
        }

        $hook = 'admin_page_' . $slug . '_action_' . $action;
        $output = HookManager::getInstance()->getActionOutput($hook, $request, $response);
        if ($output === '' && $response->getBody() === '') {
            $response->status(404)->json(['ok' => false, 'error' => 'Acción no registrada']);
        }
    }

    private function notFound(Response $response): void
    {
        $response->status(404)->html('<!DOCTYPE html><html lang="es"><title>404</title><body><h1>404</h1></body></html>');
    }
}
