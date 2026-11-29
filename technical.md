# BigBang

> Haciendo un nuevo impacto

Plataforma de link-sharing construida con PHP y Smarty, pensada para comunidades que comparten enlaces, comentan y puntúan contenido. Esta ficha resume el stack, la arquitectura y el estado del proyecto. La página `/devbroken` lee este archivo y lo presenta con su propia plantilla.

## DevBroken

- **Nombre:** DevBroken
- **Enfoque:** Plataformas comunitarias
- **Especialidad:** PHP, Smarty, MySQL, JavaScript
- **Misión:** construir aplicaciones web modernas y mantenibles

## Autor

- **Nombre:** Miguel92
- **Email:** portfoliomiguel92@gmail.com
- **GitHub:** https://github.com/DevBroken/BigBang/

## Proyecto

- **Nombre:** BigBang
- **Tipo:** Plataforma de link-sharing
- **Estado:** En desarrollo
- **Versión:** 1.0.0
- **Licencia:** MIT
- **Creado:** 01.08.2026
- **Actualizado:** 17.11.2026

## Stack

Lo mínimo para levantar el proyecto en local, sin dependencias exóticas.

- **PHP:** 8.3, 8.4 o 8.5
- **Motor de plantillas:** Smarty 5.8.4
- **Base de datos:** MySQL o MariaDB
- **JavaScript:** Vanilla JS, sin frameworks
- **CSS:** variables nativas, con modo claro y oscuro

## Arquitectura

MVC clásico con contenedor de dependencias y capas separadas: lo que entra por el router llega limpio a los controladores y la lógica de negocio vive en servicios.

- **Entrada:** index.php, bootstrap/app.php, Router, Controller, View
- **Controladores:** app/Http/Controllers
- **Servicios:** app/Domain/Services
- **Repositorios:** app/Repository
- **Entidades:** app/Domain/Entities
- **Rutas:** routes/*/index.php, autodescubiertas por RouteLoader
- **Páginas extra:** extends/pages/*/route/index.php

## Base de datos

Todo el acceso pasa por una fachada con prepared statements; nada concatena SQL.

- **Driver:** mysqli con parámetros nombrados
- **Abstracción:** fetch, insert, update, delete y upsert
- **Prefijo:** todas las tablas usan `bigbang_`
- **Mantenimiento:** limpieza programada de sesiones, activaciones e intentos de login

## Seguridad

Lo básico bien resuelto: sesiones estrictas, tokens en cada formulario y throttling en el login.

- **Contraseñas:** Argon2id (128 MB, 4 iteraciones, 2 hilos)
- **Sesiones:** regeneración de ID cada 30 minutos
- **CSRF:** tokens validados por formulario
- **XSS:** auto-escape de Smarty más Html::escape()
- **CSP:** Content Security Policy con nonce por request
- **Login:** límites por IP (20 cada 15 min), por usuario (5 cada 10 min) y global (100 por hora)
- **Cabeceras:** X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy

## Frontend

Vanilla JS con librerías puntuales solo donde hacen falta.

- **Iconos:** Lucide, servidos localmente
- **Editor:** WYSIWYG BBCode (wysibb)
- **Imágenes:** Cropper.js para recortar avatares y portadas
- **Tipografía:** Inter
- **Responsive:** mobile first

## SEO

- **Meta:** og:title, og:description y og:image por página
- **Datos estructurados:** JSON-LD (Article, WebSite)
- **URLs:** amigables tipo /posts/{slug}

## Comandos

Todo pasa por Composer y por el bin/console del proyecto.

- **Instalar:** composer install:dev o composer install:prod
- **Servidor local:** bin/console serve
- **Migraciones:** bin/console migrate
- **Auditoría:** composer audit:report
- **Seguridad:** composer security-check
- **Actualizar:** composer update:packages o composer update:security

## Estado

- **En marcha:** auth, posts, categorías, tags, comentarios, SEO y wiki
- **En camino:** panel de admin, notificaciones, PWA e i18n
