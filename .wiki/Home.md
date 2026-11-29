# BigBang — Documentación

BigBang es una plataforma social modular y self-hosted construida con PHP 8.3+,
Smarty 5 y MySQL/MariaDB. Esta wiki cubre desde la instalación hasta la
arquitectura interna, las extensiones y los procedimientos de seguridad.

> **Estado:** 33 migraciones · PHP `>= 8.3` · PHPStan 0 errores ·
> PHPUnit en verde · auditoría de 2026-11-21 completamente remediada.
> Ver [Auditoría y remediación](20-auditoria-y-remediacion).

---

## Empezar

| Paso | Acción | Detalle |
|------|--------|---------|
| 1 | Clonar e instalar dependencias | [Instalación y despliegue](19-instalacion-y-despliegue) |
| 2 | Visitar `/install` | El asistente genera `.env` desde `.env.example` |
| 3 | Verificar el entorno | [Comandos disponibles](11-comandos-disponibles) |
| 4 | Publicar o actualizar sin SSH | [Actualización web](23-upgrade-web) |

> No edites `.env` a mano antes del instalador: los *placeholders* se
> reemplazan automáticamente. Si no usás el asistente, entonces sí completalo.

---

## Mapa de documentación

### Instalación y operaciones

| Página | Contenido |
|--------|-----------|
| [Instalación y despliegue](19-instalacion-y-despliegue) | Requisitos, `.env`, Apache/Nginx, Windows/Linux, SEO |
| [Comandos disponibles](11-comandos-disponibles) | CLI, creación de extensiones desde el panel, ZIPs |
| [Actualización web `/upgrade.php`](23-upgrade-web) | Migraciones y reset con backup sin SSH |
| [Solución de problemas](25-solucion-de-problemas) | Errores frecuentes de BD, permisos, ZIP y cachés |

### Arquitectura

| Página | Contenido |
|--------|-----------|
| [Estructura del proyecto](01-estructura-del-proyecto) | Directorios y responsabilidades |
| [Rutas y controllers](03-rutas-y-controllers) | Router modular, middleware, parámetros |
| [Base de datos](05-base-de-datos) | Prefijo `@tabla`, migraciones, repositorios |
| [Crear una entidad](07-crear-entidad) | Entidades y hydrate |
| [Auth y sesiones](06-auth-y-sesiones) | Login, 2FA, roles y permisos |
| [Guía de estilo y convenciones](26-guia-de-estilo-y-convenciones) | Reglas de código, CSS, plantillas y docs |

### Frontend

| Página | Contenido |
|--------|-----------|
| [Templates Smarty](04-templates-smarty) | Layouts, bloques, herencia |
| [Modifiers Smarty](08-modifiers-smarty) | Filtros disponibles y escape |
| [CSS y assets](09-css-y-assets) | Tokens, loaders y CSS por página |
| [Menú y navegación](18-menu-y-navegacion) | `menu_items`, submenús y visibilidad |

### Funcionalidades

| Página | Contenido |
|--------|-----------|
| [Notificaciones en tiempo real](12-notificaciones-en-tiempo-real) | SSE + polling, dedupe, badge |
| [Sistema de notificaciones](13-sistema-de-notificaciones) | Tipos, persistencia y preferencias |
| [Mensajes privados](22-mensajes-privados) | Bandeja, hilos, borradores y throttling |
| [Acciones del perfil](21-acciones-de-perfil) | Seguir, bloquear, denunciar, privacidad |
| [Fotos](24-fotos) | Subida, colección propia y favoritos |
| [Widgets y posiciones](17-widgets-y-posiciones) | Zonas, orden y hooks |

### Extensiones

| Página | Contenido |
|--------|-----------|
| [Crear una página](02-crear-pagina) | Página instalable desde cero |
| [Checklist nueva página](10-checklist-nueva-pagina) | Verificación rápida |
| [Página Comunidades](14-pagina-comunidades) | Ejemplo completo de página |
| [Auditoría de seguridad de extensiones](15-auditoria-seguridad-extensiones) | Escáner, V2–V4, sandbox |
| [Ejemplo mod de prueba](16-ejemplo-mod-de-prueba) | Paquete legítimo vs. malicioso |

### Seguridad

| Página | Contenido |
|--------|-----------|
| [Auditoría y remediación](20-auditoria-y-remediacion) | 18 hallazgos corregidos y verificados |
| [Auditoría de seguridad de extensiones](15-auditoria-seguridad-extensiones) | Superficie de ataque de mods/plugins |

---

## Tareas frecuentes

| Quiero… | Ir a |
|---------|------|
| Agregar una ruta nueva | [Rutas y controllers](03-rutas-y-controllers) |
| Crear un mod, plugin o página desde el panel | [Comandos disponibles](11-comandos-disponibles) |
| Entender por qué no se ve un widget | [Widgets y posiciones](17-widgets-y-posiciones) |
| Configurar robots.txt / sitemap.xml | [Instalación y despliegue](19-instalacion-y-despliegue) |
| Subir fotos o ver favoritos | [Fotos](24-fotos) |
| Aplicar migraciones sin SSH | [Actualización web](23-upgrade-web) |
| Resolver un error de SQL o permisos | [Solución de problemas](25-solucion-de-problemas) |

---

## Stack

- PHP `>= 8.3` (tipos estrictos, PSR-4)
- PHP-DI 7 · Smarty 5.8 · PHPMailer · Google2FA · phpdotenv
- MySQL/MariaDB (también hay driver PostgreSQL)
- CSS con variables de tema (dark/light) e iconos Lucide

## Soporte

-  devbrokenar@gmail.com
-  [GitHub Issues](https://github.com/DevBroken/BigBang/issues)
-  [Demo en vivo](https://bigbang.infinityfree.me/)
