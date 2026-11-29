# Rutas y Controllers en BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Definir rutas

Las rutas se definen usando la instancia de `Router` que está disponible en los archivos de ruta:

```php
// GET
$router->get('/ruta', [Controller::class, 'metodo']);

// POST
$router->post('/ruta', [Controller::class, 'metodo']);

// PUT
$router->put('/ruta/{id}', [Controller::class, 'metodo']);

// DELETE
$router->delete('/ruta/{id}', [Controller::class, 'metodo']);

// Closure
$router->get('/ruta', function ($request, $response) {
    $response->html('template', ['key' => 'value']);
});
```

## Parámetros en rutas

```php
// Parámetro de ruta
$router->get('/posts/{slug}', function ($request, $response) {
    $slug = $request->param('slug');
    // ...
});

// Múltiples parámetros
$router->get('/users/{userId}/posts/{postId}', function ($request, $response) {
    $userId = $request->param('userId');
    $postId = $request->param('postId');
    // ...
});
```

## Middleware

```php
$requireSession = $container->get(RequireSession::class);

// Aplicar middleware a una ruta
$router->get('/ruta-protegida', [Controller::class, 'metodo']);
$router->middleware('GET', '/ruta-protegida', $requireSession);

// O encadenar
$router->middleware('GET,POST', '/ruta', $requireSession);
```

## Crear un Controller

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Auth\AuthService;

final class MiController extends BaseController
{
    public function __construct(AuthService $auth)
    {
        parent::__construct($auth);
    }

    public function index(Request $request, Response $response): void
    {
        $this->render($response, 'mi-template', [
            'title' => 'Mi Página',
            'currentPage' => 'mi-pagina',
        ]);
    }

    public function show(Request $request, Response $response): void
    {
        $slug = $request->param('slug');

        $this->render($response, 'mi-template-show', [
            'title' => 'Detalle',
            'currentPage' => 'mi-pagina',
            'slug' => $slug,
        ]);
    }
}
```

## Métodos de Request

```php
// Obtener parámetro de ruta
$slug = $request->param('slug');

// Obtener query string (?key=value)
$page = $request->input('page', 1);

// Obtener dato del body (POST)
$name = $request->input('name');

// Todos los inputs
$all = $request->all();
```

## Métodos de Response

```php
// Renderizar template
$response->html('template-name', ['key' => 'value']);

// JSON
$response->json(['status' => 'ok']);

// Redirect
$response->redirect('/otra-pagina');

// Con status code
$response->status(404)->html('errors/404', [
    'title' => 'No encontrado',
]);
```
