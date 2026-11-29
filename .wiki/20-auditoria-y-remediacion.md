# Auditoría de seguridad y remediación

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Registro de la auditoría realizada el **2026-11-21** sobre BigBang (código local y sitio desplegado en `https://bigbang.infinityfree.me`), con los problemas encontrados y las correcciones aplicadas.

> La propiedad del dominio se verificó con `/.well-known/verificacion.txt`.
> Hallazgos: **1 crítico, 5 altos, 8 medios y 4 bajos — los 18 reparados**.

---

## Resumen ejecutivo

La cadena más grave permitía a un **moderador** convertirse en **administrador** y tomar la cuenta admin en una sola petición: el rol `mod` tenía `admin.access`, todas las rutas `/admin` se protegían solo con ese permiso, no había comparación de niveles y el reset de contraseña devolvía la nueva contraseña en claro.

El segundo frente crítico era el **sistema de extensiones**: el escáner presentado como barrera de seguridad solo bloqueaba hallazgos `CRITICAL`, no detectaba `eval(`/`system(`/`exec(`/`assert(` por un error de regex y omitía archivos mayores de 2 MB. Como instalar una extensión ejecuta código PHP, cualquier moderador podía lograr RCE.

También se corrigió el bypass de 2FA por cookie remember-me, la ausencia de límite de intentos de login, un XSS almacenado en comunidades, un IDOR en notificaciones, la API rota que filtraba mensajes internos y la exposición pública de archivos de código y metadatos.

---

## Inventario de hallazgos

| ID | Hallazgo | CWE | Severidad | Estado |
|---|---|---|---|---|
| BB-01 | Moderador escala a admin y toma la cuenta admin | CWE-269, CWE-863 | Crítica |  Reparado |
| BB-02 | RCE por evasión del escáner de extensiones | CWE-693, CWE-94 | Alta |  Reparado |
| BB-03 | Bypass de 2FA mediante token remember-me | CWE-287 | Alta |  Reparado |
| BB-04 | Sin rate limiting / lockout en login y 2FA | CWE-307 | Alta |  Reparado |
| BB-05 | XSS almacenado en temas/respuestas de comunidades | CWE-79 | Alta |  Reparado |
| BB-06 | CSRF ausente en activación/verificación 2FA y logout | CWE-352 | Media |  Reparado |
| BB-07 | IDOR en notificaciones | CWE-639 | Media |  Reparado |
| BB-08 | Password reset no enlazado al usuario e inoperante | CWE-640 | Media |  Reparado |
| BB-09 | Exposición de código y ejecución HTTP de tooling | CWE-200, CWE-284 | Media |  Reparado |
| BB-10 | Error 500 filtraba mensajes internos | CWE-209 | Media |  Reparado |
| BB-11 | Endpoints API rotos | CWE-670 | Media |  Reparado |
| BB-12 | Enumeración de usuarios por timing y respuestas | CWE-208, CWE-204 | Media |  Reparado |
| BB-13 | reCAPTCHA v3 sin validar `score`/`action` | CWE-693 | Media |  Reparado |
| BB-14 | Ban/desactivación no revocaba sesiones | CWE-613 | Media |  Reparado |
| BB-15 | Cookie de sesión sin `Secure` por defecto | CWE-614 | Baja |  Reparado |
| BB-16 | Remember-me: cookie inválida revocaba otro dispositivo | CWE-613 | Baja |  Reparado |
| BB-17 | Instalador sin CSRF y `APP_ENV=development` | CWE-352, CWE-489 | Baja |  Reparado |
| BB-18 | Inclusión raw de `_Sidebar.tpl` en el dashboard | CWE-79 | Baja |  Reparado |

---

## Cambios principales por área

### Autorización (BB-01)

- `AuthService`: `roleLevel()`, `currentRoleLevel()`, `hasRoleLevel()` y `currentPermissions()`.
- `RequirePermission`: nuevo parámetro `minLevel` (403 si el rol no alcanza el nivel).
- `bootstrap/app.php`: middleware `middleware.superadmin` (`admin.access` + nivel ≥ 3).
- Usuarios, roles, rangos, ajustes, temas, menú, páginas, mods y plugins usan ese gate; el dashboard y la moderación de posts/categorías siguen disponibles para mods.
- `UserController` y `RoleController`: un principal solo gestiona objetivos de nivel **estrictamente inferior** y no puede otorgar permisos que no tiene.

### Extensiones (BB-02)

- Regex corregido; se detectan `eval(`, `system(`, `exec(` y `assert(`.
- `evaluate()` bloquea hallazgos `CRITICAL` **y** `HIGH`.
- Archivos > 2 MB → `CRITICAL` (antes se omitían).
- `$_GET`/`$_POST` añadidos como fuentes de exfiltración; detección de llamadas por variable (`$f($_GET['c'])`).
- `PackageExtractor::validateUpload()` y limpieza del directorio cuando el re-escaneo rechaza el paquete.
- Ver [15-auditoria-seguridad-extensiones](15-auditoria-seguridad-extensiones).

### Autenticación y recuperación (BB-03, BB-06, BB-08, BB-12, BB-14, BB-16)

- El remember-me no auto-autentica si 2FA está activo; los tokens se revocan al activar 2FA y la cookie se crea recién después del código.
- Rate limiting por usuario+IP e IP global, además de scopes para 2FA, reset y consultas AJAX.
- Password reset por `lookup_hash`, con correo SMTP y borrado de todas las filas pendientes del usuario.
- CSRF en 2FA y logout; mensajes de login unificados y verificación dummy para evitar enumeración por timing.
- Banear o desactivar cierra la sesión activa.
- Cookie remember-me por dispositivo (`id|userId|token`).
- Ver [06-auth-y-sesiones](06-auth-y-sesiones).

### Plantillas, API y servidor web (BB-05, BB-09, BB-10, BB-11, BB-18)

- Los cuerpos de comunidades se escapan con `escape:'html'|nl2br nofilter`.
- `.htaccess`: bloqueos reordenados antes de la regla de archivos existentes, más `<FilesMatch>` por nombre de archivo. `extends/` y `storage/` se excluyeron del bloqueo del rewrite porque son destinos de rewrites de assets/uploads (su bloqueo rompía el diseño); siguen protegidos por `extends/.htaccess` y la configuración del hosting.
- El handler global ya no muestra mensajes internos al visitante.
- API: `isLoggedIn()`, `$request->param('id')`, CSRF y códigos HTTP correctos.
- Sidebars del dashboard escapados.
- Ver [19-instalacion-y-despliegue](19-instalacion-y-despliegue).

---

## Lo que se descartó (con evidencia)

| Sospecha | Motivo |
|---|---|
| SQL injection | Consultas con `PDO::prepare + execute`; identificadores dinámicos con allowlists. |
| Zip Slip | `extractTo()` normaliza `..` y rutas absolutas en PHP 8.5; el fallback también las rechaza. |
| Fijación de sesión | Regeneración en login, remember-login y 2FA. |
| Tokens/hashes débiles | Argon2id, `random_bytes`, `password_hash`, `hash_equals`. |
| PII en perfiles | `memberToArray()` incluye email/IP pero la plantilla no los renderiza. |
| IDOR en posts/perfil | Se verifica propiedad o se usa el ID de la sesión. |
| SSRF / log injection | Sin URLs controladas ni interpolación de cabeceras. |

---

## Verificación

- `php -l` limpio en todo el código activo.
- **33/33 tests, 66 assertions** (regresiones del escáner, XSS, throttling y Mailer).
- Sitio en vivo: CSS/JS con **200**, archivos sensibles con **403**, archivo de verificación con **200**, API con **200/401**, 6 intentos registrados en `bigbang_login_attempts`.

## Notas operativas

1. Tras las pruebas, vaciar la tabla de intentos: `TRUNCATE TABLE <prefijo>login_attempts;` (`DELETE FROM ...` también funciona; `DROP TABLE ...` **no**).
2. Comentar `SESSION_SECURE=false` en el `.env` del hosting para que el flag `Secure` se derive de HTTPS.
3. Configurar SMTP (`MAIL_*`) para que llegue el correo de restablecimiento.
