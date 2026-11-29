# Guía de estilo y convenciones

> **BigBang Docs** · [Índice](Home) · [Guía de estilo](26-guia-de-estilo-y-convenciones) · [Solución de problemas](25-solucion-de-problemas)

Reglas para que el código y la documentación sean consistentes en todo el
proyecto. Aplican tanto a código nuevo como a refactorizaciones.

---

## PHP

- Declarar `declare(strict_types=1);` después de `<?php`.
- Usar el docblock canónico del proyecto (generado por `bin/headers.php`) con
  `@package` derivado del namespace real.
- Namespaces PSR-4: `App\` → `app/`, `Tests\` → `tests/`.
- Nombres: `PascalCase` para clases, `camelCase` para métodos y variables,
  `UPPER_SNAKE_CASE` para constantes, `snake_case` para columnas SQL.
- Tipos explícitos en parámetros y retornos. Evitar `mixed` salvo que sea
  realmente necesario.
- No concatenar SQL con datos del usuario: siempre placeholders (`:nombre` o
  `?`) y `@tabla` para el prefijo.
- Todo `POST` que modifique estado debe validar CSRF.
- Los diálogos nativos (`alert`, `confirm`, `prompt`) están prohibidos en todo
  el proyecto. Usar `window.BBModal.alert(...)` / `window.BBModal.confirm(...)`
  (`assets/js/plugins/modal.js`) o el atributo `data-confirm` en forms, botones
  y links. El test `NoNativeDialogsTest` lo verifica.
- Verificar con `composer analyse` (PHPStan) y `composer test` (PHPUnit).

## Rutas y controladores

- Rutas en `routes/<dominio>/index.php`, cargadas por `RouteLoader`.
- Los handlers son `[Controller::class, 'metodo']` o closures delgadas.
- Middleware con `$router->middleware('GET', '/ruta', $middleware)`.
- Los parámetros de ruta se leen con `$request->param('slug')`.
- Prefijo `/admin` para todo el panel; proteger con `RequirePermission` o
  `middleware.superadmin`.

## Plantillas Smarty

- Extender `layout/base-layout.tpl` (público) o `base-layout-dashboard.tpl`
  (admin).
- Escapar siempre la salida: `{$valor|escape:'html'}` (Smarty también tiene
  autoescape activo).
- `nofilter` solo después de escapar, p. ej. `{$cuerpo|escape:'html'|nl2br nofilter}`.
- No usar PHP dentro de las plantillas: la política de seguridad lo bloquea.
- Componentes compartidos en `resources/components/` (`forms.tpl`,
  `buttons.tpl`, `card.tpl`).
- Los comentarios de `//` dentro de `<script>` no pueden llevar `{llaves}`:
  Smarty las interpreta como tags. Usar `{literal}` o evitarlas.

## CSS y assets

- Usar tokens (`--color-*`, `--spacing-*`, `--radius-*`), no valores sueltos.
- CSS por página:
  - tema público: `extends/themes/default/assets/css/<currentPage>.css`;
  - página instalable: `extends/pages/<slug>/assets/css/<slug>.css`;
  - admin: `resources/system/dashboard/assets/css/<currentPage>.css`.
- Los comentarios de ajustes específicos van en el CSS de esa página, no en
  `theme.css`.
- Evitar `display:flex` sobre celdas `<td>`: rompe el layout de la tabla.
- Usar `dev.bundle.js` (mini-jQuery) en lugar de JS vanilla cuando exista
  equivalente.

## Extensiones

- Manifiesto `mod.json` / `plugin.json` / `page.json` con `name`, `slug`,
  `description`, `version`, `author`, `type`.
- Crearlas desde `/admin/extensions/create` (o `tools/create-extension.php`,
  opcional) y generar el ZIP con el botón del listado.
- El ZIP se empaqueta en `storage/downloads/` y se sirve con controlador
  autenticado.
- El escáner se ejecuta antes y después de extraer; no relajar los patrones
  peligrosos sin revisar [Auditoría de seguridad de extensiones](15-auditoria-seguridad-extensiones).

## Base de datos

- Migraciones numeradas secuencialmente en `database/migrations/`.
- Toda migración nueva debe ser idempotente: verificar antes de insertar o
  crear columnas.
- Los seeds de `database/seeds/` son complementarios, no reemplazan migraciones.
- Los datos por defecto del menú viven en `App\Support\DefaultMenu`.

## Documentación (esta wiki)

- Un H1 por página, títulos en `Title Case` o frase clara, **sin emojis**. En
  la interfaz se usa Lucide (`<i class="icon-nombre">`); en documentación, texto
  plano. El test `NoEmojisTest` lo verifica.
- Idioma: español neutro. Code fences siempre con lenguaje (`php`, `bash`,
  `sql`, `tpl`).
- Enlaces internos con el slug de la wiki, sin extensión:
  `[Rutas](03-rutas-y-controllers)`.
- Toda página lleva el breadcrumb automático debajo del H1 y el pie común.
- Antes de publicar: corré el chequeo de enlaces de la wiki (ver abajo) para
  detectar páginas faltantes.

## Git

- No versionar `.env`, `vendor/`, `storage/`, `templates_c/`, `.well-known/`
  ni ZIPs generados.
- Sí versionar `bin/`, `scripts/`, `tools/`, `README.md`, `technical.md`,
  `.wiki/*.md`, `composer.lock` y migraciones.
- Un commit por cambio lógico; el mensaje empieza con verbo en imperativo.

---

## Verificación rápida

```bash
composer analyse
composer test
php bin/console migrate:status
php bin/headers.php --dry-run
```

Para revisar que todos los enlaces de esta wiki apunten a páginas existentes:

```bash
php -r '
$files = glob(".wiki/*.md");
$slugs = array_map(fn($f) => basename($f, ".md"), $files);
$missing = [];
foreach ($files as $f) {
    preg_match_all("/\]\(([^\\)#]+)\)/", file_get_contents($f), $m);
    foreach ($m[1] as $link) {
        if (str_starts_with($link, "http") || str_contains($link, "/")) continue;
        if (!in_array($link, $slugs, true)) $missing[] = basename($f) . " -> " . $link;
    }
}
echo $missing ? implode(PHP_EOL, array_unique($missing)) . PHP_EOL : "Todos los enlaces OK\n";
'
```
