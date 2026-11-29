# Estructura del Proyecto BigBang

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

```
BigBang/
├── app/                          # Código PHP de la aplicación
│   ├── Auth/                     # Servicios de autenticación
│   ├── Core/                     # Framework core (Router, Container, etc.)
│   ├── Database/                 # Capa de acceso a datos (DB facade)
│   ├── Domain/                   # Entidades y servicios de negocio
│   │   ├── Entities/             # Entidades (Post, User, Category, etc.)
│   │   └── Services/             # Lógica de negocio
│   ├── Http/                     # Controladores, Middleware, Request, Response
│   │   └── Controllers/          # Organizados por dominio (Post/, Auth/, etc.)
│   ├── Repository/               # Acceso a base de datos ( repositories )
│   ├── Smarty/                   # Modifiers personalizados de Smarty
│   └── Support/                  # Helpers, CSRF, Logger, etc.
├── bootstrap/                    # Bootstrap de la aplicación
│   └── app.php                   # Retorna el contenedor DI
├── config/                       # Archivos de configuración
├── database/
│   ├── factories/                # Factories para datos de prueba
│   └── seeds/                    # Seeders y datos fake
├── extends/
│   ├── pages/                    # Páginas auto-descubiertas (por tema)
│   └── themes/default/           # Theme por defecto
│       ├── assets/
│       │   ├── css/              # Archivos CSS
│       │   ├── js/               # Archivos JavaScript
│       │   └── images/           # Imágenes del tema
│       └── templates/            # Templates Smarty
│           ├── layout/           # Layout base (base-layout.tpl, base-head.tpl)
│           ├── posts/            # Templates de posts
│           ├── auth/             # Templates de autenticación
│           └── home/             # Templates del home
├── routes/                       # Rutas del sistema
│   ├── web.php                   # Orquestador principal
│   ├── auth/index.php            # Rutas de autenticación
│   ├── posts/index.php           # Rutas de posts (CRUD)
│   ├── perfil/index.php          # Rutas de perfil
│   └── cuenta/index.php          # Rutas de cuenta
├── resources/                    # Assets compartidos del sistema
└── storage/                      # Archivos subidos, cache, logs
```

## Convenciones de Nombres

| Tipo | Convención | Ejemplo |
|------|-----------|---------|
| Entidades | PascalCase, singular | `Post.php`, `User.php` |
| Repositories | PascalCase + "Repository" | `PostRepository.php` |
| Services | PascalCase + "Service" | `PostService.php` |
| Controllers | PascalCase + "Controller" | `PostController.php` |
| Templates | snake_case, plural | `show.tpl`, `index.tpl` |
| CSS | snake_case, con prefijo de sección | `post-view.css`, `home.css` |
| Routes | snake_case, plural | `routes/posts/index.php` |
