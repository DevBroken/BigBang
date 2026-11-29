# Templates Smarty en BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Estructura básica

```smarty
{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container">
    <h1>{$title}</h1>
    <p>Contenido aquí</p>
</div>
{/block}
```

## Variables disponibles en todos los templates

| Variable | Tipo | Descripción |
|----------|------|-------------|
| `$title` | string | Título de la página |
| `$currentPage` | string | Página actual (para active links) |
| `$isLoggedIn` | bool | Si el usuario está logueado |
| `$user` | array\|null | Datos del usuario logueado |
| `$site_url` | string | URL base del sitio |
| `$site_name` | string | Nombre del sitio |

## Variables SEO (en base-head.tpl)

| Variable | Default |
|----------|---------|
| `$meta_description` | 'BigBang - Tu red social...' |
| `$_type` | 'website' |
| `$_url` | `$site_url` |
| `$_image` | social.png |

## Estructura de templates

```
templates/
├── layout/
│   ├── base-layout.tpl      # Layout principal (HTML, head, body)
│   ├── base-head.tpl         # Meta tags, CSS, JS
│   ├── header.tpl            # Header del sitio
│   ├── navbar.tpl            # Navegación
│   └── footer.tpl            # Footer
├── posts/
│   ├── index.tpl             # Lista de posts
│   ├── show.tpl              # Ver post
│   ├── create.tpl            # Crear post
│   └── edit.tpl              # Editar post
└── home/
    └── latest_posts.tpl      # Sección de últimos posts (include)
```

## Blocks disponibles en base-layout.tpl

```smarty
{block name=content}{/block}       # Contenido principal
{block name=json_ld}{/block}        # JSON-LD para SEO
{block name=head_extra}{/block}     # Tags extra en <head>
{block name=meta_robots}{/block}    # Meta robots
```

## Incluir parciales

```smarty
{* Incluir template *}

{* Con variables *}

```

## Modifiers disponibles

| Modifier | Uso | Ejemplo |
|----------|-----|---------|
| `\|abbr` | Abreviar números | `4800` → `4.8K` |
| `\|truncate:N` | Truncar texto | `{$text\|truncate:200}` |
| `\|trim` | Eliminar espacios | `{$tag\|trim}` |

### Crear un modifier

1. Crear archivo `app/Smarty/modifier.{nombre}.php`:

```php
<?php

function smarty_modifier_nombre(string $value): string
{
    return strtoupper($value);
}
```

2. Usar en template: `{$variable|nombre}`

## Variables dinámicas por controller

El controller define qué variables están disponibles:

```php
$this->render($response, 'posts/index', [
    'title' => 'Posts',           // -> $title
    'currentPage' => 'posts',     // -> $currentPage
    'posts' => $result['items'],  // -> $posts
]);
```

## Templates de página (extends/pages)

Los templates en `extends/pages/*/templates/` se registran automáticamente y pueden ser usados con `$response->html('template', $data)`.

Cada página tiene su propio namespace: si la página se llama `mi-pagina`, sus templates se resuelven primero dentro de `extends/pages/mi-pagina/templates/`. Así, dos páginas pueden tener un `index.tpl` sin colisionar.

Para que el aislamiento funcione, el `currentPage` que se pasa al render debe coincidir con el nombre de la carpeta de la página:

```php
$response->html('index', [
    'currentPage' => 'mi-pagina',   // ← debe ser el slug de la página
]);
```

Si el `currentPage` no coincide con ninguna página instalada, el template se resuelve en el orden normal (system → theme).
