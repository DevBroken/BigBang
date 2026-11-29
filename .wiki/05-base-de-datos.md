# Base de Datos en BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Convenciones

- Todas las tablas usan prefijo: `bb_` (configurado en `.env` como `DB_TABLE_PREFIX`)
- En queries SQL se usa `@nombre_tabla` — la facade `DB` reemplaza `@` automáticamente
- Las columnas usan snake_case (`created_at`, `user_id`)

## Usar la DB facade

```php
use App\Database\DB;

// Obtener una fila
$row = DB::fetch(
    "SELECT * FROM @posts WHERE id = :id",
    ['id' => 1]
);

// Obtener todas las filas
$rows = DB::fetchAll(
    "SELECT * FROM @posts WHERE status = :status",
    ['status' => 'published']
);

// Ejecutar INSERT, UPDATE, DELETE
DB::execute(
    "INSERT INTO @posts (title, slug) VALUES (:title, :slug)",
    ['title' => 'Mi Post', 'slug' => 'mi-post']
);

// Obtener nombre de tabla con prefijo
$tableName = DB::table('posts'); // → 'bb_posts'
```

## Crear un Repository

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\DatabaseInterface;
use App\Domain\Entities\Post;

final class PostRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Post
    {
        $row = $this->db->fetch(
            "SELECT * FROM @posts WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    private function hydrate(array $row): Post
    {
        $post = new Post();
        $post->id = (int) $row['id'];
        $post->title = $row['title'];
        $post->slug = $row['slug'];
        // ... mapear columnas a propiedades
        return $post;
    }
}
```

## Entity (entidad de dominio)

```php
<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Entity;

final class Post extends Entity
{
    public int $id = 0;
    public string $title = '';
    public string $slug = '';
    public ?string $excerpt = null;
    public int $createdAt = 0;

    public function getExcerpt(): string
    {
        return $this->excerpt ?? substr($this->title, 0, 100);
    }
}
```

## Service

```php
<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Repository\PostRepository;

final class PostService
{
    private PostRepository $posts;

    public function __construct(PostRepository $posts)
    {
        $this->posts = $posts;
    }

    public function getById(int $id): ?Post
    {
        return $this->posts->findById($id);
    }
}
```

## Inyección de dependencias

Los repositories y services se resuelven automáticamente desde el contenedor DI:

```php
// En el controller, inyectar vía constructor
public function __construct(
    AuthService $auth,
    PostService $postService,
    Csrf $csrf
) {
    // ...
}
```

El contenedor detecta los tipos y crea las instancias automáticamente.

## Migraciones recientes

| Migración | Tabla / columna | Uso |
|-----------|-----------------|-----|
| `021_add_settings_fields_to_member_config.php` | `member_config` | Campos adicionales de configuración |
| `022_create_login_attempts_table.php` | `login_attempts` | Límite de intentos de login / 2FA |
| `023_add_lookup_hash_to_password_resets.php` | `password_resets.lookup_hash` | Buscar el token de reset por hash |
| `039_seed_default_categories.php` | `categories` | Carga las 7 categorías iniciales de `seed_data.sql` |

La migración `007` solo crea la tabla `categories`; las filas por defecto las
inserta `039` de forma idempotente (no duplica si ya existen por slug). Las
definiciones viven en `App\Support\DefaultCategories` y los hijos (`PHP` y
`JavaScript`) cuelgan de `Programación` resuelto por slug, no por ID fijo.

`login_attempts.attempt_key` es un SHA-256 del scope y el subject; no guarda
IPs ni identificadores en claro. `password_resets.lookup_hash` permite buscar
un reset por su token sin compararlo contra la fila más reciente de toda la
tabla.

En hostings sin SSH, el SQL equivalente está en
[19-instalacion-y-despliegue](19-instalacion-y-despliegue).
