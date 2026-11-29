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
use App\Repository\CategoryRepository;
use App\Support\Csrf;
use App\Support\ErrorHandler;

/**
 * Admin Category Controller
 */
final class CategoryController extends BaseController
{
    private CategoryRepository $categories;
    private Csrf $csrf;
    private ErrorHandler $errorHandler;

    public function __construct(AuthService $auth, CategoryRepository $categories, Csrf $csrf, ErrorHandler $errorHandler)
    {
        parent::__construct($auth);
        $this->categories = $categories;
        $this->csrf = $csrf;
        $this->errorHandler = $errorHandler;
    }

    public function index(Request $request, Response $response): void
    {
        $categories = $this->categories->findAll();

        $this->render($response, 'categorias/index', [
            'title' => 'Categorías',
            'currentPage' => 'admin/categories',
            'categories' => $categories,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function new(Request $request, Response $response): void
    {
        $this->render($response, 'categorias/form', [
            'title' => 'Nueva Categoría',
            'currentPage' => 'admin/categories',
            'category' => null,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function store(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/categories');
            return;
        }

        $name = trim($request->input('name', ''));
        $slug = $this->generateSlug($name);

        if (empty($name)) {
            $response->redirect('/admin/categories/new');
            return;
        }

        if ($this->categories->existsBySlug($slug)) {
            $response->redirect('/admin/categories/new');
            return;
        }

        $id = $this->categories->create([
            'name' => $name,
            'slug' => $slug,
            'description' => trim($request->input('description', '')),
            'color' => $request->input('color', '#6366f1'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => 1,
        ]);

        $response->redirect('/admin/categories/edit/' . $id);
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $category = $this->categories->findById($id);

        if ($category === null) {
            $this->errorHandler->render($response, 404, 'Categoría no encontrada');
            return;
        }

        $this->render($response, 'categorias/form', [
            'title' => 'Editar: ' . $category['name'],
            'currentPage' => 'admin/categories',
            'category' => $category,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function update(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/categories');
            return;
        }

        $id = (int) $request->param('id', 0);
        $category = $this->categories->findById($id);

        if ($category === null) {
            $this->errorHandler->render($response, 404, 'Categoría no encontrada');
            return;
        }

        $name = trim($request->input('name', $category['name']));
        $slug = $this->generateSlug($name);

        if ($this->categories->existsBySlug($slug, $id)) {
            $response->redirect('/admin/categories');
            return;
        }

        $this->categories->update($id, [
            'name' => $name,
            'slug' => $slug,
            'description' => trim($request->input('description', '')),
            'color' => $request->input('color', '#6366f1'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->input('is_active') === '1' ? 1 : 0,
        ]);

        $response->redirect('/admin/categories');
    }

    public function delete(Request $request, Response $response): void
    {
        $token = $request->input('_token', '');
        if (!$this->csrf->validate($token)) {
            $response->redirect('/admin/categories');
            return;
        }

        $id = (int) $request->param('id', 0);
        $this->categories->delete($id);
        $response->redirect('/admin/categories');
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-') ?: 'category-' . time();
    }
}
