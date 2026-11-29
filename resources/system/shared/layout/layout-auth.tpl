<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="{$meta_description|default:'BigBang - Tu red social de link-sharing favorita'}">
<title>{$title|default:'BigBang'}</title>
{preload fonts=["Inter.woff2","lucide.woff2"]}
{assets favicons=["favicon.ico","favicon.png"]}
{* Stack: fonts → system → components → auth-specific *}
{styles files=["fonts.css","lucide.css","system.css","{$currentPage}.css"]}
{components files=["buttons.css","forms.css","card.css","alert.css","navbar.css"]}
{scripts files=["dev.bundle.js","{$currentPage}.js"] defer=true module=true}
</head>
<body class="auth-body">
    <a class="skip-link" href="#auth-main">Saltar al contenido</a>

    <main class="auth-shell" id="auth-main" tabindex="-1">
        <header class="auth-top">
            <a href="/" class="auth-brand" title="{$title|default:'BigBang'}" rel="internal">
                <img src="/assets/images/brand/Logo-64.webp" alt="{$title|default:'BigBang'}" class="auth-brand-logo" width="32" height="32" loading="lazy">
                <span>BigBang</span>
            </a>
            <a href="/" class="auth-back" aria-label="Volver al sitio">
                <i class="icon-arrow-left" aria-hidden="true"></i>
                <span>Volver al sitio</span>
            </a>
        </header>

        {block name=content}{/block}

        <footer class="auth-foot">
            &copy; {$smarty.now|date_format:'%Y'} BigBang. Todos los derechos reservados.
        </footer>
    </main>

    {block name=script}{/block}
</body>
</html>
