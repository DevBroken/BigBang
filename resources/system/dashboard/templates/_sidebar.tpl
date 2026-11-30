<nav class="admin-sidebar" aria-label="Principal">
    <ul class="admin-sidebar-nav">
        <li>
            <a href="/admin" class="admin-sidebar-link{if $currentPage|default:'' == 'admin'} active{/if}" aria-current="page">
                <i class="icon-layout" aria-hidden="true"></i>
                Dashboard
            </a>
        </li>
    </ul>

    <ul class="admin-sidebar-group">
        <li class="admin-sidebar-group-label">Gestión</li>
        <li>
            <a href="/admin/users" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/users'} active{/if}">
                <i class="icon-users" aria-hidden="true"></i>
                Usuarios
            </a>
        </li>
        <li>
            <a href="/admin/roles" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/roles'} active{/if}">
                <i class="icon-shield" aria-hidden="true"></i>
                Roles
            </a>
        </li>
        <li>
            <a href="/admin/ranks" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/ranks'} active{/if}">
                <i class="icon-award" aria-hidden="true"></i>
                Rangos
            </a>
        </li>
        <li>
            <a href="/admin/posts" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/posts'} active{/if}">
                <i class="icon-file-text" aria-hidden="true"></i>
                Posts
            </a>
        </li>
        <li>
            <a href="/admin/categories" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/categories'} active{/if}">
                <i class="icon-folder" aria-hidden="true"></i>
                Categorías
            </a>
        </li>
    </ul>

    <ul class="admin-sidebar-group">
        <li class="admin-sidebar-group-label">Sistema</li>
        <li>
            <a href="/admin/settings" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/settings'} active{/if}">
                <i class="icon-settings" aria-hidden="true"></i>
                Configuración
            </a>
        </li>
        <li>
            <a href="/admin/temas" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/temas'} active{/if}">
                <i class="icon-palette" aria-hidden="true"></i>
                Temas
            </a>
        </li>
        <li>
            <a href="/admin/menu" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/menu'} active{/if}">
                <i class="icon-menu" aria-hidden="true"></i>
                Navegación
            </a>
        </li>
        <li>
            <a href="/admin/pages" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/pages' || $currentPage|default:'' == 'admin/pages/edit' || $currentPage|default:'' == 'admin/pages/install'} active{/if}">
                <i class="icon-layout" aria-hidden="true"></i>
                Páginas
            </a>
        </li>
        <li>
            <a href="/admin/mods" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/mods' || $currentPage|default:'' == 'admin/mods/install' || $currentPage|default:'' == 'admin/mods/widgets'} active{/if}">
                <i class="icon-box" aria-hidden="true"></i>
                Mods / Widgets
            </a>
        </li>
        <li>
            <a href="/admin/plugins" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/plugins'} active{/if}">
                <i class="icon-plug" aria-hidden="true"></i>
                Plugins
            </a>
        </li>
        <li>
            <a href="/admin/market" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/market'} active{/if}">
                <i class="icon-shopping-bag" aria-hidden="true"></i>
                Tienda de extensiones
            </a>
        </li>
        <li>
            <a href="/admin/extensions/create" class="admin-sidebar-link{if $currentPage|default:'' == 'admin/extensions/create'} active{/if}">
                <i class="icon-plus" aria-hidden="true"></i>
                Crear extensión
            </a>
        </li>
    </ul>

    {* Ejecución de hooks de páginas modulares (admin_sidebar_items) — solo carga si la página está activa *}
    {do_action hook='admin_sidebar_items'}

    <div class="admin-sidebar-footer">
        <a href="/" class="admin-sidebar-link" title="Volver al sitio">
            <i class="icon-arrow-left" aria-hidden="true"></i>
            Volver al sitio
        </a>
    </div>
</nav>
