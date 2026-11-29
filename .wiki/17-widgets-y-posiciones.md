# Widgets, zonas y posiciones

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Los widgets se pueden mostrar en varias **zonas**, no solo en el home.
En cada zona se pueden agregar/quitar widgets y ordenarlos desde el panel de
administración.

Hay dos tipos de widget:

| Tipo | Origen | Cómo se renderiza |
|------|--------|-------------------|
| `theme` | Plantillas del tema activo | Smarty (`{include}`) con los datos del controller |
| `mod` | Extensiones que registran un hook de widget | HTML que devuelve el mod |

Ambos se mezclan en **una sola lista ordenada por zona**.

## Zonas disponibles

| Zona | Dónde se muestra |
|------|------------------|
| `home.sidebar` | Columna lateral del home (zona histórica) |
| `posts.sidebar` | Columna lateral de `/posts` y de cada post |
| `perfil.sidebar` | Columna lateral de `/perfil/{username}` y de sus posts |
| `page.<slug>.sidebar` | Columna lateral de una página instalada (p. ej. `page.comunidades.sidebar`) |

Las zonas de página se descubren automáticamente: por cada página instalada y
activa en `extends/pages/` aparece una zona nueva en `/admin/mods/widgets`.

### Widgets globales y widgets de zona

- Un widget **global** se registra con el hook `home.sidebar` (mods) o sin
  `zone` en `.theme.json`. Está disponible en **todas** las zonas y se activa
  desde el panel donde quieras usarlo.
- Un widget **de zona** se registra con el hook exacto de la zona (p. ej.
  `posts.sidebar`) o con `zone`/`zones` en `.theme.json`. Solo pertenece a esa
  zona y está activo por defecto en ella.

Por defecto, en el home están activos todos los widgets globales (para no
cambiar el comportamiento histórico). En el resto de zonas solo están activos
los widgets declarados específicamente para esa zona: los globales se "agregan"
con el botón **Agregar** del panel.

---

## Dónde se guarda el orden

Se guarda **un orden y una lista de widgets activos por zona**:

| Zona | Orden | Activos |
|------|-------|---------|
| `home.sidebar` | `home` / `sidebar_widgets` | `widgets` / `enabled_home_sidebar` |
| otras zonas | `widgets` / `order_<zona>` | `widgets` / `enabled_<zona>` |

`<zona>` se normaliza a guiones bajos: `posts.sidebar` → `posts_sidebar`,
`page.comunidades.sidebar` → `page_comunidades_sidebar`.

Ejemplo de orden (tipo `json`):

```json
["mod_weather-widget", "top_posts", "mod_boletin", "top_users", "comments", "mod_demo-widget"]
```

Es una lista de **claves** de widget:

- `theme` → la clave declarada en `.theme.json` (`top_posts`, `top_users`, `comments`)
- `mod` → `mod_` + el slug del mod (`mod_weather-widget`)

> El orden guardado **manda**: es el que fija el administrador a mano.
> Los widgets que aún no están en la lista se colocan según su manifiesto.
> Si no hay lista de activos guardada, se usa el valor por defecto descrito
> arriba (todos en el home; solo los específicos en el resto de zonas).

---

## Dónde se declara cada widget

### Widgets del tema

En `extends/themes/default/.theme.json`:

```json
"sidebar_widgets": [
    { "key": "top_posts", "label": "Top Posts",  "template": "home/widget_top_posts.tpl", "priority": 10 },
    { "key": "top_users", "label": "Top Usuarios","template": "home/widget_top_users.tpl", "priority": 20 },
    { "key": "comments",   "label": "Últimos Comentarios", "template": "home/widget_comments.tpl", "priority": 30 }
]
```

`template` es la plantilla Smarty que se incluye. Se renderiza con las variables
del home (`$top_posts`, `$top_users`, `$latest_comments`...).

Para declarar widgets exclusivos de una zona se usa `widget_zones`:

```json
"widget_zones": {
    "posts.sidebar": [
        { "key": "posts_news", "label": "Novedades", "template": "home/widget_top_posts.tpl", "priority": 10 }
    ],
    "page.comunidades.sidebar": [
        { "key": "comunidades_info", "label": "Info", "template": "home/widget_comments.tpl" }
    ]
}
```

También se puede añadir `"zone": "posts.sidebar"` (o `"zones": ["posts.sidebar",
"perfil.sidebar"]`) a cualquier entrada de `sidebar_widgets` / `widgets`.

### Widgets de los mods

En el `mod.json` del mod, dentro de un hook de widget. El mismo mod puede
declarar varios hooks, uno por zona:

```json
"hooks": [
    {
        "hook": "home.sidebar",
        "class": "Extends\\Mods\\WeatherWidget\\WeatherWidget",
        "method": "render",
        "label": "Clima",
        "position": "first",
        "priority": 20
    },
    {
        "hook": "posts.sidebar",
        "class": "Extends\\Mods\\WeatherWidget\\WeatherWidget",
        "method": "renderPosts",
        "label": "Clima (Posts)",
        "position": "last",
        "priority": 20
    }
]
```

El hook `home.sidebar` sigue siendo **global**: hace que el widget esté
disponible en todas las zonas (se activa desde el panel). Los hooks con el
nombre exacto de una zona (`posts.sidebar`, `perfil.sidebar`,
`page.comunidades.sidebar`, ...) son específicos de esa zona.

El callback recibe un array con la zona (`['zone' => 'posts.sidebar']`), por lo
que un mismo método puede adaptar su HTML según dónde se renderiza.

| Campo | Para qué sirve |
|-------|----------------|
| `label` | Nombre que se ve en el panel de administración |
| `position` | Posición por defecto (ver abajo) |
| `priority` | Orden de ejecución del hook y desempate al colocarlo |

### Posiciones disponibles

| Valor | Resultado |
|-------|-----------|
| `first` | Al principio de la barra lateral |
| `last` | Al final (valor por defecto) |
| `before:<clave>` | Justo antes de ese widget (`before:top_users`) |
| `after:<clave>` | Justo después de ese widget (`after:top_posts`) |

> La posición por defecto solo se aplica **la primera vez** que aparece el
> widget (al instalarlo). Después manda el orden guardado, que se puede
> cambiar a mano desde el panel.

Ejemplos reales del proyecto:

| Mod | `position` | Dónde queda |
|-----|-----------|-------------|
| `weather-widget` (Clima) | `first` | Arriba de todo, antes de "Top Posts" |
| `boletin` (Boletín) | `before:top_users` | Entre "Top Posts" y "Top Usuarios" |
| `demo-widget` | `last` | Al final |

---

## Panel de administración

`/admin/mods/widgets` → un panel por zona (Home, Posts, Perfil y cada página
instalada). Se accede desde el botón **Widgets** en `/admin/mods`.

- Botón **Agregar / Quitar** para activar o desactivar un widget en esa zona.
- Flecha ↑ / ↓ para mover cada widget activo un puesto.
- Muestra de dónde viene cada uno (Tema / Mod), su ámbito (Global / Zona) y su
  posición por defecto.
- Cada cambio se guarda al instante en `settings`.

## Ejemplo: el widget de clima

El mod `weather-widget` dibuja el clima actual (API Open-Meteo, sin clave):

![Widget de clima en la barra lateral](assets/images/ejemplo_widget_clima.png)

Su posición se declara en el `mod.json`:

```json
{
    "hooks": [
        {
            "hook": "home.sidebar",
            "class": "Extends\\Mods\\WeatherWidget\\WeatherWidget",
            "method": "render",
            "label": "Clima",
            "position": "first",
            "priority": 20
        }
    ]
}
```

Con `"position": "first"` aparece **antes** de "Top Posts". Si lo movés a mano
desde el panel, el orden guardado manda a partir de ese momento.

### Configuración del widget del clima

| Variable | Default | Para qué sirve |
|----------|---------|----------------|
| `WEATHER_CITY` | `Buenos Aires` | Ciudad que se muestra |
| `WEATHER_CACHE_TTL` | `1800` (30 min) | Segundos que se cachea la respuesta de la API |

```bash
# .env
WEATHER_CITY=Buenos Aires
WEATHER_CACHE_TTL=1800
```

Detalles:

- Usa la API libre de **Open-Meteo** (no necesita clave ni cuenta).
- Las coordenadas se resuelven con la API de geocodificación y se cachean un
  día; las ciudades frecuentes están en una lista interna para no hacer
  ninguna petición extra.
- La respuesta se guarda en `storage/cache/weather/`. Si la API no responde,
  se sirve el último resultado guardado aunque esté viejo (degrada en vez de
  romper).
- Timeout de 4 segundos contra la API.

```bash
# Forzar la actualización de la caché
rm storage/cache/weather/*.json
```

## Instalar el widget

Desde `/admin/mods` → botón **Instalar Mod** → formulario en `/admin/mods/install`:

![Formulario de instalación de mods con diagnóstico del servidor](assets/images/instalar_widget.png)

El bloque **Diagnóstico del servidor** dice si el hosting puede descomprimir
ZIPs (extensión `zip`, permisos de escritura, límites de subida). Es lo primero
que hay que mirar si la instalación no extrae los archivos.

Una vez instalado, el mod aparece en la lista de mods instalados:

![Mod instalado en el panel](assets/images/widget_instalado.png)

Todavía figura como **Activo** o **Instalado** según se haya activado. Solo los
mods activos dibujan su widget.

## Línea de comandos

```bash
bin/console widget:order                                   # ver el orden del home
bin/console widget:order --zone=posts.sidebar              # ver el orden de Posts
bin/console widget:order --zone=page.comunidades.sidebar   # ver el orden de Comunidades
bin/console widget:order move mod_weather-widget up --zone=posts.sidebar
```

---

## Cómo funciona por dentro

### `App\Core\WidgetRegistry`

El servicio central (`app/Core/WidgetRegistry.php`):

Todos los métodos aceptan un último parámetro opcional `$zone` (por defecto
`home.sidebar`):

| Método | Qué hace |
|--------|----------|
| `getZones()` | Zonas disponibles (fijas + páginas instaladas activas) |
| `getWidgets(?string $zone)` | Widgets disponibles en la zona (tema + mods) con sus metadatos |
| `getEnabledKeys(?string $zone)` | Claves de los widgets activos en la zona |
| `toggle(string $key, ?string $zone)` | Activa/desactiva un widget en la zona |
| `getOrder(?string $zone)` | Calcula el orden final (guardado + anclas de los nuevos) |
| `getOrderedWidgets(?string $zone)` | Orden final con el HTML de los mods ya renderizado |
| `saveOrder(array $keys, ?string $zone)` | Guarda el orden en `settings` |
| `move(string $key, string $direction, ?string $zone)` | Sube o baja un widget un puesto |
| `getAdminZones()` | Datos de todas las zonas para el panel de administración |

Algoritmo de `getOrder()`:

1. Se parte del orden guardado en `settings` (ignorando widgets que ya no existen).
2. Los widgets que faltan se insertan según su `position`:
   - `first` → al principio
   - `before:X` → justo antes de `X`
   - `after:X` → justo después de `X`
   - `last` → al final
3. El desempate lo marca el `priority` (primero los del tema, luego los mods).

### Hooks con identificador

`HookManager::addAction()` acepta un `$id` (el slug de la extensión) y
`HookManager::getActionOutputs()` devuelve el HTML de **cada** callback por
separado, en vez de concatenado:

```php
$outputs = HookManager::getInstance()->getActionOutputs('posts.sidebar');
// [['id' => 'weather-widget', 'priority' => 20, 'html' => '<div class="widget">...'], ...]
```

`getActionOutputsFor($hook, $ids)` hace lo mismo pero solo ejecuta los ids
indicados, para no renderizar widgets desactivados en otras zonas.

Así cada widget se puede colocar donde haga falta.

### Las plantillas comparten el parcial

`extends/themes/default/templates/components/widget-zone.tpl`:

```smarty
{if !empty($sidebar_widgets)}
    {foreach $sidebar_widgets as $widget}
        {if $widget.type === 'theme' && !empty($widget.template)}
            {include file=$widget.template}
        {elseif !empty($widget.html)}
            {$widget.html nofilter}
        {/if}
    {/foreach}
{/if}
```

Se incluye en home, posts, perfil y en las plantillas de la página
Comunidades. Cada ruta/controlador pasa `sidebar_widgets` con la lista ordenada
de **su** zona:

- `routes/home/index.php` → `WidgetRegistry::HOME_ZONE`
- `PostController` → `WidgetRegistry::POSTS_ZONE`
- `ProfileController` → `WidgetRegistry::PROFILE_ZONE`
- `extends/pages/comunidades/route/index.php` → `WidgetRegistry::pageZone('comunidades')`

Para añadir widgets a otra página instalada basta con pedir
`getOrderedWidgets(WidgetRegistry::pageZone('slug-de-la-pagina'))` y
`{include file="components/widget-zone.tpl"}` en su plantilla.

---

## Instalar un mod: los hooks se registran solos

Al instalar un mod desde el panel, los hooks declarados en su `mod.json` se
registran en `hooks_register` automáticamente (`ExtensionRepository::syncHooks()`).

Antes esto **no** pasaba: el mod se instalaba pero nunca renderizaba porque sus
hooks no existían en la base. Si un mod antiguo quedó instalado sin hooks, se
pueden registrar a mano:

```sql
INSERT INTO bigbang_hooks_register
  (extension_id, hook_name, callback_class, callback_method, priority, is_filter, status)
VALUES
  (8, 'home.sidebar', 'Extends\\Mods\\Boletin\\Boletin', 'render', 15, 0, 1);
```

---

## Instalación: qué pasa si no se descomprime

### La instalación automática NO está desactivada por seguridad

El escáner (`ExtensionScanner`) analiza el código del paquete y **solo bloquea
la instalación si encuentra operaciones destructivas o escalada de privilegios**
(`DROP`, `TRUNCATE`, `UPDATE @members SET role/rank_id`...). Nunca bloquea la
extracción de archivos.

### El bug que se producía

La instalación fallaba en silencio cuando `ZipArchive::extractTo()` no podía
escribir (permisos del hosting). Peor: el código deducía el slug del mod con un
`glob()` sobre `extends/mods/*/mod.json`, es decir, **tomaba el primer mod que
encontraba en el disco**, no el que se acababa de instalar.

Resultado en un hosting con `extends/mods` no escribible:

1. `extractTo()` falla → no se extrae nada (no se avisaba).
2. El `glob()` encuentra el mod que ya estaba en el disco → devuelve ese slug.
3. Se crea/actualiza la fila de **ese** mod en la base → "aparece en los mods
   instalados" aunque el ZIP nuevo nunca se haya escrito.

Además, `syncHooks()` reemplazaba los hooks del mod encontrado por los del ZIP
nuevo → el mod antiguo se quedaba sin hooks.

### Cómo quedó

`app/Support/PackageExtractor.php` hace todo esto bien:

| Antes | Ahora |
|-------|-------|
| `extractTo()` sin verificar | Se verifica el resultado; si falla se reintenta archivo por archivo |
| Errores ignorados | Error claro en el panel + registro en el log |
| Slug deducido del disco | Slug deducido del **contenido del ZIP** |
| Carpeta destino ignorada | Se comprueba que exista y sea escribible |
| Se registraba en la base igual | Si la extracción falla, **no** se crea la fila en la base |

### Diagnóstico en el hosting

Desde el panel: `/admin/mods/install` → **Diagnóstico del servidor** (extensión
`zip`, carpeta destino, si es escribible, límites de subida).

Desde la consola:

```bash
bin/console extension:check
```

```
  Extension zip de PHP    Disponible
  upload_max_filesize     8M
  post_max_size           8M
  open_basedir            (sin restricción)
  extends/mods            Existe y es escribible
  extends/pages           Existe y es escribible
  extends/plugins         Existe y es escribible
  storage/logs            Existe y es escribible
```

### InfinityFree (y otros hostings con permisos restringidos)

Si `extends/mods` figura como **"Existe pero NO es escribible"**:

1. En el panel de InfinityFree: sección **Directorios** → `htdocs/extends` →
   permisos **777** (o "escribible"). Repetir con `extends/mods`,
   `extends/pages`, `extends/plugins` y `storage/logs`.
2. Reintentar la instalación.

Si aun así no se puede escribir, la alternativa es **subir la carpeta del mod
por FTP** a `extends/mods/<slug>/` y registrar el mod desde el panel: el
`mod.json` que se lee de disco y los hooks se registran igual, pero la fila
en la base se crea sola cuando el paquete se descomprime bien.

> La fila en la base **nunca** se crea si los archivos no están en el disco:
> es preferible que el mod no aparezca a que aparezca "instalado" y no
> funcione.

---

## Ejemplo completo: un widget en el medio

`extends/mods/boletin/`:

```
boletin/
├── Boletin.php
└── mod.json
```

```php
namespace Extends\Mods\Boletin;

final class Boletin
{
    public function render(): string
    {
        return '<div class="widget boletin-widget">...</div>';
    }
}
```

```json
{
    "name": "Boletin",
    "type": "mod",
    "hooks": [
        {
            "hook": "home.sidebar",
            "class": "Extends\\Mods\\Boletin\\Boletin",
            "method": "render",
            "label": "Boletín",
            "position": "before:top_users",
            "priority": 15
        }
    ]
}
```

Se empaqueta en `storage/downloads/boletin.zip` y se instala desde
`/admin/mods/install` (el escáner de seguridad lo analiza antes de instalar).

---

## Notas

- La clave de un widget de mod es `mod_` + slug. Si el slug tiene guiones, la
  clave también (`mod_weather-widget`).
- Si se desinstala un mod, su clave queda guardada en `settings`: si se
  reinstala, recupera su posición.
- `priority` sigue mandando en la **ejecución** del hook; `position` manda en
  la **visualización**.
