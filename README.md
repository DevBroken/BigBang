# BigBang - Plataforma Social y Compartidor de Enlaces

[![Estado](https://img.shields.io/badge/status-in%20development-orange?style=flat-square)](https://github.com/DevBroken/BigBang/tree/dev)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.3-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![Licencia](https://img.shields.io/badge/license-Custom%20MIT-blue?style=flat-square)](LICENSE)

BigBang es una plataforma social moderna y un sistema de compartición de enlaces con arquitectura modular y segura, construida con PHP y las mejores prácticas de desarrollo.

## Características

-  **Seguridad**: Configuración de Composer optimizada para instalaciones seguras desde fuentes
-  **Rendimiento**: Autoloader optimizado y caché de plantillas inteligente
-  **Arquitectura Modular**: Estructura basada en PSR-4 para fácil mantenimiento
-  **Multiusuario**: Sistema de roles (admin, moderador, VIP, usuarios regulares)
-  **Sistema de Comentarios**: Anidados con moderación y estados
-  **Gestión de Categorías**: Sistema jerárquico flexible
-  **Plantillas Smarty**: Motor de plantillas potente y configurable
-  **SEO dinámico**: `/robots.txt` y `/sitemap.xml` se generan con el dominio actual y se ajustan desde `/admin/settings`
-  **Auditoría 20-11-2026**: 18 vulnerabilidades encontradas y corregidas (detalles abajo)

## Seguridad

El **20-11-2026** se realizó una auditoría completa del código y del sitio desplegado. Se encontraron **18 problemas (1 crítico, 5 altos, 8 medios y 4 bajos)** y **todos fueron reparados y desplegados**: escalada de moderador a administrador, evasión del escáner de extensiones (RCE), bypass de 2FA mediante remember-me, ausencia de límite de intentos de login, XSS almacenado, IDOR, CSRF, API rota y exposición pública de archivos de código y metadatos, entre otros.

Los controles incorporados incluyen gate de superadmin por jerarquía de roles, rate limiting, 2FA con cookies por dispositivo, CSRF en formularios y API, recuperación de contraseña con `lookup_hash` y correo SMTP, y reglas de `.htaccess` reordenadas antes de la regla de archivos existentes.

-  [Auditoría y remediación (wiki)](https://github.com/DevBroken/BigBang/wiki/20-auditoria-y-remediacion)
-  [Auth y sesiones](https://github.com/DevBroken/BigBang/wiki/06-auth-y-sesiones)
-  [Instalación y despliegue](https://github.com/DevBroken/BigBang/wiki/19-instalacion-y-despliegue)

## Requisitos

- PHP >= 8.3
- Composer
- Base de datos (MySQL/MariaDB recomendado)
- Servidor de base de datos (XAMPP, Laragon, WAMP, etc. o MySQL/MariaDB instalado directamente)

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/DevBroken/BigBang.git
cd BigBang
```

### 2. Instalar dependencias

```bash
# Instalación para desarrollo
composer install:dev

# Instalación para producción (optimizada)
composer install:prod
```

### 3. Configurar el proyecto

Abre tu navegador en `https://tusitio.com/install` y sigue el asistente de configuración.

El instalador verifica automáticamente si el proyecto ya está configurado. Si no lo está, redirige al wizard que realiza:

1. **Bienvenida** - Aceptación de licencia
2. **Requisitos** - Verificación de PHP, extensiones y permisos
3. **Base de Datos** - Configuración y prueba de conexión
4. **Datos del Sitio** - Título, URL, email y captcha (opcional)
5. **Administrador** - Creación del usuario admin
6. **Finalizar** - Genera `.env`, ejecuta migraciones y crea el primer usuario

Al finalizar, el instalador crea el archivo `storage/.installed` como marca de configuración completada.

### 4. Iniciar servidor de desarrollo

Asegúrate de que tu servidor de base de datos esté ejecutándose (XAMPP, Laragon, WAMP, etc.):

```bash
bin/console serve
```

## Scripts Disponibles

### Consola
- `bin/console migrate` - Ejecutar migraciones pendientes
- `bin/console migrate:rollback` - Revertir última migración
- `bin/console migrate:status` - Ver estado de migraciones
- `bin/console key:generate` - Generar clave de aplicación
- `bin/console cache:clean` - Limpiar cache y plantillas compiladas
- `bin/console db:reset` - Reiniciar base de datos (drop + migrate + seed)
- `bin/console serve` - Iniciar servidor de desarrollo

### Herramientas CLI
- `bin/setup` - Verificación del entorno (PHP, extensiones, autoload, permisos)
- `bin/migrate` - Alias para migraciones
- `bin/key-generate` - Generar clave de aplicación (con `--install` actualiza `.env`)
- `php tools/sync-lucide-icons.php` - Copia a `assets/css/lucide.css` los iconos referenciados en el proyecto que faltan, extrayéndolos de `lucide-all.css` (`--check` solo informa, `--rebuild` regenera el subconjunto)

### Instalación (Composer)
- `composer install:dev` - Instalación con dependencias de desarrollo (PHPUnit y PHPStan)
- `composer install:prod` - Instalación optimizada para producción (`--optimize-autoloader --no-dev`)

### Actualización
- `composer update:packages` - Actualizar todos los paquetes
- `composer update:security` - Actualizar con verificación de seguridad

### Seguridad
- `composer security-check` - Verificación de seguridad básica
- `composer security-check-dev` - Verificación de seguridad para desarrollo
- `composer audit:report` - Genera reporte detallado de auditoría (JSON + HTML)
- `composer audit:report-dev` - Genera reporte con dependencias de desarrollo

## Estructura del Proyecto

```
BigBang/
├── app/                    # Código de la aplicación
│   ├── Controllers/        # Controladores
│   ├── Models/             # Modelos de datos
│   ├── Exceptions/         # Manejo de excepciones
│   └── ...                 # Otros componentes
├── bin/                    # Scripts de consola
│   ├── setup               # Verificación del entorno
│   ├── console             # Punto de entrada principal de consola
│   ├── migrate             # Ejecutar migraciones
│   ├── serve               # Iniciar servidor de desarrollo
│   ├── key-generate        # Generar clave de aplicación
│   ├── db-reset            # Reiniciar base de datos
│   └── cache-clean         # Limpiar cache
├── database/               # Configuración de base de datos
│   ├── migrations/         # Migrations
│   └── seeds/              # Seeds y datos de prueba
├── scripts/                # Scripts personalizados
│   └── audit-report.php    # Generador de reportes de auditoría
├── public/                 # Archivos públicos
├── audit/                  # Reportes de auditoría generados
├── storage/                # Archivos de sistema
│   └── cache/              # Cache general
│      ├── compiler/        # Cache de compilación
│      └── templates/       # Cache de plantillas Smarty
├── vendor/                 # Dependencias de Composer
└── composer.json           # Configuración de Composer
```

## Dependencias Principales

- **PHP >= 8.3**: Versión mínima requerida
- **Smarty ^5.8**: Motor de plantillas
- **PHPMailer ^6.8**: Envío de correos
- **PHP-DI ^7.0**: Inyección de dependencias
- **vlucas/phpdotenv ^5.6**: Gestión de variables de entorno

## Contribución

¡Las contribuciones son bienvenidas! Por favor:

1. Fork el proyecto
2. Crea una rama de características (`git checkout -b feature/AmazingFeature`)
3. Commite tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## Licencia

Este proyecto usa una MIT modificada: incluye atribución obligatoria y prohibición de uso comercial sin autorización. Ver [LICENSE](LICENSE).

## Soporte

-  Email: devbrokenar@gmail.com
-  Issues: [GitHub Issues](https://github.com/DevBroken/BigBang/issues)
-  Documentación: [índice de la wiki](https://github.com/DevBroken/BigBang/wiki)
-  Instalación: [guía de despliegue](https://github.com/DevBroken/BigBang/wiki/19-instalacion-y-despliegue)
-  Convenciones: [guía de estilo](https://github.com/DevBroken/BigBang/wiki/26-guia-de-estilo-y-convenciones)
-  Problemas frecuentes: [solución de problemas](https://github.com/DevBroken/BigBang/wiki/25-solucion-de-problemas)
-  Auditoría: [hallazgos y remediación](https://github.com/DevBroken/BigBang/wiki/20-auditoria-y-remediacion)
-  Actualización sin SSH: `/upgrade.php` ([guía](https://github.com/DevBroken/BigBang/wiki/23-upgrade-web))

## Desarrollado por

**DevBroken** - [GitHub](https://github.com/DevBroken) | [Demo](https://bigbang.infinityfree.me/)

---

*BigBang - Construyendo el futuro de las plataformas sociales*