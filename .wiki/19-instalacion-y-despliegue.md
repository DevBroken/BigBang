# Instalación y Despliegue

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Guía práctica para instalar BigBang en desarrollo, en producción y en hostings donde no se pueden ejecutar comandos de Composer.

## Requisitos mínimos

- PHP `8.3` o superior
- Composer (solo para desarrollo o para preparar el paquete de producción)
- MySQL o MariaDB
- Extensiones PHP:
  - `pdo`
  - `pdo_mysql`
  - `mbstring`
  - `json`
  - `openssl`
  - `fileinfo`

### Windows y Linux

El código PHP es portable: las rutas se construyen con `/` o con
`DIRECTORY_SEPARATOR`, y el extractor de ZIP normaliza `\` a `/`. Los tests de
`PackageExtractorPathTest` verifican la contención de rutas en ambos sistemas.

- Los scripts de `bin/` son PHP con shebang (`#!/usr/bin/env php`). En Windows
  ejecutalos como `php bin/console migrate` (el shebang se ignora); en Linux
  también podés hacer `./bin/console migrate` si tienen permiso de ejecución.
- `.gitattributes` fuerza `eol=lf`, así que un clone en Windows no introduce
  CRLF en el diff.
- `composer.json` fija la plataforma a PHP `8.3.0`, coherente con el mínimo
  real; el lock fue regenerado sin cambiar versiones de paquetes.
- `.htaccess` es para Apache. En Nginx usá el config documentado; en IIS
  necesitás un `web.config` propio (no incluido).

## Variables de entorno

El proyecto usa `.env`, pero **`.env.example` es una plantilla con placeholders** (`@APP_URL`, `@APP_KEY`, `@DRIVER`, `@HOST`, etc.).

El instalador web (`/install`) se encarga de:
- leer `.env.example`
- reemplazar los placeholders con los datos ingresados
- generar el `.env` final

Por eso, en una instalación normal **no hace falta editar `.env` manualmente antes de usar el wizard**. Basta con dejar `.env.example` tal como está.

Si no se usa el instalador, entonces sí hay que crear `.env` manualmente reemplazando todos los placeholders.

La clave de aplicación también puede generarse con:

```bash
bin/console key:generate
```

## Desarrollo local

1. Clonar el repositorio:

```bash
git clone https://github.com/DevBroken/BigBang.git
cd BigBang
```

2. Instalar dependencias de desarrollo:

```bash
composer install:dev
```

3. No modificar `.env.example` si se usará el wizard `/install`: ya viene con `APP_ENV=development` y los placeholders necesarios.

Si no se usa el wizard, crear `.env` manualmente:
```bash
cp .env.example .env
```
y reemplazar los placeholders `@...`. En desarrollo se puede mantener:
```env
APP_ENV=development
APP_DEBUG=true
```

4. Ejecutar migraciones:

```bash
bin/console migrate
```

5. Iniciar servidor de desarrollo:

```bash
bin/console serve
```

6. Abrir el navegador en la URL indicada por el servidor.

## Producción

1. Clonar o descargar el proyecto en el servidor o en una máquina local de preparación.

2. Instalar solo dependencias de producción:

```bash
composer install:prod
```

3. No modificar `.env.example` si se usará el wizard `/install`.

   Si no se usará el wizard, crear `.env` manualmente a partir de `.env.example`, reemplazando los placeholders y usando valores de producción:

```env
APP_ENV=production
APP_DEBUG=false
```

No dejes `APP_ENV=development` ni `APP_DEBUG=true` en producción.

4. Ejecutar migraciones:

```bash
bin/console migrate
```

5. Verificar permisos de escritura en:

```text
storage/cache
storage/cache/cache
storage/logs
storage/sessions
storage/uploads
storage/uploads/avatars
storage/uploads/covers
```

6. Limpiar cache si es necesario:

```bash
bin/console cache:clean
```

7. Configurar el servidor web para que el front controller sea `index.php`.

## Instalación con el wizard `/install`

BigBang incluye un instalador web en:

```text
https://tusitio.com/install
```

El wizard realiza:

1. Bienvenida y aceptación de licencia.
2. Verificación de PHP, extensiones y permisos.
3. Configuración y prueba de conexión a base de datos.
4. Datos del sitio: título, URL, email y captcha opcional.
5. Creación del usuario administrador.
6. Generación de `.env`, ejecución de migraciones y creación del primer usuario.

Al finalizar, se crea:

```text
storage/.installed
```

Ese archivo marca que la instalación ya fue completada.

El wizard valida el token CSRF en cada paso y fuerza `APP_ENV=production` en el
`.env` generado (la plantilla `.env.example` sigue viniendo con `development`
para trabajo local), de modo que `display_errors` no queda activo en producción.

### Migración 024 en hosting sin SSH

Si no podés ejecutar `bin/console migrate`, creá la tabla de seguidores de temas
desde phpMyAdmin (reemplazá `bb_` por tu prefijo):

```sql
CREATE TABLE IF NOT EXISTS `bb_community_topic_follows` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY `uk_topic_user` (`topic_id`, `user_id`),
  INDEX `idx_ctf_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Sin esta tabla, las comunidades siguen funcionando pero «Seguir tema» no guarda
ni notifica. Las migraciones 022 y 023 (login y reset) están en
`database/migrations/` con el mismo patrón.

Para mensajes están las migraciones 027 (`privacy_messages` en `member_config`)
y 028 (`rate_limits`). Sin la 027 todos pueden escribir; sin la 028 no hay límite
de envío, pero nada se rompe.

### Correo de restablecimiento

El reset de contraseña envía el enlace mediante `app/Support/Mailer.php`, que
usa las variables `MAIL_*` de `.env.example`:

```env
MAIL_HOST=smtp.tuproveedor.com
MAIL_PORT=587
MAIL_USERNAME=tu-usuario
MAIL_PASSWORD=tu-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@tudominio.com
MAIL_FROM_NAME=BigBang
```

Sin SMTP configurado el formulario muestra el mensaje genérico de siempre (para
no revelar si el email existe), pero no se envía ningún correo.

### Cookie de sesión Secure

Si `SESSION_SECURE` no está definida, BigBang deriva el flag `Secure` de HTTPS.
En instalaciones antiguas conviene **comentar o borrar** esta línea del `.env`:

```env
# SESSION_SECURE=false
```

Así se evita que la cookie viaje sin el atributo `Secure`.

### SEO: robots y sitemap dinámicos

Ya **no hay archivos `robots.txt` ni `sitemap.xml` en el repo**. Ambos son
rutas registradas en `routes/web.php` y se generan en cada pedido desde
`App\Support\SeoService`. La URL base se toma del `Host` del request y del
esquema (HTTPS / `X-Forwarded-Proto`), así que funciona igual en local, en la
demo y en cualquier dominio nuevo: **no hay que regenerar nada**.

- `/robots.txt` → `text/plain`, `Allow: /` + rutas privadas bloqueadas.
- `/sitemap.xml` → `application/xml`, 8 páginas públicas fijas + hasta 500
  posts publicados (slug y `published_at`), deduplicados.

Los ajustes están en **/admin/settings/seo** (pestaña SEO; migración `029`).
Las pestañas son rutas reales: `/admin/settings` (General), `/admin/settings/seo`,
`/admin/settings/registro`, `/admin/settings/security`, `/admin/settings/points`,
`/admin/settings/home` y `/admin/settings/mantenimiento`.


| Ajuste | Default | Para qué sirve |
|--------|---------|----------------|
| `seo.base_url` | vacío | Forzar dominio si hay proxy inverso. Vacío = detectar del request. |
| `seo.robots_enabled` | `1` | Servir o no `/robots.txt` (404 si está apagado). |
| `seo.robots_disallow` | lista de rutas privadas | Una ruta por línea; se ignoran valores que no empiecen con `/`. |
| `seo.sitemap_enabled` | `1` | Servir o no `/sitemap.xml`. |
| `seo.sitemap_include_posts` | `1` | Incluir posts publicados. |
| `seo.sitemap_posts_limit` | `500` | Tope de posts (1–1000). |
| `seo.sitemap_extra_urls` | vacío | URLs adicionales, una por línea (solo mismo dominio). |

La pestaña **General** de `/admin/settings` incluye **Comprimir HTML**
(`app.minify_html`, migración `038`). Está activo por defecto en producción;
desactivarlo sirve para depurar el HTML. En `APP_ENV=development` nunca se
comprime, sin importar el ajuste.

La pestaña **Fotos** de `/admin/settings/fotos` define el backend de imágenes
(servidor propio, Imgur o Cloudinary). Ver [Fotos](24-fotos).

El campo `app.google_analytics_id` de la pestaña SEO se guarda en ajustes y se
inyecta en el `<head>` de las páginas públicas (`layout/base-head.tpl`) como
snippet de `gtag.js`. Solo se aceptan IDs `G-…`, `UA-…` o `GTM-…`; cualquier
otro valor se descarta. Las páginas de auth y el dashboard no cargan Analytics.

Para verificaciones de dominio (Search Console, Bing, Yandex, etc.) existe
`seo.verification_tags` (migración `030`). Se edita en **/admin/settings → SEO**
con una etiqueta por línea y formato `nombre=contenido`, por ejemplo:

```
google-site-verification=abc123_XYZ
msvalidate.01=token-abc
```

`SeoService::verificationTags()` valida nombre (`[a-z0-9_.:-]`) y contenido
(sin `<`, `>`, comillas ni saltos de línea), limita a 20 etiquetas y el layout
público las imprime como `<meta name="…" content="…">`. No se acepta HTML libre,
así que el panel no puede inyectar scripts.

Los `Host` con caracteres inválidos no se reflejan: se cae a `APP_URL` y, si
tampoco, a `localhost`. El layout público incluye el skip link `#main-content`.

> No pongas en el sitemap rutas que no existen: `/categories` y `/comunidades`
> están en el footer pero hoy no tienen controlador público, por eso se
> excluyeron de la lista fija.

### `.htaccess` y assets del tema

Los bloqueos de directorios del `.htaccess` raíz van **antes** de la regla que
permite archivos existentes. Por ese motivo `extends/` y `storage/` no se
incluyen en esa lista: son destinos de rewrites internas de assets y uploads, y
bloquearlos provocaba que el sitio cargara sin CSS/JS. Su protección depende de
`extends/.htaccess` y de la configuración del hosting.

### Nginx en vez de Apache

En Nginx **no se usa `.htaccess`**: todo va en el bloque `server`. Este es el
equivalente a las reglas anteriores (ajustá `root`, `server_name` y el socket de
PHP-FPM):

```nginx
# /etc/nginx/snippets/bigbang-security-headers.conf
add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
```

```nginx
server {
    listen 80;
    server_name tusitio.com;
    root /var/www/bigbang;
    index index.php;

    autoindex off;

    include snippets/bigbang-security-headers.conf;

    # Verificación de propiedad / SSL: ^~ evita que caiga en el bloqueo de ocultos
    location ^~ /.well-known/ {
        try_files $uri =404;
    }

    # Archivos ocultos (.env, .git, .htaccess, ...)
    location ~ /\. {
        return 404;
    }

    # Directorios internos (ANTES del handler de PHP)
    location ~ ^/(vendor|app|config|bootstrap|database|routes|resources|bin|scripts|tools|tests|storage|\.old)(/|$) {
        return 403;
    }

    # Código fuente de extensiones: solo se sirven assets
    location ~* ^/extends/.*\.(php|tpl|json|md|yml|yaml|sql|sh)$ {
        return 403;
    }

    # Archivos sensibles de la raíz
    location ~* ^/(\.env|composer\.json|composer\.lock|README\.md|phpunit\.xml(\.dist)?|devbroken\.php)$ {
        return 403;
    }

    # Uploads: /uploads/... -> storage/uploads/...
    location ^~ /uploads/ {
        location ~ \.php$ { return 403; }   # nunca ejecutar PHP subido
        rewrite ^/uploads/(.*)$ /storage/uploads/$1 break;
        try_files $uri =404;
        add_header Cache-Control "public, max-age=2592000" always;
        include snippets/bigbang-security-headers.conf;
    }

    # Assets del tema: /default/css/... -> extends/themes/default/assets/css/...
    # Capturas con nombre para que $1 no sea sobrescrito por otro regex.
    location ~ ^/(?<theme>[^/]+)/(?<kind>css|js|images|img|fonts)/(?<file>.*)$ {
        try_files $uri /extends/themes/$theme/assets/$kind/$file =404;
        add_header Cache-Control "public, max-age=31536000, immutable" always;
        include snippets/bigbang-security-headers.conf;
    }

    # Assets del dashboard: /system/... -> resources/system/dashboard/assets/...
    location ^~ /system/ {
        rewrite ^/system/(.*)$ /resources/system/dashboard/assets/$1 break;
        try_files $uri =404;
        add_header Cache-Control "public, max-age=31536000, immutable" always;
        include snippets/bigbang-security-headers.conf;
    }

    # SSE de notificaciones: sin buffering, si no los eventos no llegan hasta
    # que el stream cierra. ElPHP ya envía X-Accel-Buffering: no como defensa.
    location = /api/notifications/stream {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # ajustar versión
        fastcgi_buffering off;
        proxy_buffering off;
    }

    # PHP-FPM (después de los bloqueos)
    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # ajustar versión
    }

    # Front controller
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}
```

> **Windows / Laragon:** no existe `/run/php/php8.3-fpm.sock`. Reemplazá
> `fastcgi_pass` por `php_upstream` (el upstream que trae Laragon) o por
> `127.0.0.1:9000`, y creá el archivo `conf/snippets/bigbang-security-headers.conf`
> con las cuatro cabeceras antes de recargar Nginx. Sin ese snippet, Nginx no
> arranca: `include ... failed (2: No such file or directory)`.

Notas importantes:

- El `include` del snippet se repite dentro de los `location` que fijan
  `Cache-Control`. Si no se repite, esas respuestas **no llevan las cabeceras de
  seguridad**, porque un `add_header` en un `location` anula los heredados.
- No se usa `expires`: ya que estamos fijando `Cache-Control` a mano, agregarlo
  generaría la cabecera dos veces.
- `resources/` sí puede bloquearse en Nginx (a diferencia de Apache) porque el
  rewrite de `/system/` usa `break` y no vuelve a evaluar los `location`.
  `extends/` y `storage/` **no** se bloquean en la lista de directorios por lo
  explicado arriba; `extends/` se protege con su regla de extensiones.
- Si el sitio va solo por HTTPS, podés sumar
  `add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;`
  al snippet (y redirigir el `server` del puerto 80).

## Hosting compartido sin Composer ni SSH

En hostings donde no se pueden ejecutar comandos, prepara el proyecto en tu máquina local y súbelo por FTP/SFTP.

### Paso 1: preparar el proyecto localmente

```bash
composer install:prod
```

Esto genera la carpeta `vendor/` con las dependencias necesarias.

### Paso 2: preparar `.env`

Si el hosting permite abrir `/install`, sube también `.env.example` sin modificarlo. El wizard generará `.env`.

Si no se puede usar el wizard, crea `.env` manualmente a partir de `.env.example`, reemplazando todos los placeholders:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tudominio.com
APP_KEY=clave_generada_de_32_caracteres_o_mas
DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nombre_bd
DB_USERNAME=usuario_bd
DB_PASSWORD=clave_bd
DB_CHARSET=utf8mb4
DB_TABLE_PREFIX=bb_
```

### Paso 3: subir archivos

Sube todo el proyecto, incluyendo:

- `app/`
- `bootstrap/`
- `config/`
- `database/`
- `extends/`
- `index.php`
- `vendor/`
- `.htaccess`
- `.env`

No subas archivos innecesarios de desarrollo si no son necesarios, pero `vendor/` sí es obligatorio.

### Paso 4: permisos

Asegura que estas carpetas sean escribibles:

```text
storage/cache
storage/cache/cache
storage/logs
storage/sessions
storage/uploads
storage/uploads/avatars
storage/uploads/covers
```

En muchos hostings compartidos esto se hace desde el panel de archivos o FTP con permisos `755` o `775`.

### Paso 5: ejecutar instalación

Abre en el navegador:

```text
https://tudominio.com/install
```

El wizard se ejecuta por web, por lo que **no requiere SSH ni Composer**. Él mismo prueba la conexión, ejecuta migraciones y crea el usuario administrador.

Si el hosting bloquea el wizard o alguna parte de la instalación, entonces no se puede completar la instalación automática. En ese caso:

1. Crea la base de datos desde el panel del hosting.
2. Si tienes acceso a PHP CLI, ejecuta:
   ```bash
   bin/console migrate
   ```
3. Si no tienes PHP CLI, importa manualmente las migraciones SQL desde phpMyAdmin o el gestor de base de datos del hosting.
4. Crea el usuario administrador desde la base de datos o mediante un seed SQL, si tu hosting lo permite.
5. Verifica que exista `storage/.installed`.

En hostings muy restrictivos, lo recomendable es usar un hosting que permita ejecutar PHP por web y crear bases de datos MySQL/MariaDB, ya que BigBang depende del wizard o de migraciones para inicializar su esquema.

### Paso 6: verificar instalación

Comprueba que exista:

```text
storage/.installed
```

Si no existe, el sistema puede redirigir nuevamente al instalador.

## Despliegue de mods, páginas y widgets

La instalación de extensiones desde el panel puede fallar en hostings con permisos restringidos, por ejemplo InfinityFree.

Si la instalación automática no extrae archivos:

1. Subir la carpeta de la extensión por FTP a:
   ```text
   extends/mods/<slug>/
   extends/pages/<slug>/
   extends/plugins/<slug>/
   ```
2. Registrar la extensión desde el panel de administración.
3. Verificar el bloque de diagnóstico del servidor mostrado en el instalador.

## Checklist de producción

- [ ] PHP 8.3 o superior
- [ ] Extensiones requeridas instaladas
- [ ] `.env` configurado
- [ ] `APP_KEY` definida
- [ ] Base de datos creada
- [ ] Migraciones ejecutadas
- [ ] `storage/.installed` creado
- [ ] Permisos de `storage/` correctos
- [ ] `composer install:prod` ejecutado
- [ ] Cache limpio
- [ ] `.htaccess` activo (y accesible `/default/css/theme.css`)
- [ ] Usuario administrador creado
- [ ] Tabla `<prefijo>login_attempts` creada (migración 022)
- [ ] Tabla `<prefijo>community_topic_follows` creada (migración 024, si usás comunidades)
- [ ] Columna `lookup_hash` en `<prefijo>password_resets` (migración 023)
- [ ] `SESSION_SECURE` comentada o derivada de HTTPS
- [ ] `MAIL_*` configurado si se quiere usar el reset de contraseña
- [ ] `/composer.json` y `/bin/console` devuelven 403
- [ ] `/api/notifications/count` devuelve JSON, no un error 500

## Comandos útiles

```bash
# Migraciones
bin/console migrate
bin/console migrate:status
bin/console migrate:rollback

# Base de datos
bin/console db:reset

# Cache
bin/console cache:clean

# Clave de aplicación
bin/console key:generate

# Servidor de desarrollo
bin/console serve

# Verificación de entorno
bin/setup
```

## Notas importantes

- `.env.example` no debe editarse en una instalación normal: el wizard lo usa como plantilla.
- `vendor/` debe existir en producción. Si el hosting no tiene Composer, súbelo por FTP/SFTP.
- `storage/.installed` indica que la instalación terminó correctamente.
- Las migraciones deben ejecutarse antes de usar el sistema.
- Los permisos de `storage/` son críticos para cache, logs, sesiones y subidas.