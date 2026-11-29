# Crear una Nueva Entidad (Modelo)

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Guía paso a paso para agregar un nuevo modelo al sistema.

## Paso 1: Entity

Crear `app/Domain/Entities/Etiqueta.php`:

```php
<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Entity;

final class Etiqueta extends Entity
{
    public int $id = 0;
    public string $name = '';
    public string $slug = '';
    public int $postsCount = 0;
    public int $createdAt = 0;

    public function getUrl(): string
    {
        return '/etiquetas/' . $this->slug;
    }
}
```

## Paso 2: Repository

Crear `app/Repository/EtiquetaRepository.php`:

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\DatabaseInterface;
use App\Domain\Entities\Etiqueta;

final class EtiquetaRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Etiqueta
    {
        $row = $this->db->fetch(
            "SELECT * FROM @etiquetas WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug): ?Etiqueta
    {
        $row = $this->db->fetch(
            "SELECT * FROM @etiquetas WHERE slug = :slug",
            ['slug' => $slug]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function all(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM @etiquetas ORDER BY name ASC"
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    private function hydrate(array $row): Etiqueta
    {
        $etiqueta = new Etiqueta();
        $etiqueta->id = (int) $row['id'];
        $etiqueta->name = $row['name'];
        $etiqueta->slug = $row['slug'];
        $etiqueta->postsCount = (int) ($row['posts_count'] ?? 0);
        $etiqueta->createdAt = (int) $row['created_at'];
        return $etiqueta;
    }
}
```

## Paso 3: Service

Crear `app/Domain/Services/EtiquetaService.php`:

```php
<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Repository\EtiquetaRepository;

final class EtiquetaService
{
    private EtiquetaRepository $etiquetas;

    public function __construct(EtiquetaRepository $etiquetas)
    {
        $this->etiquetas = $etiquetas;
    }

    public function getById(int $id): ?Etiqueta
    {
        return $this->etiquetas->findById($id);
    }

    public function getBySlug(string $slug): ?Etiqueta
    {
        return $this->etiquetas->findBySlug($slug);
    }

    public function getAll(): array
    {
        return $this->etiquetas->all();
    }
}
```

## Paso 4: Controller

Crear `app/Http/Controllers/Etiqueta/EtiquetaController.php`:

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Etiqueta;

use App\Auth\AuthService;
use App\Domain\Services\EtiquetaService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;

final class EtiquetaController extends BaseController
{
    private EtiquetaService $etiquetaService;

    public function __construct(AuthService $auth, EtiquetaService $etiquetaService)
    {
        parent::__construct($auth);
        $this->etiquetaService = $etiquetaService;
    }

    public function index(Request $request, Response $response): void
    {
        $etiquetas = $this->etiquetaService->getAll();

        $this->render($response, 'etiquetas/index', [
            'title' => 'Etiquetas',
            'currentPage' => 'etiquetas',
            'etiquetas' => $etiquetas,
        ]);
    }

    public function show(Request $request, Response $response): void
    {
        $slug = $request->param('slug');
        $etiqueta = $this->etiquetaService->getBySlug($slug);

        if (!$etiqueta) {
            $response->status(404)->html('errors/404', [
                'title' => 'Etiqueta no encontrada',
            ]);
            return;
        }

        $this->render($response, 'etiquetas/show', [
            'title' => $etiqueta->name,
            'currentPage' => 'etiquetas',
            'etiqueta' => $etiqueta,
        ]);
    }
}
```

## Paso 5: Ruta

Crear `routes/etiquetas/index.php`:

```php
<?php

declare(strict_types=1);

use App\Http\Controllers\Etiqueta\EtiquetaController;

/**
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$router->get('/etiquetas', [EtiquetaController::class, 'index']);
$router->get('/etiquetas/{slug}', [EtiquetaController::class, 'show']);
```

## Paso 6: Templates

Crear `extends/themes/default/templates/etiquetas/index.tpl`:

```smarty
{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container mt-4">
    <h1>Etiquetas</h1>
    <div class="grid grid-3 mt-4">
        {foreach $etiquetas as $etiqueta}
            <a href="{$etiqueta->getUrl()}" class="card card-hover">
                <div class="card-body">
                    <h3 class="card-title">{$etiqueta->name}</h3>
                    <p class="text-secondary">{$etiqueta->postsCount} posts</p>
                </div>
            </a>
        {/foreach}
    </div>
</div>
{/block}
```

## Resumen de archivos

```
app/Domain/Entities/Etiqueta.php
app/Domain/Services/EtiquetaService.php
app/Repository/EtiquetaRepository.php
app/Http/Controllers/Etiqueta/EtiquetaController.php
routes/etiquetas/index.php
extends/themes/default/templates/etiquetas/index.tpl
extends/themes/default/templates/etiquetas/show.tpl
```
