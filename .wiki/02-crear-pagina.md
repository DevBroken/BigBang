# Crear una Página en BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Las páginas se auto-descubren desde `extends/pages/*/route/index.php`. No necesitas modificar `routes/web.php`.

## Estructura de carpetas

```
extends/pages/mi-pagina/
├── route/
│   └── index.php         # Definición de rutas
└── templates/
    └── index.tpl         # Template Smarty
```

## Paso 1: Crear la carpeta

```bash
mkdir -p extends/pages/mi-pagina/route
mkdir -p extends/pages/mi-pagina/templates
```

## Paso 2: Crear la ruta (`route/index.php`)

```php
<?php

declare(strict_types=1);

/**
 * Page: mi-pagina
 *
 * Auto-discovered by RouteLoader from extends/pages/mi-pagina/route/index.php
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

// Ruta simple con closure
$router->get('/mi-pagina', function ($request, $response) {
    $response->html('index', [
        'title' => 'Mi Página',
        'currentPage' => 'mi-pagina',
    ]);
});

// Ruta con parámetros
$router->get('/mi-pagina/{slug}', function ($request, $response) {
    $slug = $request->param('slug');

    $response->html('show', [
        'title' => 'Detalle: ' . $slug,
        'currentPage' => 'mi-pagina',
        'slug' => $slug,
    ]);
});
```

## Paso 3: Crear el template (`templates/index.tpl`)

```smarty
{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container mt-4">
    <h1>Mi Página</h1>
    <p>Contenido de la página aquí.</p>
</div>
{/block}
```

> **Importante:** el `currentPage` de la ruta debe ser el mismo nombre que la carpeta de la página
> (en el ejemplo, `mi-pagina`). Así los templates de la página quedan aislados y no chocan con
> los de otra página que tenga un `index.tpl`.

## Paso 4: Verificar

Visita `http://bigbang.test/mi-pagina` — la página debería funcionar automáticamente.

## Instalar una página ya hecha (desde el panel)

Las páginas también se instalan como ZIP desde `/admin/pages` → **Instalar Página**:

![Panel de instalación de páginas](assets/images/instalar_pagina.png)

Hay dos formas de instalarlas:

| Forma | Cómo funciona |
|-------|---------------|
| **Desde archivo ZIP** | El ZIP debe traer una carpeta raíz con `page.json` y la estructura de la página (`route/`, `templates/`) |
| **Desde repositorio local** | Se indica el `slug` de una carpeta que ya está en `extends/pages/` |

Antes de escribir nada en el disco, el paquete pasa por el escáner de seguridad
(`ExtensionScanner`). Si encuentra operaciones destructivas (`DROP`, `TRUNCATE`) o
escalada de privilegios (`UPDATE @members SET role/rank_id`), **la instalación se
bloquea** y se muestran los hallazgos. Ver
[Auditoría de seguridad](15-auditoria-seguridad-extensiones).

Desde la lista de **Páginas** se pueden activar, editar y desinstalar:

![Páginas instalables desde el panel](assets/images/paginas_administrables.png)

> Una página **solo tiene efecto** cuando figura en la base con estado `active`:
> el `RouteLoader` solo carga las rutas de las páginas activas.

## Rutas modulares del sistema

Las rutas del sistema están en `routes/*/index.php` y se cargan automáticamente:

| Archivo | Rutas |
|---------|-------|
| `routes/auth/index.php` | Login, registro, logout |
| `routes/posts/index.php` | CRUD de posts |
| `routes/perfil/index.php` | Perfil público |
| `routes/cuenta/index.php` | Configuración de cuenta |
| `routes/home/index.php` | Homepage |

## Usando un Controller

Para páginas más complejas, usa un controller en vez de closures:

```php
<?php

declare(strict_types=1);

use App\Http\Controllers\MiController;

/**
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$router->get('/mi-pagina', [MiController::class, 'index']);
$router->get('/mi-pagina/{slug}', [MiController::class, 'show']);
```

El controller debe estar en `app/Http/Controllers/` y usar dependency injection a través del constructor.
