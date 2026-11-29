# Solución de problemas

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Errores frecuentes, su causa y la acción recomendada. Si el problema persiste,
revisá `storage/logs/php-YYYY-MM-DD.log` antes de abrir un issue.

---

## Base de datos

### `Incorrect integer value: '' for column 'min_rank_id'`

**Causa:** un `<select>` vacío envía `''` y MySQL estricto no lo acepta en una
columna `INT UNSIGNED NULL`. Afectaba al crear o editar ítems del menú.

**Solución:** actualizá `app/Repository/MenuRepository.php` (normaliza `''` a
`NULL` en `parent_id` y `min_rank_id`). Ya está corregido en el código actual;
si ves el error en el hosting, subí ese archivo.

### `Duplicate column name 'lookup_hash'`

**Causa:** la columna se agregó a mano en phpMyAdmin pero la migración `023`
nunca quedó registrada en la tabla `migrations`.

**Solución:** no volvas a ejecutar el `ALTER`. Asegurate de tener subidas las
migraciones `021`, `023` y `027`, registralas como aplicadas o ejecutá
`/upgrade.php` desde una copia de la BD. Ver [Actualización web](23-upgrade-web).

### `SQLSTATE[42S02] Base table or view not found`

**Causa:** faltan migraciones o el prefijo de tablas de `.env` no coincide con
la BD real.

**Solución:** corré `php bin/console migrate:status` y luego `migrate`, o usá
`/upgrade.php`. Ver [Comandos disponibles](11-comandos-disponibles).

---

## Extensiones y archivos

### `Class "ZipArchive" not found`

**Causa:** la extensión PHP `zip` no está habilitada.

**Solución:** activala en el panel del hosting o en `php.ini`. Mientras tanto:
- el panel oculta el botón **ZIP** y avisa en `/admin/extensions/create`;
- `tools/create-extension.php` crea la carpeta igual y muestra el aviso.

Ver [Comandos disponibles](11-comandos-disponibles).

### Un mod no se descomprime al instalar

**Causa:** permisos de `extends/mods/`, `extends/pages/` o `storage/logs/`.

**Solución:** ejecutá `php bin/console extension:check`. En InfinityFree hay que
marcar los directorios como escribibles (777) o subir la carpeta por FTP.
Ver [Auditoría de seguridad de extensiones](15-auditoria-seguridad-extensiones).

### No cargan los CSS/JS de una página instalable

**Causa:** los assets están en `extends/themes/default/assets` en vez de
`extends/pages/<slug>/assets`, o falta la rewrite `/pages/<slug>/css/...`.

**Solución:** moverlos a `extends/pages/<slug>/assets/css/<slug>.css` y
verificar el `.htaccess` raíz. El resolutor usa `currentPage`.
Ver [CSS y assets](09-css-y-assets) y [Página Comunidades](14-pagina-comunidades).

---

## Runtime

### Página en blanco o error 500 sin mensaje

**Causa:** error fatal no mostrado en producción.

**Solución:** leer `storage/logs/php-YYYY-MM-DD.log`. Si es un template, el
error incluye el nombre del `.tpl` y la línea.

### Al editar un post da 404 y la URL queda en `/posts/1`

**Causa:** el formulario envía `_method=PUT` (y el de borrado `_method=DELETE`),
pero el router solo veía `POST`. No existía esa ruta POST y caía en 404.

**Solución:** `App\Http\Request::method()` interpreta el override `_method`
para POST con `PUT`, `PATCH` o `DELETE`. Verificado: un `POST /posts/1` con
`_method=PUT` llega al handler `PUT /posts/1`.

### Un post abre como `/posts/1` en vez de `/posts/{slug}`

**Causa:** enlaces o redirects guardados con el ID.

**Solución:** `PostController::show()` acepta el ID: si no existe un post con
ese slug, busca por ID y redirige a `/posts/{slug}`. El formulario de edición
ya guarda y redirige con el slug real.

### El avatar se ve en el perfil pero desaparece en otras páginas

**Causa:** el `View` se construye durante el bootstrap, antes de iniciar la
sesión, así que el `$user` global quedaba en `null`. Perfil y Configuración
pasaban el usuario por separado; el resto de las páginas no.

**Solución:** `App\Http\View::render()` vuelve a calcular usuario, permisos y
menú en cada render (`refreshAuthState()`). Además, la ruta de home pasaba un
`$userData` armado a mano sin `avatarUrl`/`avatarFallback` y sobrescribía el
global; ahora usa `MemberFormatter::toArray($user)` como el resto del sitio.
Verificado con un test que despacha la ruta real `/`.

### Notificaciones en vivo no aparecen

**Causa:** SSE bloqueado por proxy o el polling no se inicializó.

**Solución:** verificar la consola del navegador y que
`assets/js/plugins/notifications-live.js` esté publicado. El sistema cae a
polling automáticamente. Ver [Notificaciones en tiempo real](12-notificaciones-en-tiempo-real).

### `robots.txt` o `sitemap.xml` muestran el dominio equivocado

**Causa:** se está sirviendo un archivo estático viejo o hay un proxy delante.

**Solución:** no existen archivos físicos: son rutas dinámicas. Borrar cualquier
`robots.txt`/`sitemap.xml` suelto y, si el `Host` viene detrás de proxy, definir
`seo.base_url` en `/admin/settings/seo`.
Ver [Instalación y despliegue](19-instalacion-y-despliegue).

---

## Pruebas y despliegue

### Fallan `ExtensionDownMigrationTest` o `CommunityTemplateSecurityTest`

**Causa:** la carpeta `extends/pages/comunidades/` está incompleta (faltan
`migration/`, `route/` o `templates/`).

**Solución:** restaurar la extensión completa desde el ZIP o desde Git. No borrar
esos directorios al mover los CSS.

### `composer validate` dice que el lock está desactualizado

**Causa:** cambió `composer.json` (por ejemplo `config.platform.php`).

**Solución:** ejecutar `composer update --lock --no-install`. No debería cambiar
versiones de paquetes.
