# Acciones sobre el perfil de otro usuario

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Cuando visitás el perfil de **otra persona** (y tenés sesión iniciada), el header
muestra cuatro acciones:

| Acción | Endpoint | Qué hace |
|--------|----------|----------|
| Enviar mensaje | `POST /perfil/{username}/message` | Crea/reutiliza una conversación de dos participantes y guarda el mensaje en `bb_messages`. Aviso `message_received`. |
| Seguir / Siguiendo | `POST /perfil/{username}/follow` | Alterna en `bb_follows` (`type='user'`). Aviso `user_followed`. |
| Bloquear / Desbloquear | `POST /perfil/{username}/block` | Alterna en `bb_user_blocks`. Al bloquear se borra el seguimiento en ambas direcciones e impide seguir y enviar mensajes. |
| Denunciar | `POST /perfil/{username}/report` | Guarda en `bb_reports` con el `target_type` `user` y el motivo elegido. |

Todas exigen sesión (`RequireSession`) y token CSRF. En el propio perfil no se
muestran y el servidor las rechaza con 400.

## Archivos

| Archivo | Descripción |
|---------|-------------|
| `app/Repository/ProfileActionRepository.php` | Follow, block, conversaciones/mensajes y reportes |
| `database/migrations/025_create_user_blocks.php` | Tabla `user_blocks` |
| `app/Http/Controllers/Profile/ProfileController.php` | `toggleFollow`, `sendMessage`, `toggleBlock`, `report` y flags del template |
| `routes/perfil/index.php` | Rutas POST con middleware de sesión |
| `extends/themes/default/templates/perfil/index.tpl` | Botones y modales |
| `extends/themes/default/assets/css/perfil.css` | `.profile-actions`, `.profile-modal` |
| `extends/themes/default/assets/js/perfil.js` | Envío AJAX, estados y toasts |

## Mensajes

Las tablas `conversations`, `conversation_participants` y `messages` vienen de la
migración 012. `startConversation()` busca una conversación que tenga exactamente
los dos participantes; si no existe, la crea. No hay bandeja de entrada todavía:
el formulario del perfil permite enviar y el aviso en vivo llega al destinatario,
pero falta una vista `/mensajes` para leer la conversación.

## Reportes

Los motivos salen de `bb_report_reasons` (migración 017) y se renderizan en el
`<select>` del modal. No hay panel de moderación para revisarlos todavía; se
guardan con `status='pending'`.

## Migración en hosting sin SSH

```sql
CREATE TABLE IF NOT EXISTS `bb_user_blocks` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `blocker_id` BIGINT UNSIGNED NOT NULL,
  `blocked_id` BIGINT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY `uk_block_unique` (`blocker_id`, `blocked_id`),
  INDEX `idx_blocks_blocked` (`blocked_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Sin esta tabla, seguir/bloquear no funcionan: bloquear devuelve error 500.
