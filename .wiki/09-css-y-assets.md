# CSS y Assets en BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Estructura de assets

### Assets globales (`/assets/`)

```
assets/
├── css/
│   └── components/              # Componentes compartidos
├── js/
│   ├── dev.bundle.js            # Bundle principal
│   ├── register.js              # JS de registro
│   └── plugins/                 # Plugins JS
│       ├── helper.js
│       └── notifications.js
├── images/
│   └── social.png               # Imagen para social sharing
└── fonts/                       # Fuentes del sistema
    ├── Inter.woff2
    └── material-symbols-outlined.woff2
```

### Assets del tema (`extends/themes/default/assets/`)

```
extends/themes/default/assets/
├── css/
│   ├── fonts.css              # Fuentes (Inter, Material Icons)
│   ├── theme.css              # Variables CSS y theme
│   ├── layout.css             # Layout general
│   ├── home.css               # Página de inicio
│   ├── posts.css              # Posts (lista)
│   ├── post-view.css          # Vista de post individual
│   ├── auth.css               # Login/Register
│   └── dev.plugins.css        # Plugins
├── js/
│   └── theme.js               # Toggle dark/light
└── images/
    └── (imágenes del tema)
```

### Temas hijos (child themes)

Un tema con `"child": "default"` en `.theme.json` puede overridear
`assets/css/theme.css`. El active theme se lee de `settings.app.theme`; el
`<head>` genera la URL con ese nombre (`/child-example/css/theme.css`) y la
rewrite del `.htaccess` la resuelve dentro de `extends/themes/<tema>/assets/`.

La resolución de **cualquier asset** (CSS, JS, imágenes, fuentes) sigue esta
cadena: **tema hijo → tema padre → `/assets/` global**. Así, si el hijo no tiene
`images/favicon.ico` pero el padre sí, se sirve `/default/images/favicon.ico`;
si ninguno de los dos lo tiene, se usa `/assets/images/...`. Esto aplica también
a favicons y fuentes preload.

En `/admin/temas/{tema}/detalle` se muestra ahora el archivo CSS resuelto, su
URL pública y las primeras líneas del contenido, para distinguirlo del
`theme.css` del padre. Los colores de la tarjeta salen de `.theme.json`, así que
si cambiás el primary en el CSS también actualizalo en el manifest.

## URLs limpias de assets (rewrite)

Las URLs públicas de assets usan rutas limpias:

- **Tema**: `/{theme}/css/posts.css` → `extends/themes/{theme}/assets/css/posts.css`
- **Sistema (dashboard)**: `/system/css/...` → `resources/system/dashboard/assets/css/...`

Las reglas están en `.htaccess`:

```apache
RewriteCond %{DOCUMENT_ROOT}/extends/themes/$1/assets/$2/$3 -f
RewriteRule ^([^/]+)/(css|js|images|img|fonts)/(.*)$ extends/themes/$1/assets/$2/$3 [L]

RewriteCond %{DOCUMENT_ROOT}/resources/system/dashboard/assets/$1 -f
RewriteRule ^system/(.*)$ resources/system/dashboard/assets/$1 [L]
```

Los handlers Smarty (`{styles}`, `{scripts}`, `{assets}`) y `App\Support\Html::asset()` generan estas URLs automáticamente.

## Cómo se cargan

En `base-head.tpl`:

```smarty
{styles files=["fonts.css","theme.css","layout.css","dev.plugins.css","{$currentPage|default:'home'}.css"]}
{scripts files=["dev.bundle.js","theme.js"] defer=true module=true}
```

**Nota:** El CSS de la página actual se carga automáticamente basándose en `$currentPage`.

## Variables CSS (theme.css)

```css
:root {
    --color-bg: #0D1117;
    --color-surface: #2B2F36;
    --color-text: #E6EDF3;
    --color-primary: #2F81F7;
    --color-secondary: #8B949E;
    --color-border: #363B44;
    --radius: 8px;
    --shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}
```

## Crear CSS para una página

1. Crear el archivo CSS con el nombre de la página:

```
extends/themes/default/assets/css/mi-pagina.css
```

2. Asegurar que `$currentPage` tenga el nombre correcto en el controller:

```php
$this->render($response, 'mi-pagina/index', [
    'title' => 'Mi Página',
    'currentPage' => 'mi-pagina',  // ← Esto carga mi-pagina.css
]);
```

3. El CSS se carga automáticamente.

## CSS para includes (parciales)

Para templates parciales que no tienen `$currentPage` propio, crear CSS con nombre específico:

```
extends/themes/default/assets/css/latest_posts.css
```

Y cargarlo manualmente en el template padre o en `base-head.tpl`.

## Lucide Icons

Los iconos de Lucide están descargados localmente en `/assets/css/lucide.css`:

```smarty
<i class="icon-nombre"></i>
```

Algunos iconos útiles:

| Icono | Uso | Clase |
|-------|-----|-------|
| `file-text` | Posts | `icon-file-text` |
| `eye` | Vistas | `icon-eye` |
| `message-circle` | Comentarios | `icon-message-circle` |
| `star` | Puntos/favoritos | `icon-star` |
| `tag` | Tags | `icon-tag` |
| `user` | Usuario | `icon-user` |
| `settings` | Configuración | `icon-settings` |
| `pencil` | Editar | `icon-pencil` |
| `trash-2` | Eliminar | `icon-trash-2` |
| `plus` | Agregar | `icon-plus` |
| `search` | Buscar | `icon-search` |
| `arrow-left` | Volver | `icon-arrow-left` |
| `calendar` | Fecha | `icon-calendar` |
| `bell` | Notificaciones | `icon-bell` |
| `mail` | Mensajes | `icon-mail` |
| `heart` | Like | `icon-heart` |
| `home` | Inicio | `icon-home` |
| `menu` | Menú | `icon-menu` |
| `log-out` | Cerrar sesión | `icon-log-out` |
| `shield` | Admin | `icon-shield` |
