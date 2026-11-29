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
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Support\Csrf;
use App\Support\ExtensionBuilder;

/**
 * Crea mods, plugins y páginas desde el panel, y genera sus ZIP.
 */
final class ExtensionBuilderController extends BaseController
{
    private Csrf $csrf;
    private ExtensionBuilder $builder;

    public function __construct(AuthService $auth, Csrf $csrf, ExtensionBuilder $builder)
    {
        parent::__construct($auth);
        $this->csrf = $csrf;
        $this->builder = $builder;
    }

    public function createForm(Request $request, Response $response): void
    {
        $type = (string) $request->query('type', 'mod');
        if (!isset(ExtensionBuilder::TYPES[$type])) {
            $type = 'mod';
        }

        $this->renderCreate($response, $type, [
            'slug' => '',
            'name' => '',
            'description' => '',
            'author' => 'DevBroken',
            'hook' => $type === 'mod' ? 'home.sidebar' : 'admin_sidebar_items',
            'menu' => false,
            'migration' => true,
            'create_zip' => true,
        ]);
    }

    public function store(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $type = (string) $request->input('type', 'mod');
        $values = $this->values($request, $type);

        if (!$this->csrf->validate($token)) {
            $this->renderCreate($response, $values['type'], $values, ['Permiso denegado (token inválido).']);
            return;
        }

        $result = $this->builder->create($values['type'], $values['slug'], $values['name'], [
            'author' => $values['author'],
            'description' => $values['description'],
            'hook' => $values['hook'],
            'menu' => $values['menu'],
            'migration' => $values['migration'],
            'force' => false,
        ]);

        if (!$result['ok']) {
            $this->renderCreate($response, $values['type'], $values, [(string) $result['error']]);
            return;
        }

        $query = ['created' => $values['slug']];
        if ($values['create_zip']) {
            $pack = $this->builder->package($values['type'], $values['slug']);
            if ($pack['ok']) {
                $query['packaged'] = '1';
            } else {
                $query['zip_error'] = (string) $pack['error'];
            }
        }

        $response->redirect('/admin/' . ExtensionBuilder::TYPES[$values['type']] . '?' . http_build_query($query));
    }

    public function package(Request $request, Response $response): void
    {
        $token = (string) $request->input('_token', '');
        $type = (string) $request->param('type', 'mod');
        $slug = (string) $request->param('slug', '');

        if (!isset(ExtensionBuilder::TYPES[$type])) {
            $type = 'mod';
        }

        $query = ['created' => $slug];
        if (!$this->csrf->validate($token)) {
            $query['zip_error'] = 'Permiso denegado (token inválido).';
        } else {
            $result = $this->builder->package($type, $slug);
            if ($result['ok']) {
                $query['packaged'] = '1';
            } else {
                $query['zip_error'] = (string) $result['error'];
            }
        }

        $response->redirect('/admin/' . ExtensionBuilder::TYPES[$type] . '?' . http_build_query($query));
    }

    public function download(Request $request, Response $response): void
    {
        $slug = (string) $request->param('slug', '');
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $slug) !== 1) {
            $response->status(404)->text('');
            return;
        }

        $file = $this->builder->zipPath($slug);
        $real = realpath($file);
        $realDir = realpath(dirname($file));

        if ($real === false || $realDir === false || !is_file($real)
            || !str_starts_with($real, $realDir . DIRECTORY_SEPARATOR)
        ) {
            $response->status(404)->text('');
            return;
        }

        $contents = file_get_contents($real);
        if ($contents === false) {
            $response->status(404)->text('');
            return;
        }

        $response->text($contents)
            ->header('Content-Type', 'application/zip')
            ->header('Content-Disposition', 'attachment; filename="' . $slug . '.zip"')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * @param string[] $errors
     * @param array<string, mixed> $values
     */
    private function renderCreate(Response $response, string $type, array $values, array $errors = []): void
    {
        $this->render($response, 'extensions/create', [
            'title' => 'Crear extensión',
            'currentPage' => 'admin/extensions/create',
            'type' => $type,
            'types' => ExtensionBuilder::TYPES,
            'values' => $values,
            'errors' => $errors,
            'zip_available' => $this->builder->hasZip(),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    /**
     * @return array{type:string,slug:string,name:string,description:string,author:string,hook:string,menu:bool,migration:bool,create_zip:bool}
     */
    private function values(Request $request, string $type): array
    {
        if (!isset(ExtensionBuilder::TYPES[$type])) {
            $type = 'mod';
        }

        return [
            'type' => $type,
            'slug' => (string) $request->input('slug', ''),
            'name' => (string) $request->input('name', ''),
            'description' => (string) $request->input('description', ''),
            'author' => (string) $request->input('author', 'DevBroken'),
            'hook' => (string) $request->input('hook', $type === 'mod' ? 'home.sidebar' : 'admin_sidebar_items'),
            'menu' => $request->input('menu') === '1',
            'migration' => $request->input('migration') === '1',
            'create_zip' => $request->input('create_zip') === '1',
        ];
    }
}
