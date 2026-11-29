# Mensajes privados

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Bandeja tipo Gmail con dos paneles: lista de conversaciones a la izquierda y
hilo a la derecha. Las tablas vienen de la migración 012 (`conversations`,
`conversation_participants`, `messages`).

## Rutas

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/mensajes` | Bandeja; `?c={id}` selecciona una conversación |
| GET | `/mensajes/{id}` | Igual que arriba, con URL limpia (la usan los avisos y el dropdown) |
| POST | `/mensajes/{id}/send` | Enviar mensaje (CSRF) |
| POST | `/mensajes/{id}/read` | Marcar conversación como leída (CSRF) |
| POST | `/mensajes/read-all` | Marcar todas como leídas (CSRF) |
| POST | `/perfil/{username}/message` | Iniciar/enviar desde un perfil |

## Carpetas

`/mensajes?box={recibidos|enviados|avisos|borradores|redactar}`:

| Carpeta | Filtro |
|---------|--------|
| Recibidos | conversaciones con mensajes de otro usuario |
| Enviados | conversaciones con mensajes propios |
| Avisos | conversaciones con `subject = 'system'` |
| Borradores | filas de `bb_message_drafts` del usuario |
| Redactar | formulario con destinatario; crea la conversación al enviar |

Endpoints de borradores: `POST /mensajes/draft`, `POST /mensajes/draft/{id}/send`,
`POST /mensajes/draft/{id}/delete` y `POST /mensajes/send-new`. La migración 026
crea `message_drafts`.

## Privacidad y límite de envío

### `privacy_messages` (migración 027)

Cada usuario elige en `/settings/privacy` quién puede escribirle:

| Valor | Comportamiento |
|-------|----------------|
| `everyone` | Cualquier usuario (_default_) |
| `followers` | Solo quienes lo siguen (`follows` type=`user`) |
| `nobody` | Nadie |

Se respeta en los cuatro caminos de envío: perfil, hilo abierto, borradores y
mensaje nuevo. Si no se permite, el botón "Enviar mensaje" ni aparece en el perfil
y el endpoint responde **403**.

### Rate limiting (migración 028)

`app/Support/MessageThrottle.php` cuenta envíos por ventana de una hora usando
`bb_rate_limits` (scope + hash SHA-256 del sujeto; no guarda IPs ni IDs en claro):

| Scope | Límite por defecto | Setting |
|-------|--------------------|---------|
| `message_user` | 30/h | `security.messages_per_hour` |
| `message_ip` | 90/h | `security.messages_per_ip_hour` |

Al superarlo se responde **429** con un mensaje. Si la tabla no existe, falla en
abierto: el envío sigue funcionando.

## Actualización del hilo (no SSE)

`GET /api/messages/thread?c={id}&after_id={id}` devuelve los mensajes nuevos.
`mensajes.js` consulta cada **15 s** mientras la pestaña está visible y agrega
las burbujas al hilo, sin recargar. No es un chat SSE: es polling del hilo
abierto. El aviso al destinatario sigue llegando por el canal de notificaciones.

Todas requieren sesión. Las API `GET /api/messages/count`, `GET /api/messages/recent`
y `POST /api/messages/read-all` alimentan el dropdown del navbar, igual que notificaciones.

## Archivos

| Archivo | Descripción |
|---------|-------------|
| `app/Repository/MessageRepository.php` | Lectura de conversaciones, mensajes, no leídos y marcas de lectura |
| `app/Repository/ProfileActionRepository.php` | `startConversation()` y `sendMessage()` |
| `app/Http/Controllers/Message/MessageController.php` | Bandeja, envío y marcas |
| `routes/messages/index.php` | Rutas HTML |
| `routes/api/index.php` | Endpoints del dropdown |
| `extends/themes/default/templates/messages/index.tpl` | Vista de la bandeja |
| `extends/themes/default/assets/css/mensajes.css` | Estilos (`currentPage = mensajes`) |
| `extends/themes/default/assets/js/mensajes.js` | Envío AJAX del compose |

## Remitentes

El dropdown y la lista distinguen tres orígenes con etiquetas:

- **Sistema** — conversaciones con `subject = 'system'`.
- **Equipo / Staff** — participantes con rol `admin` o `mod`.
- **Otros usuarios** — nombre de usuario normal.

Los avisos en vivo usan el tipo `message_received` y enlazan a
`/mensajes/{conversation_id}`.

## Dropdown del navbar

Igual que notificaciones: contador `#message-count`, lista `#message-list`
(máximo 10), botón «Marcar como leídas» en la cabecera y «Ver todos» al pie.
El módulo global `assets/js/plugins/notifications-live.js` se encarga de
llenarlo y actualizarlo con el polling.
