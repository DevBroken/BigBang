{*
 * Settings Navigation Component
 * Tabs as links for /settings/*
 * Usage: {include file="settings-nav.tpl" active="profile"}
 *}
<nav class="settings-nav" aria-label="Configuración de cuenta">
    <a href="/settings" class="settings-nav-link{if $active == 'profile'} active{/if}">
        <i class="icon-user" aria-hidden="true"></i>
        <span>Perfil</span>
    </a>
    <a href="/settings/security" class="settings-nav-link{if $active == 'security'} active{/if}">
        <i class="icon-shield" aria-hidden="true"></i>
        <span>Seguridad</span>
    </a>
    <a href="/settings/privacy" class="settings-nav-link{if $active == 'privacy'} active{/if}">
        <i class="icon-eye" aria-hidden="true"></i>
        <span>Privacidad</span>
    </a>
    <a href="/settings/notifications" class="settings-nav-link{if $active == 'notifications'} active{/if}">
        <i class="icon-bell" aria-hidden="true"></i>
        <span>Notificaciones</span>
    </a>
    <a href="/settings/appearance" class="settings-nav-link{if $active == 'appearance'} active{/if}">
        <i class="icon-palette" aria-hidden="true"></i>
        <span>Apariencia</span>
    </a>
</nav>
