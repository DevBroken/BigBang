# Actualización web (`/upgrade.php`)

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Para hostings donde no se puede ejecutar `bin/console migrate`, BigBang incluye
una herramienta web en **`/upgrade.php`**.

## Requisitos

- Sesión iniciada como **administrador**.
- La **contraseña real de la base de datos** (se usa solo para verificar la
  conexión; no se guarda, no se muestra, no se registra).
- `storage/.installed` debe existir; si no, redirige a `/install`.

Incluye token CSRF, límite de 5 intentos por sesión y un lock file
(`storage/.upgrade.lock`) que bloquea ejecuciones simultáneas.

## Modos

| Modo | Qué hace |
|------|----------|
| **Aplicar migraciones pendientes** | Seguro. Ejecuta solo las migraciones que falten, igual que `bin/console migrate`. |
| **Reiniciar datos conservando el primer usuario** | Destructivo. Requiere escribir `REINICIAR`. Crea un backup SQL en `storage/backups/`, vacía el contenido, conserva solo el usuario con ID más bajo como admin activo y repuebla roles, rangos, ajustes, categorías y menú. |

Después del reinicio se aplican también las migraciones pendientes.

## Backups

Antes de cualquier borrado se genera `storage/backups/backup-YYYYMMDD-HHMMSS.sql`
con un volcado completo (`DROP TABLE` + `INSERT`) de todas las tablas.

## Archivos

| Archivo | Descripción |
|---------|-------------|
| `upgrade.php` | Entrada web, validación de sesión/CSRF/credenciales y formulario |
| `app/Support/UpgradeService.php` | `pending()`, `runPending()`, `createBackup()` y `resetKeepFirstUser()` |
| `database/migrations/027...` y `028...` | Últimas migraciones (privacidad de mensajes y rate limits) |

> El modo destructivo **no se puede deshacer** sin el backup. Usalo solo cuando
> realmente quieras empezar de cero manteniendo la cuenta admin principal.
