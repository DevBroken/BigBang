# Checklist: Crear una Nueva Página

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Lista de verificación para agregar una nueva página al sistema.

## Archivos a crear

```
[ ] routes/{nombre}/index.php                              # Ruta
[ ] app/Http/Controllers/{Nombre}/{Nombre}Controller.php   # Controller (si aplica)
[ ] app/Domain/Entities/{Nombre}.php                       # Entity (si aplica)
[ ] app/Repository/{Nombre}Repository.php                  # Repository (si aplica)
[ ] app/Domain/Services/{Nombre}Service.php                # Service (si aplica)
[ ] extends/themes/default/templates/{nombre}/index.tpl    # Template principal
[ ] extends/themes/default/assets/css/{nombre}.css         # CSS (opcional)
```

## Para páginas simples (sin backend complejo)

Solo necesitas:

1. **Crear carpeta:**
   ```bash
   mkdir -p extends/pages/{nombre}/route
   mkdir -p extends/pages/{nombre}/templates
   ```

2. **Crear ruta** (`extends/pages/{nombre}/route/index.php`):
   ```php
   <?php
   declare(strict_types=1);

   $router->get('/{nombre}', function ($request, $response) {
       $response->html('index', [
           'title' => 'Mi Página',
           'currentPage' => '{nombre}',
       ]);
   });
   ```

3. **Crear template** (`extends/pages/{nombre}/templates/index.tpl`):
   ```smarty
   {extends file="layout/base-layout.tpl"}

   {block name=content}
   <div class="container mt-4">
       <h1>Mi Página</h1>
   </div>
   {/block}
   ```

## Para páginas con CRUD completo

1. Entity
2. Repository
3. Service
4. Controller con métodos: `index`, `create`, `store`, `show`, `edit`, `update`, `delete`
5. Rutas: GET, POST, PUT, DELETE
6. Templates: index, create, show, edit
7. Middleware para rutas protegidas

## Después de crear

- [ ] Verificar que la ruta funciona: `http://bigbang.test/{ruta}`
- [ ] Verificar que los meta tags SEO se actualizan
- [ ] Verificar que el CSS se carga (si creaste uno)
- [ ] Verificar que la navegación activa resalta correctly
- [ ] Probar en móvil (responsive)
