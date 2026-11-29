# Comandos Disponibles

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## Scripts de `bin/`

Los scripts de `bin/` son ejecutables PHP con shebang. Se invocan desde la raíz
del proyecto:

```bash
php bin/<script>          # en Windows / Linux
./bin/<script>            # en Linux/macOS (tienen bit de ejecución)
```

### `bin/console` — Consola principal

Es el punto de entrada único. Todos los demás scripts de `bin/` lo invocan por
debajo.

```bash
php bin/console                       # Ver la lista de comandos
php bin/console migrate               # Ejecutar migraciones pendientes
php bin/console migrate:rollback      # Revertir la última migración
php bin/console migrate:status        # Ver el estado de las migraciones
php bin/console key:generate          # Generar una APP_KEY
php bin/console cache:clean           # Limpiar cache y plantillas compiladas
php bin/console db:reset              #  DROPEAR todas las tablas + migrar + seed
php bin/console serve [host] [port]   # Servidor de desarrollo
php bin/console extension:scan <ruta> # Analizar un paquete de extensión
php bin/console extension:check        # Revisar si el servidor permite instalar extensiones
php bin/console widget:order           # Ver el orden de los widgets del home
php bin/console widget:order move <clave> up|down  # Mover un widget
```

> `extension:check` revisa la extensión `zip` de PHP, los límites de subida y
> si `extends/mods`, `extends/pages` y `storage/logs` son escribibles. Es el
> primer comando para correr si la instalación de un mod no descomprime los
> archivos (típico en hostings con permisos restringidos como InfinityFree).
>
> `widget:order` muestra los widgets de la barra lateral del home (del tema y de
> los mods) y permite moverlos sin entrar al panel. Ver
> [Widgets y Posiciones](17-widgets-y-posiciones).

## Desde el panel (sin consola)

Los superadmins pueden crear extensiones en **/admin/extensions/create** y
elegir el tipo con las pestañas Mod / Plugin / Página. El formulario crea la
carpeta en `extends/{mods|plugins|pages}/{slug}/` y, si se marca la opción,
también genera el ZIP en `storage/downloads/`.

Después, en los listados `/admin/mods`, `/admin/plugins` y `/admin/pages` hay un
botón **ZIP** por extensión para crear/actualizar el paquete, y un enlace de
descarga cuando recién se generó. Así se puede distribuir una extensión que no
viene de GitHub sin tocar la consola ni el código.

La extensión PHP `zip` es necesaria para empaquetar. Si no está habilitada, el
panel lo avisa, crea la carpeta igual y el botón ZIP no aparece.

### `tools/create-extension.php` — Crear un mod, plugin o página (opcional)

```bash
php tools/create-extension.php mod mi-widget "Mi Widget"
php tools/create-extension.php page mi-pagina "Mi Página" --menu
php tools/create-extension.php plugin mi-plugin "Mi Plugin" --author="Tu Nombre"
```

Genera la carpeta en `extends/{mods|plugins|pages}/{slug}/` con el manifiesto,
la clase o la ruta/template, y un `migration/install.php` vacío. Opciones:
`--author`, `--description`, `--hook`, `--menu`, `--no-migration`, `--no-zip` y
`--force`. Si la extensión PHP `zip` está disponible, también deja el paquete en
`storage/downloads/{slug}.zip`.

Para armar el ZIP después en otra máquina:

```bash
php tools/build-packages.php mods mi-widget
```

### `tools/build-packages.php` — Regenerar los ZIP de prueba

```bash
php tools/build-packages.php
```

Reconstruye los paquetes de `storage/downloads/` a partir de las carpetas de
`extends/mods/`:

| ZIP | Contenido |
|-----|-----------|
| `weather-widget.zip` | Widget del clima (legítimo, instalable) |
| `demo-widget.zip` | Widget de prueba |
| `boletin.zip` | Ejemplo de widget en el medio de la barra lateral |
| `demo-plugin.zip` | Plugin de ejemplo |
| `exfil-widget.zip` | Widget malicioso de robo de cookies (para probar el bloqueo) |
| `weather-widget-payload.zip` | Widget con el payload de escalada de privilegios (para probar el bloqueo) |

> Los dos últimos salen de `storage/malicious-demo/` y `extends/mods/exfil-widget/`.
> Los maliciosos **no** se instalan: el escáner los bloquea.

### `bin/setup` — Configuración inicial

```bash
php bin/setup
```

Verifica: versión de PHP, extensiones requeridas, autoloader de Composer, `.env`,
`APP_KEY`, conexión a la base de datos y permisos de `storage/`.

### `bin/serve` — Servidor de desarrollo

```bash
php bin/serve              # 127.0.0.1:8080
php bin/serve 0.0.0.0 9000
```

Usa `bin/router.php` como script de routing, que resuelve las rutas limpias de
assets (`/{theme}/css/...`, `/system/...`) porque el servidor embebido de PHP no
soporta `.htaccess`.

> **Nota:** las URLs de assets se generan a partir de `APP_URL` en `.env`. Si
> sirves en un puerto distinto al de `APP_URL`, las URLs generadas seguirán
> apuntando al dominio configurado.

### `bin/migrate` — Atajo de migraciones

```bash
php bin/migrate           # run (por defecto)
php bin/migrate rollback
php bin/migrate status
```

### `bin/cache-clean`, `bin/db-reset`, `bin/key-generate`

Atajos que delegan en `bin/console`:

```bash
php bin/cache-clean
php bin/db-reset          #  pide confirmación escribiendo "si"
php bin/key-generate      # genera y guarda la APP_KEY en .env
```

### `bin/router.php` — Script de routing (interno)

No se ejecuta directamente. Lo usa `bin/serve` para resolver las rutas limpias
de assets antes de pasar la petición a `index.php`.

---

## Comandos de Composer

## Auditoría de Seguridad

> El registro de la auditoría de aplicación realizada en 2026-11-21 (hallazgos,
> correcciones y verificación) está en
> [20-auditoria-y-remediacion](20-auditoria-y-remediacion). Estos comandos
> cubren solamente las **dependencias**.

```bash
# Verificar vulnerabilidades en dependencias
composer security-check

# Lo mismo, incluyendo dependencias de desarrollo
composer security-check-dev
```

Equivalentes directos de Composer:

```bash
composer audit
composer audit --dev
```

## Reporte de Auditoría (JSON + HTML)

```bash
# Genera reporte detallado de auditoría (solo dependencias de producción)
composer audit:report

# Genera reporte incluyendo dependencias de desarrollo
composer audit:report-dev
```

El script `scripts/audit-report.php` genera:
- Archivo JSON con el resultado del auditoría
- Archivo HTML con reporte visual

## Instalación

```bash
# Instalar dependencias (desarrollo)
composer install:dev

# Instalar dependencias (producción, optimizado)
composer install:prod
```

## Actualización

```bash
# Actualizar todas las dependencias
composer update:packages

# Actualizar solo paquetes con parches de seguridad
composer update:security
```
