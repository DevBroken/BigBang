# Fotos

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

La galería permite subir imágenes, ver la colección propia y guardar favoritos.
El menú **Fotos** (`/fotos`, visibilidad *registrados*) incluye los submenús
**Subir foto**, **Mis fotos** y **Favoritos** (migraciones `033` y `034`).

> **Acceso:** toda la galería requiere sesión. Las rutas tienen middleware
> `RequireSession`, así que un visitante anónimo es redirigido a `/login`
> antes de que se renderice la página. La migración `034` corrige la
> visibilidad de los ítems del menú creados antes de que existiera el módulo y
> la `035` ordena los submenús cuando coexiste `Ir a foto` (`/fotos/`).

## Rutas

| Ruta | Qué hace | Acceso |
|------|----------|--------|
| `/fotos` | Galería con las últimas fotos | sesión |
| `/fotos/subir` | Formulario de subida | sesión |
| `POST /fotos` | Procesa la imagen y crea la foto | sesión + CSRF |
| `/fotos/mias` | Colección del usuario actual | sesión |
| `/fotos/favoritos` | Fotos guardadas por el usuario | sesión |
| `/fotos/{id}` | Detalle de la foto | sesión |
| `POST /fotos/{id}/favorito` | Agrega / quita de favoritos | sesión + CSRF |
| `POST /fotos/{id}/eliminar` | Borra una foto propia | sesión + CSRF |

## Subir

En `/fotos/subir` se elige una imagen JPG, PNG, GIF o WebP de hasta 10 MB. El
servidor verifica el MIME **y** el contenido real con `getimagesize`, por lo que
un archivo renombrado no pasa. La imagen se guarda en
`storage/uploads/photos/{año}/{mes}/{aleatorio}.{ext}` y se sirve con la rewrite
`/uploads/...` que ya existe (no se puede subir PHP con extensión de imagen).

Al publicar se notifica `photo_created` solo a los seguidores del autor. Al
favoritizar se notifica `photo_favorited` al dueño de la foto (nunca a uno mismo).

## Colección y favoritos

- **Mis fotos** (`/fotos/mias`) lista solo `photo_id` del usuario autenticado.
- **Favoritos** (`/fotos/favoritos`) lista las fotos guardadas, ordenadas por
  fecha en que se marcaron.
- El contador `favorites_count` se actualiza en cada toggle y nunca baja de 0.

La paginación es por cursor (`id < último id visto`), no con `OFFSET`.

## Backend de almacenamiento

El origen se elige en **/admin/settings → pestaña Fotos** (migración `036`).
Hay tres drivers:

| Driver | Qué necesita | Dónde guarda |
|--------|--------------|--------------|
| `local` (default) | carpeta `storage/uploads/` escribible | `storage/uploads/photos/{año}/{mes}/{aleatorio}.ext` |
| `imgur` | Client ID de una app Imgur | cuenta de Imgur; se guarda `id`, `link` y `deletehash` |
| `cloudinary` | Cloud name, upload preset unsigned, API key y API secret | nube Cloudinary en `bigbang/{año}/{mes}` |

El driver se guarda **por foto** (columnas `storage` y `storage_meta`, migración
`037`), así que cambiar el ajuste global no rompe las imágenes ya subidas: una
foto local sigue sirviéndose desde `/uploads/...` aunque ahora elijas Imgur.

- Imgur usa `Authorization: Client-ID` y el `deletehash` para borrar.
- Cloudinary usa upload firmado para borrar con `public_id`, `timestamp` y
  `signature = sha1(public_id=...&timestamp=...&API_SECRET)`.
- Si faltan credenciales, el panel lo avisa y la subida se rechaza con un error claro.

## Base de datos

Migración `032_create_photos`:

- `photos`: `id`, `user_id`, `title`, `description`, `path`, `mime`, `width`,
  `height`, `favorites_count`, `created_at`, `updated_at`.
- `photo_favorites`: `photo_id`, `user_id`, `created_at`, PRIMARY KEY
  `(photo_id, user_id)` y borrado en cascada al eliminar la foto.

## Estilos

`extends/themes/default/assets/css/fotos.css` se carga automáticamente cuando
`currentPage` es `fotos` (se resuelve como `fotos.css` del tema).
