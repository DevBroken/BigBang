<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title|default:'Dashboard'} - {$site_name|default:'BigBang'}</title>
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="{$csrf_token|default:''|escape:'html'}">
{assets favicons=["favicon.ico","favicon.png"]}
{* Stack consolidado: fonts → tokens (system) → components → admin-specific (layout + dashboard) *}
{styles files=["fonts.css","lucide.css","system.css","dev.plugins.css","layout.css","dashboard.css","{$currentPage|replace:'admin/':''}.css"]}
{components files=["buttons.css","forms.css","card.css","alert.css","avatar.css"]}
<!-- Pagina actual: {$currentPage} ($currentPage) -->
</head>
<body>
    <a class="skip-link" href="#admin-main">Saltar al contenido</a>

    <header class="admin-navbar">
        <div class="admin-navbar-left">
            <button type="button" class="admin-sidebar-toggle" aria-label="Abrir menú de navegación" aria-controls="admin-sidebar" aria-expanded="false" data-sidebar-toggle>
                <i class="icon-menu" aria-hidden="true"></i>
            </button>
            <a href="/admin" class="admin-navbar-brand">
                <i class="icon-shield" aria-hidden="true"></i>
                <span>BigBang Admin</span>
            </a>
        </div>
        <div class="admin-navbar-right">
            <a href="/" class="btn btn-ghost btn-sm" target="_blank" rel="noopener" aria-label="Ver el sitio público (se abre en una nueva pestaña)">
                <i class="icon-external-link" aria-hidden="true"></i>
                <span class="md-hidden">Ver sitio</span>
            </a>
        </div>
    </header>

    <div class="admin-sidebar-backdrop" data-sidebar-backdrop hidden></div>

    <div class="admin-layout">
        {include file="_sidebar.tpl"}
        <main class="admin-content" id="admin-main" tabindex="-1">
            {block name=content}{/block}
        </main>
    </div>
    {scripts files=["timezone-detect.js","plugins/modal.js","plugins/notifications-live.js","{$currentPage|replace:'admin/':''}.js"] defer=true module=true}

    {block name=script}{/block}

    <div class="admin-message-modal" id="admin-message-modal" role="dialog" aria-modal="true" aria-labelledby="admin-message-title" hidden>
        <div class="admin-message-backdrop" data-modal-close></div>
        <div class="admin-message-card">
            <h3 id="admin-message-title">Aviso</h3>
            <p id="admin-message-text"></p>
            <div class="admin-message-actions">
                <button type="button" class="btn btn-primary btn-sm" data-modal-close>Aceptar</button>
            </div>
        </div>
    </div>
    <script>
        window.showAdminMessage = function (text, title) {
            var modal = document.getElementById('admin-message-modal');
            if (!modal) { return; }
            document.getElementById('admin-message-text').textContent = String(text || '');
            document.getElementById('admin-message-title').textContent = String(title || 'Aviso');
            modal.hidden = false;
        };
        document.addEventListener('DOMContentLoaded', function () {
            var modal = document.getElementById('admin-message-modal');
            if (!modal) { return; }
            modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
                el.addEventListener('click', function () { modal.hidden = true; });
            });
        });
    </script>
</body>
</html>
