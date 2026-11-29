# Notificaciones en Tiempo Real (Live)

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Las notificaciones llegan al navegador **sin recargar** y se muestran como toast.
El diseño es híbrido: **SSE para entrega inmediata + polling para reconciliación**.

> Esta página reemplaza la documentación anterior, que describía un sistema
> (`app/Live/*`, `routes/live/*`, `storage/live_state.json`) que solo existía en
> `.old/` y **nunca estuvo activo** en la aplicación actual.

## Arquitectura

```
                    ┌──────────────────────────────┐
   EventSource ───► │ GET /api/notifications/stream │  SSE ~30 s
   (inmediato)      └──────────────┬───────────────┘
                                   │
   fetch cada 60 s ─► GET /api/notifications/latest?after_id=&after_time=
   (reconciliación)                 │
                                   ▼
                   NotificationService::getSince()
                                   │
                                   ▼
                        bb_notifications (por usuario)
```

- **SSE** entrega el evento en cuanto se crea. El stream es de corta duración
  (~30 s) para no agotar los workers de PHP-FPM en hosting compartido;
  `EventSource` reconecta solo y envía `Last-Event-ID`.
- **Polling** corre cada **60 s**. Es la fuente de verdad: recupera lo que se
  perdió mientras el stream estaba caído o si el hosting bloquea
  `text/event-stream`.
- Un `Set` de claves `id:count:created_at` evita duplicados cuando el mismo
  evento llega por ambos canales.
- Con `document.hidden` se cierra el `EventSource` y se pausa el polling; al
  volver se hace un `poll()` inmediato y se reconecta.

## Archivos

| Archivo | Descripción |
|---------|-------------|
| `app/Repository/NotificationRepository.php` | `getSince()` y `getLatestCursor()` |
| `app/Domain/Services/NotificationService.php` | Expone `getSince()` / `getLatestCursor()` |
| `app/Support/LiveNotificationFormatter.php` | Payload único para SSE y polling + tiempo relativo |
| `routes/api/index.php` | `/api/notifications/latest`, `/api/notifications/stream` |
| `assets/js/plugins/notifications-live.js` | Cliente: seed, SSE, polling, toast, badge y dropdown |
| `assets/js/plugins/toast.js` | Toast base (ya existente) |
| `assets/css/dev.plugins.css` | Estilos `.dev-toast-notif-*` |
| `app/Http/View.php` | Variable global `csrf_token` para `meta[name="csrf-token"]` |

## Arranque del cliente

1. `GET /api/notifications/latest?seed=1` entrega el cursor actual
   (`latest_id`, `latest_time`) y el contador de no leídas. **No devuelve
   elementos**: así se evita que al cargar la página salten toasts de
   notificaciones antiguas.
2. Se fija el badge con `#notification-count` y se rellena el dropdown
   `#notification-list` desde `/api/notifications/recent` (**máximo 10**).

El cursor sembrado usa `MAX(id)` **y** `MAX(created_at)` (no el `created_at` del
último ID): las notificaciones agrupadas actualizan su fecha sin crear fila, y
si se tomaba la fecha del último ID, al recargar volvían a salir como toasts.

Tras "Marcar como leídas" se vuelve a sembrar el cursor y la lista, para que un
polling posterior no reenvíe notificaciones ya leídas.

El badge **va sumando** cada notificación nueva que llega por SSE o polling.
El marcador "Marcar como leídas" de la cabecera llama a
`POST /api/notifications/read-all` con el token de `meta[name="csrf-token"]`,
pone el badge en 0 y quita el estado `unread` de la lista sin recargar.
"Ver todas" quedó como pie del dropdown.

Los toasts aparecen **abajo a la izquierda** (`bottom-left`) y duran **45 s**
para que no se pierdan si estás mirando otra parte de la pantalla.

`EventSource` **no se cierra en `onerror`**: así conserva la reconexión
automática con `Last-Event-ID`. Cerrarlo hacía que el aviso solo apareciera
después con el polling. El dropdown tiene un solo scroller (el de la lista), no
dos.

Los enlaces a posts
usan el **slug** (`/posts/{slug}`), guardado por el productor en
`data.target_slug`; los IDs solo se usan como fallback para notificaciones
antiguas.
3. Se abre el `EventSource` y se arma el `setInterval` del polling.

El módulo se carga en los tres layouts (público, admin y compartido) mediante
`{scripts files=["plugins/notifications-live.js", ...] module=true}`.

## Eventos SSE

| Evento | Payload | Acción del cliente |
|--------|---------|--------------------|
| `connected` | `{user_id}` | ninguna |
| `notification` | payload de `LiveNotificationFormatter` + `id:` del evento | pintar toast, avanzar cursor |
| `heartbeat` | `{time}` | ninguna (mantiene la conexión) |
| `resync` | `{from, to}` | cerrar stream y hacer `poll()` completo |

Si faltan más de **200** eventos entre el `Last-Event-ID` y el cursor actual,
el servidor emite `resync` en lugar de llenar la pantalla de toasts.

## Seguridad

- Los dos endpoints exigen sesión: responden **401** si no hay login.
- `Cache-Control: no-store` en las respuestas de polling.
- El cliente **nunca usa `innerHTML` con texto del servidor**: pasa el texto
  escapado a `Toast` y construye el enlace con `document.createElement` +
  `textContent`. Las URLs solo se aceptan si empiezan con `/` (no `//`).
- Antes del loop SSE se llama a `session_write_close()`: si no, el lock de
  sesión bloquearía los AJAX del mismo usuario durante los 30 s del stream.
- `X-Accel-Buffering: no` evita que Nginx retenga el stream. En Apache hay que
  desactivar gzip para esa ruta.

## Notificaciones agrupadas

`NotificationService::notify()` agrupa acciones iguales sobre el mismo post
dentro de una hora. En vez de insertar una fila nueva, incrementa `count` y
**actualiza `created_at`**. Por eso el cursor de entrega usa dos marcas
(`id` **y** `created_at`): sin la segunda, el cambio de una notificación
agrupada nunca llegaría al navegador.

El texto resultante es, por ejemplo:

> Usuario3 y 2 más comentaron tu post «Nocturne» · hace instantes

Los productores guardan `data.target_title` (texto del aviso) y
`data.target_slug` (URL `/posts/{slug}`, con el ID como fallback).

## Productores conectados

Productores conectados hoy:

- `PostController::storeComment()` → `post_commented` y, si es respuesta a otro
  comentario, `post_comment_replied` al autor del comentario padre
- `PostController::toggleFavorite()` → `post_favorited` al autor del post
- `PostController::votePost()` → `post_points` al autor del post
- `PostController::voteComment()` → actualiza puntos, sin aviso (para no
  saturar: los votos a comentarios no generan notificación)
- `comunidades/join` → `community_joined` (al dueño de la comunidad)
- `comunidades/crear-tema` → `community_topic_created` (al dueño)
- `comunidades/{tema}/follow` → `community_topic_followed` (al autor del tema)
- `comunidades/{tema}/responder` → `community_topic_replied` (al autor y seguidores)

Los tipos `post_points`, `post_favorited`, `post_shared`, `user_followed` y
`medal_*` están definidos en `Notification::getText()`, pero **no hay endpoints
que realicen esas acciones** en el código actual (solo existen en `.old/`).
Cuando se implementen, basta con llamar a `notify()` con:

```php
$this->notifications->notify(
    $post->userId,          // destinatario
    (int) $auth->userId(),  // actor
    'post_points',          // tipo
    'post',
    $post->id,
    ['target_title' => $post->title, 'target_slug' => $post->slug, 'points' => $points]
);
```

El canal en vivo no necesita cambios: cualquier fila nueva o agrupada se
entrega sola.

## Verificación rápida

```bash
# Sin sesión → 401
curl -i http://tusitio.com/api/notifications/latest?seed=1

# Con sesión → cursor sin elementos
curl -H 'Cookie: BIGBANG_SESSION=...' \
  'http://tusitio.com/api/notifications/latest?seed=1'

# Stream (cabeceras y primeros eventos)
curl -N -m 8 -H 'Cookie: BIGBANG_SESSION=...' \
  'http://tusitio.com/api/notifications/stream?after_id=0&after_time=0'
```
