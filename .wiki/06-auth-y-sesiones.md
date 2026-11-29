# Autenticación y Sesiones

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

## AuthService

El servicio de autenticación maneja login, logout y sesiones:

```php
use App\Auth\AuthService;

// Verificar si está logueado
if ($this->auth->isLoggedIn()) {
    // ...
}

// Obtener ID del usuario
$userId = $this->auth->userId();

// Login (el controller ya validó CSRF; acepta usuario o email)
$result = $this->auth->login($username, $password, $remember);

// Estado del rol y controles de jerarquía (útiles en panel admin)
$this->auth->currentRoleLevel();
$this->auth->hasRoleLevel(3);

// Logout
$this->auth->logout();
```

## Middleware RequireSession

Proteger rutas que requieren sesión activa:

```php
use App\Http\Middleware\RequireSession;

$requireSession = $container->get(RequireSession::class);

$router->get('/cuenta', [CuentaController::class, 'index']);
$router->middleware('GET', '/cuenta', $requireSession);
```

## En Controllers

```php
public function store(Request $request, Response $response): void
{
    if (!$this->auth->isLoggedIn()) {
        $response->redirect('/login');
        return;
    }

    $userId = $this->auth->userId();
    // ...
}
```

## En Templates

```smarty
{if $isLoggedIn}
    <a href="/cuenta">Mi cuenta</a>
    <a href="/logout">Salir</a>
{else}
    <a href="/login">Iniciar sesión</a>
    <a href="/register">Registrarse</a>
{/if}

{* Datos del usuario *}
{if $user}
    <p>Hola, {$user.username}</p>
{/if}
```

## Rutas de autenticación

Están en `routes/auth/index.php`:

| Ruta | Método | Descripción |
|------|--------|-------------|
| `/login` | GET/POST | Login |
| `/login/2fa` | GET/POST | Verificación del segundo factor |
| `/register` | GET/POST | Registro |
| `/logout` | **POST** | Cerrar sesión (requiere `_token`) |
| `/forgot-password` | GET/POST | Solicitar enlace de recuperación |
| `/reset-password` | GET/POST | Restablecer contraseña con el token |

## Login: email o usuario

El campo acepta **email o nombre de usuario**:

```php
$member = $this->members->findByUsername($identifier);

if ($member === null && str_contains($identifier, '@')) {
    $member = $this->members->findByEmail($identifier);
}
```

El error es **genérico** en ambos casos (`Email/Contraseña incorrecta`) para no
revelar si una cuenta existe (enumeración de usuarios).

## Límite de intentos (rate limiting)

`app/Auth/LoginThrottle.php` usa la tabla `<prefijo>login_attempts` y los settings
`security.login_attempts` (5) y `security.lockout_duration` (30 minutos).

Los scopes son independientes:

| Scope | Clave | Para qué |
|-------|-------|----------|
| `login` | identificador + IP | Intentos de contraseña |
| `ip` | IP del servidor (`REMOTE_ADDR`) | Bloqueo global por IP |
| `2fa` | usuario + IP | Código TOTP / backup codes |
| `reset` | token de reset | Fuerza bruta del enlace |
| `lookup` | IP | Endpoints `check-username` / `check-email` (límite 30) |

Helper público en `AuthService`:

```php
$this->auth->authIsLocked('login', $subject);
$this->auth->authRecordFailure('login', $subject);
$this->auth->authClearThrottle('login', $subject);
$this->auth->clientIp(); // REMOTE_ADDR, no headers spoofables
```

Si la tabla aún no existe, el throttle **falla en abierto** (no rompe el login).
El código collisiona con `hash('sha256', scope . '|' . subject)`, así que no se
guardan IPs ni usuarios en claro.

La enumeración por timing también está mitigada: cuando el usuario no existe se
ejecuta una verificación dummy con un hash bcrypt fijo, y los mensajes de
"cuenta no activada" / "baneada" se unificaron al mensaje genérico.

## 2FA y remember-me

- Todo cambio de 2FA (`enable`, `verify`, `disable`) valida `_token` y responde 403 si falla.
- Activar 2FA **revoca** todos los remember tokens y la cookie: un token emitido antes no puede saltarse el segundo factor.
- `loginWithRememberToken()` no auto-autentica si `twoFactorEnabled`.
- La cookie remember-me se crea solo **después** de verificar el código 2FA y usa el formato `id|userId|token`, de modo que una cookie inválida no revoca el token de otro dispositivo.

## Recuperación de contraseña

- El token se guarda con `password_hash` y su hash SHA-256 en `lookup_hash` (migración `023`).
- `resetPassword()` busca por `lookup_hash` —ya no compara contra la fila más reciente de toda la tabla— y borra todas las filas pendientes del usuario tras el éxito.
- El correo lo envía `app/Support/Mailer.php` con las variables `MAIL_*` del `.env`. Sin SMTP configurado el mailer retorna `false` sin lanzar excepciones (y el formulario igual muestra el mensaje genérico por seguridad).

## Ban y cookie Secure

- `AuthService::user()` cierra la sesión si el miembro está inactivo o baneado: el ban surte efecto en el próximo request.
- Si `SESSION_SECURE` no está definida, el flag `Secure` se deriva de HTTPS. **En instalaciones existentes hay que comentar la línea `SESSION_SECURE=false` del `.env`** para activar este comportamiento.

## CSRF en renders de error (importante)

**Todo render que muestre `errors` DEBE pasar `csrf`.**

```php
$this->render($response, 'login', [
    'title' => 'Iniciar Sesión',
    'currentPage' => 'login',
    'errors' => $result['errors'],
    'old' => $request->all(),
    'csrf' => $this->csrf->generate(),   // ← obligatorio
]);
```

Si se omite, el `<input name="_token">` queda **vacío** en la página de error.
El usuario que se equivoca en una letra, pulsa "Enviar" de nuevo y recibe
"Token CSRF inválido". Peor: al recargar (Ctrl+R / F5), el navegador **restaura
los valores del formulario** (incluido el `_token` vacío) encima del token
nuevo, así que ni siquiera recargar solutiona el problema.

> Para detectarlo rápido:
> ```bash
> php -r '/* buscar renders con errors pero sin csrf */
> ```
> Regla: si el array del render tiene `'errors'`, debe tener `'csrf'`.

---

## Protección anti-spam (Captcha)

Se configura en `/admin/settings` → pestaña **Registro**.

| Proveedor | Site Key | Secret Key |
|-----------|----------|------------|
| `none` | — | — |
| `recaptcha` | Google reCAPTCHA v3 | Google reCAPTCHA v3 |
| `hcaptcha` | hCaptcha | hCaptcha |
| `turnstile` | Cloudflare Turnstile | Cloudflare Turnstile |

Las claves se guardan en `settings`, grupo `registration`:

| Clave | Tipo | ¿Pública? |
|-------|------|-----------|
| `captcha_provider` | string | Sí |
| `captcha_site_key` | string | Sí (va en el HTML) |
| `captcha_secret_key` | string | **No** (solo la usa el servidor) |

La verificación la hace `app/Support/Captcha.php` (llamada a `siteverify` del
proveedor).

> Con **reCAPTCHA v3**, `success: true` solo indica que el token está bien
> formado. El código exige además `action === 'register'` y `score >= 0.5`;
> sin esos dos chequeos un bot podía enviar tokens de baja puntuación y pasar
> igual. hCaptcha y Turnstile siguen validando únicamente `success`.

### Claves secretas en la configuración (gotcha)

El componente `forms.tpl` **nunca** recarga el valor de un campo de tipo
`password` (no se quiere volver a poner una contraseña en el HTML). Para las
claves secretas que sí necesitan verse (la Secret Key del captcha), el campo se
pide explícitamente:

```smarty
{include file="forms.tpl" type="password" label="Secret Key"
    name="registration_captcha_secret_key"
    value=$settings.registration.captcha_secret_key|default:''
    show_value=true}
```

Y para que el campo vacío **no borre** la clave guardada al guardar el
formulario, el controller la lista en `KEEP_IF_EMPTY`:

```php
private const KEEP_IF_EMPTY = [
    'registration' => ['captcha_secret_key'],
];
```

El flujo completo:

| Acción | Resultado |
|--------|-----------|
| Se deja el campo vacío | Se **conserva** la clave guardada |
| Se escribe una clave nueva | Reemplaza la guardada |
| Se tilda "Borrar la clave secreta" | La deja vacía |

> Sin el `KEEP_IF_EMPTY`, cada guardado de la configuración (por ejemplo, para
> cambiar el nombre del sitio) vaciaba la Secret Key y el registro dejaba de
> tener captcha sin avisar.


