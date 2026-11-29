# Sistema de Notificaciones

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Arquitectura

Sistema unificado que sirve tanto para:
- **Mi actividad** (lo que hice yo): `from_user_id = me`
- **Mis notificaciones** (lo que hicieron otros conmigo): `user_id = me`

```
┌──────────────────┐
│ NotificationService │  ← Alto nivel (notify, markRead, etc.)
└────────┬─────────┘
         │
┌────────▼─────────┐
│ NotificationRepo   │  ← Queries con @notifications
└────────┬─────────┘
         │
┌────────▼─────────┐
│ bb_notifications   │  ← Tabla unificada
└──────────────────┘
```

## Archivos

| Archivo | Descripción |
|---------|-------------|
| `app/Domain/Entities/Notification.php` | Entity con getText(), getUrl(), getIconClass() |
| `app/Repository/NotificationRepository.php` | CRUD, paginación, agrupación, stats |
| `app/Domain/Services/NotificationService.php` | API de alto nivel |
| `app/Http/Controllers/Notification/NotificationController.php` | Rutas HTML + JSON |
| `routes/notifications/index.php` | Definición de rutas |
| `extends/themes/default/templates/notifications/index.tpl` | Vista HTML |
| `extends/themes/default/assets/css/notifications.css` | Estilos |
| `database/migrations/017_add_notification_indexes.php` | Índices faltantes |

## Tipos de notificación

| ID | Tipo | Texto |
|----|------|-------|
| 1 | post_created | {user} publicó un post |
| 2 | post_favorited | {user} guardó tu post en favoritos |
| 3 | post_points | {user} dejó puntos en tu post |
| 4 | post_recommended | {user} te recomendó un post |
| 5 | post_commented | {user} comentó tu post (agrupable) |
| 6 | post_comment_voted | {user} votó tu comentario |
| 7 | post_followed | {user} está siguiendo tu post |
| 8 | post_shared | {user} compartió tu post |
| 9 | post_comment_replied | {user} respondió a tu comentario |
| 10 | post_follow_comment | {user} comentó en post que sigues |
| 20 | photo_created | {user} subió una nueva foto |
| 21 | photo_favorited | {user} guardó tu foto en favoritos |
| 22 | photo_commented | {user} comentó tu foto |
| 23 | photo_liked | {user} le gustó tu foto |
| 24 | photo_followed | {user} está siguiendo tu foto |
| 25 | photo_comment_replied | {user} respondió a tu comentario en foto |
| 30 | user_followed | {user} te está siguiendo |
| 31 | user_unfollowed | {user} dejó de seguirte |
| 40 | wall_post | {user} publicó en tu muro |
| 41 | wall_comment | {user} comentó en tu muro |
| 42 | wall_comment_reply | {user} respondió a tu comentario en el muro |
| 43 | wall_like | {user} le gustó tu publicación en el muro |
| 50 | medal_received | Recibiste una medalla |
| 51 | medal_post | Tu post recibió una medalla |
| 52 | medal_photo | Tu foto recibió una medalla |
| 60 | system_announcement | Anuncio del sistema |
| 61 | system_warning | Advertencia de cuenta |
| 62 | system_rankup | Subiste de rango |
| 63 | message_received | {user} te envió un mensaje privado |
| 70 | community_joined | {user} se unió a tu comunidad «{community}» |
| 71 | community_topic_created | {user} creó el tema «{topic}» en «{community}» |
| 72 | community_topic_replied | {user} respondió a tu tema «{topic}» (agrupable) |
| 73 | community_topic_followed | {user} está siguiendo tu tema «{topic}» (agrupable) |

Las notificaciones de la página **comunidades** usan la misma tabla
`bb_notifications` con `target_type` `community` / `community_topic`; se suman a
las existentes y se entregan por el mismo canal en vivo. Ver
[14-pagina-comunidades](14-pagina-comunidades).

## Uso desde controllers

```php
use App\Domain\Services\NotificationService;

// Inyectar vía constructor DI
public function __construct(AuthService $auth, NotificationService $notifications)
{
    parent::__construct($auth);
    $this->notifications = $notifications;
}

// Notificación simple
$this->notifications->notify(
    $userId,           // Recibe
    $fromUserId,       // Genera
    'post_commented',  // Tipo
    'post',            // Target type
    $postId,           // Target ID
    []                 // Extra data
);

// Notificación agrupada (si hay una reciente del mismo tipo, se agrupa)
$this->notifications->notifyGrouped(...);

// Broadcast a múltiples usuarios
$this->notifications->broadcastToUsers($userIds, $fromUserId, 'post_created', 'post', $postId);

// Marcar leído
$this->notifications->markRead($notifId);
$this->notifications->markAllRead($userId);

// Conteo
$count = $this->notifications->getUnreadCount($userId);
```

## Agrupación inteligente

Cuando múltiples usuarios hacen la misma acción en poco tiempo, se agrupa:

```
"Miguel92, Admin y 3 más comentaron tu post"
```

Cómo funciona:
1. Se busca notificación reciente del mismo `type + target_type + target_id` (última hora)
2. Si existe, se incrementa el `data->count` y se agrega el usuario a `data->users[]`
3. Si no existe, se crea una nueva notificación

## Rutas

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | /notifications | Vista HTML |
| GET | /notifications/api | JSON paginado |
| GET | /notifications/unread | Conteo no leídas (badge) |
| POST | /notifications/read | Marcar una como leída |
| POST | /notifications/read-all | Marcar todas como leídas |
| DELETE | /notifications/{id} | Eliminar una |

## Badge del navbar

El badge (`#notification-count`) lo inicializa el módulo en vivo
`assets/js/plugins/notifications-live.js` con `/api/notifications/count` y se
mantiene actualizado con SSE + polling. Ver
[12-notificaciones-en-tiempo-real](12-notificaciones-en-tiempo-real).

## API en vivo

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/notifications/count` | Conteo de no leídas |
| GET | `/api/notifications/recent` | Últimas 10 para el dropdown |
| GET | `/api/notifications/latest?seed=1` | Cursor inicial, sin elementos |
| GET | `/api/notifications/latest?after_id=&after_time=` | Polling de reconciliación |
| GET | `/api/notifications/stream` | SSE de corta duración |
| POST | `/api/notifications/read-all` | Marcar todas como leídas (CSRF) |
| POST | `/api/notifications/read/{id}` | Marcar una como leída (CSRF) |

## Migración

Los índices ya están incluidos en
`database/migrations/011_create_notifications_table.php`
(`idx_notifications_target`, `idx_notifications_type`, etc.). No existe la
migración 017 que mencionaba una versión anterior de esta página.

Para crear la tabla en una instalación nueva:

```bash
bin/console migrate
```
