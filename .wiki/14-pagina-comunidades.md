# Comunidades (página modular de ejemplo)

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Página instalable en `extends/pages/comunidades/` que implementa comunidades tipo Taringa:
categorías, subcategorías, membresía, temas y respuestas.

## Estructura

```
extends/pages/comunidades/
├── page.json                    # Metadatos + menu_items para la navegación
├── migration/install.php        # Esquema de BD + categorías por defecto
├── route/index.php              # Todas las rutas
└── templates/
    ├── index.tpl                # Listado de comunidades
    ├── create.tpl               # Crear comunidad (con categoría/subcategoría)
    ├── show.tpl                 # Comunidad con sus temas
    ├── create-topic.tpl         # Crear tema (página aparte)
    └── topic.tpl                # Tema con respuestas
```

Estilos en `extends/pages/comunidades/assets/css/comunidades.css` (se cargan
solo cuando `currentPage` es `comunidades`, mediante la rewrite
`/pages/comunidades/css/...`). No van en el tema default.

> **Seguridad (BB-05):** el cuerpo de temas y respuestas se guarda tal cual, pero
> `topic.tpl` lo renderiza con `{$body|escape:'html'|nl2br nofilter}`. El
> modificador `nofilter` desactiva el autoescape de Smarty, por lo que el
> `escape:'html'` previo es **obligatorio**: sin él, cualquier miembro podía
> inyectar JavaScript persistente en una página pública. Mantener `nl2br` después
> del escape conserva los saltos de línea sin volver a escapar los `<br />`.

## Vista general

![Listado de comunidades con filtro por categoría](assets/images/pagina_instalada.png)

El listado muestra las comunidades agrupadas por categoría, con un filtro por
categoría y un botón **Crear comunidad** (solo para usuarios con sesión).

## Rutas

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/comunidades` | Listado de comunidades |
| GET | `/comunidades/crear` | Formulario de creación (requiere sesión) |
| POST | `/comunidades` | Crea la comunidad y redirige a `/comunidades/{slug}` |
| GET | `/comunidades/{slug}` | Comunidad con la lista de temas |
| GET | `/comunidades/{slug}/crear-tema` | Formulario de creación de tema |
| POST | `/comunidades/{slug}/crear-tema` | Crea el tema y redirige al tema |
| GET | `/comunidades/{slug}/{tema}` | Tema con sus respuestas |
| POST | `/comunidades/{slug}/{tema}/responder` | Añade una respuesta |
| POST | `/comunidades/{slug}/join` | Une al usuario a la comunidad |
| POST | `/comunidades/{slug}/leave` | Sale de la comunidad |
| POST | `/comunidades/{slug}/{tema}/follow` | Sigue el tema (recibe avisos de respuestas) |
| POST | `/comunidades/{slug}/{tema}/unfollow` | Deja de seguir el tema |

> **Orden de las rutas:** `/comunidades/{slug}/crear-tema` debe registrarse **antes** de
> `/comunidades/{slug}/{tema}`, porque el router resuelve las rutas parametrizadas en el
> orden en que se registran.

## Tablas

| Tabla | Contenido |
|-------|-----------|
| `community_categories` | Categorías (General, Cultura, Deportes, Tecnología, ...) |
| `community_subcategories` | Subcategorías, ligadas a una categoría |
| `communities` | Comunidades (`category_id`, `subcategory_id`, contadores) |
| `community_members` | Membresía (rol `owner` / `member`) |
| `community_posts` | Temas (`slug` único por comunidad, `is_pinned`, `is_locked`, contadores) |
| `community_replies` | Respuestas a los temas |
| `community_topic_follows` | Seguidores de cada tema (migración 024) |

La vista de una comunidad muestra **quién la creó** (`owner_username`, JOIN a
`@members` en la ruta `GET /comunidades/{slug}`), y la vista de un tema muestra
quién lo abrió (`por …`).

La migración es idempotente: usa `CREATE TABLE IF NOT EXISTS` y añade columnas sólo si
no existen, por lo que se puede volver a ejecutar sin romper nada.

## Notificaciones

Las acciones de la página alimentan la **misma tabla** `bb_notifications` del
sistema central (`target_type` `community` / `community_topic`), así que se suman
a las del resto del sitio y se entregan por el canal en vivo (SSE + polling):

| Acción | Aviso | Destinatario |
|--------|-------|--------------|
| Unirse | `community_joined` | dueño de la comunidad |
| Crear tema | `community_topic_created` | dueño de la comunidad |
| Seguir tema | `community_topic_followed` | autor del tema |
| Responder | `community_topic_replied` | autor del tema y seguidores |

No se notifica a **todos** los miembros al crear un tema: sería ruidoso en
comunidades grandes. Por eso existe "Seguir tema" (botón en la vista del tema),
que es lo que habilita los avisos de respuestas.

> Si la tabla `community_topic_follows` aún no existe, las acciones de seguir y
> responder siguen funcionando pero no generan avisos. Hay que aplicar la
> migración `024_create_community_topic_follows.php`.

## Categorías y subcategorías

Al crear una comunidad se elige **categoría** y **subcategoría** (estilo Taringa).
El select de subcategoría se filtra en el navegador según la categoría elegida
(lógica JS en `templates/create.tpl`).

En el servidor, la subcategoría se valida contra la categoría: si no pertenece a ella,
se descarta (`subcategory_id = NULL`).

## Temas

- El tema se crea en una **página aparte** (`/comunidades/{slug}/crear-tema`), no dentro
  de la vista de la comunidad.
- Cada tema tiene su propio `slug` único dentro de la comunidad, por lo que la URL es
  `/comunidades/{slug}/{slug-tema}`.
- Sólo los miembros pueden crear temas y responder.
- El botón **Crear tema** aparece junto a **Salir de la comunidad** en la cabecera.

## Notas de implementación

- Los templates usan `$user` como array (salida de `MemberFormatter::toArray`), nunca como
  entidad. Pasar la entidad `Member` a un template provoca
  `Cannot use object of type Member as array`.
- `avatar` y `cover` no están en la tabla `members`; hay que hacer `LEFT JOIN` con
  `member_config`.
- PDO no permite reutilizar el mismo placeholder nombrado dos veces en una consulta
  (`AND (:c = 0 OR category_id = :c)` falla). Hay que usar placeholders distintos o
  separar la consulta.
- Los slugs se generan con `preg_replace('/[^a-z0-9]+/', '-', ...)` y se comprueban contra
  la base de datos para garantizar la unicidad (`slug`, `slug-1`, `slug-2`, ...).
