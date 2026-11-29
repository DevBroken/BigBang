<nav class="navbar">
    <a href="/" class="navbar-brand">
        <span>BigBang</span>
    </a>

    {include file="navbar.tpl" items=$menu_items}

    {if !in_array($currentPage, ['terms','privacy','cookies'], true)}
    <div class="navbar-right">
        {if isset($user)}
            <div class="navbar-search">
                <input type="text" class="navbar-search-input" placeholder="Buscar...">
                <i class="icon-search navbar-search-icon"></i>
            </div>

            <div class="navbar-dropdown navbar-notifications">
                <a href="#" class="navbar-icon-btn" onclick="return false">
                    <i class="icon-bell"></i>
                    <span class="navbar-badge" id="notification-count" hidden>0</span>
                </a>
                <div class="navbar-dropdown-menu navbar-dropdown-menu-right">
                    <div class="navbar-dropdown-header">
                        <h4>Notificaciones</h4>
                        <button type="button" class="navbar-dropdown-action" id="mark-all-read">Marcar como leídas</button>
                    </div>
                    <div class="navbar-dropdown-list" id="notification-list">
                        <div class="navbar-dropdown-empty">No tienes notificaciones</div>
                    </div>
                    <a href="/notifications" class="navbar-dropdown-footer">Ver todas <i class="icon-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>

            <div class="navbar-dropdown navbar-messages">
                <a href="#" class="navbar-icon-btn" onclick="return false">
                    <i class="icon-mail"></i>
                    <span class="navbar-badge" id="message-count" hidden>0</span>
                </a>
                <div class="navbar-dropdown-menu navbar-dropdown-menu-right">
                    <div class="navbar-dropdown-header">
                        <h4>Mensajes</h4>
                        <button type="button" class="navbar-dropdown-action" id="mark-all-messages-read">Marcar como leídas</button>
                    </div>
                    <div class="navbar-dropdown-list" id="message-list">
                        <div class="navbar-dropdown-empty">No tienes mensajes</div>
                    </div>
                    <a href="/mensajes" class="navbar-dropdown-footer">Ver todos <i class="icon-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>

            <div class="navbar-dropdown">
                <a href="/profile" class="nav-link navbar-user flex items-center gap-2">
                    <div class="avatar avatar-sm">
                        {if $user.avatar|default:''}
                            {* $user.avatar es el nombre de archivo; la URL la calcula MemberFormatter. *}
                            <picture>
                                <source srcset="{$user.avatarFallback}" type="image/png">
                                <img src="{$user.avatarUrl}" alt="{$user.username}" class="avatar-img" loading="lazy">
                            </picture>
                        {else}
                            <div class="avatar-fallback">{$user.username|truncate:1:''}</div>
                        {/if}
                    </div>
                    <span>{$user.username}</span>
                </a>
                <div class="navbar-dropdown-menu navbar-dropdown-menu-right">
                    <a href="/profile" class="navbar-dropdown-item">
                        <i class="icon-user"></i>
                        Mi Perfil
                    </a>
                    <a href="/settings" class="navbar-dropdown-item">
                        <i class="icon-settings"></i>
                        Configuración
                    </a>
                    {if $user.role|default:'user' === 'admin' || $user.role|default:'user' === 'mod'}
                    <a href="/admin" class="navbar-dropdown-item">
                        <i class="icon-shield"></i>
                        {if $user.role|default:'user' === 'admin'}Administración{else}Moderación{/if}
                    </a>
                    {/if}
                    <div class="navbar-dropdown-divider"></div>
                    <form action="/logout" method="POST">
                        <input type="hidden" name="_token" value="{$csrf|default:''}">
                        <button type="submit" class="navbar-dropdown-item" style="width: 100%; background: none; border: none; cursor: pointer;">
                            <i class="icon-log-out"></i>
                            Cerrar Sesión
                        </button>
                    </form>
                </div>
            </div>
        {else}
            <a href="/login" class="btn btn-ghost">Iniciar Sesión</a>
            <a href="/register" class="btn btn-primary">Registrarse</a>
        {/if}
    </div>
    {else}
    <div></div>
    {/if}

    <button class="navbar-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="navbar-nav">
        <i class="icon-menu"></i>
    </button>
</nav>

<div class="navbar-backdrop" hidden></div>
