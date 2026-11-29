# Menú y Navegación

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

La barra de navegación del sitio se administra desde `/admin/menu`. Los items se
guardan en la tabla `menu_items` y se dibujan con el componente
`NavbarRenderer` (`app/Support/NavbarRenderer.php`).

## La lista de items

![Lista de items del menú](assets/images/navegacion.png)

| Columna | Qué es |
|---------|--------|
| **Etiqueta** | Texto que se ve en la barra |
| **URL** | Destino (`/posts`, `/admin`, ...) |
| **Icono** | Nombre del icono de Lucide (`home`, `file-text`, `image`, `star`, `shield`...) |
| **Padre** | Item del que cuelga (para los desplegables). Si está vacío, es de nivel principal |
| **Visibilidad** | `public`, `registered`, `rank` o `admin` |
| **Rango mínimo** | Para los items con visibilidad `rank` |
| **Estado** | Activo / inactivo |
| **Posición** | Orden dentro de su nivel (se cambia con las flechas ↑ ↓) |

Los items con **padre** se agrupan en un desplegable. En el ejemplo, "Crear Post"
cuelga de "Posts", por eso en la barra aparece "Posts ▾".

Los submenús iniciales se definen en `App\Support\DefaultMenu` y se cargan en
las instalaciones nuevas desde la migración `019`. En instalaciones ya
existentes los agrega la migración `031_add_default_submenus` (idempotente, no
duplica si ya los creaste a mano):

- **Posts ▾** → Crear post (`/posts/create`, registrados).
- **Admin ▾** → Usuarios, Posts, Categorías, Páginas, Mods, Plugins, Menú y
  Ajustes (todos con visibilidad `admin`).

![Barra de navegación del sitio](assets/images/visualizacion_navegacion.png)

## Crear un item

![Formulario de nuevo elemento de menú](assets/images/crear_menu.png)

Los campos obligatorios son **Etiqueta** y **URL**. El resto tiene valores por
defecto razonables:

| Campo | Por defecto | Nota |
|-------|-------------|------|
| Icono | `link` | Cualquier icono de [Lucide](https://lucide.dev/icons/) |
| Posición | `0` | Solo importa dentro del mismo padre |
| Visibilidad | `public` | `registered` = solo con sesión, `admin` = solo administradores, `rank` = a partir de un rango |
| Activo | Sí | Desactivado = no se dibuja |

## Reordenar

Las flechas **↑** y **↓** de cada fila cambian la `position` del item y del
vecino (intercambian sus posiciones). El orden se respeta en el dibujado de la
barra.

## Visibilidad por rango

Los items con visibilidad `rank` necesitan un rango mínimo. El usuario solo ve
el item si su rango (`rank_id`) es igual o superior al configurado.

Los roles y rangos se administran en `/admin/roles` y `/admin/ranks`.

## Items que aportan las páginas

Las páginas modulares pueden registrar sus propios items en la navegación al
instalarse. Se declara en el `page.json`:

```json
{
    "name": "Comunidades",
    "menu_items": [
        { "label": "Comunidades", "url": "/comunidades", "icon": "users" }
    ]
}
```

`PageController::registerNavbarItems()` los crea con `is_active = 0` (para que
no aparezcan solos) y **al desinstalar la página se borran todos los items con
ese prefijo de URL**.

## API interna

| Ruta | Método | Qué hace |
|------|--------|----------|
| `/admin/menu` | GET | Lista de items |
| `/admin/menu/new` | GET/POST | Crear item |
| `/admin/menu/edit/{id}` | GET/POST | Editar item |
| `/admin/menu/{id}/up` | POST | Subir un puesto |
| `/admin/menu/{id}/down` | POST | Bajar un puesto |
| `/admin/menu/{id}/toggle` | POST | Activar / desactivar |
| `/admin/menu/{id}/delete` | POST | Eliminar |

Todas las acciones POST validan el token CSRF.

## Filtrado en el frontend

`NavbarRenderer::getFilteredItems()` devuelve solo los items que el usuario
actual puede ver, respetando visibilidad, rango, estado y posición. El template
`layout/navbar.tpl` los dibuja con:

```smarty
{include file="navbar.tpl" items=$menu_items}
```

> La variable `$menu_items` la asigna `View::assignGlobalVariables()` de forma
> automática en todas las plantillas, así que no hay que pasar nada a mano.
