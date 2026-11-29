{*
 * Account Navigation
 * Usage: {include file="account-nav.tpl" active="perfil"}
 *}
<nav class="account-nav">
    <a href="/cuenta"{if $active == 'settings'} class="active"{/if}>General</a>
    <a href="/cuenta/perfil"{if $active == 'perfil'} class="active"{/if}>Información personal</a>
    <a href="/cuenta/password"{if $active == 'password'} class="active"{/if}>Contraseña</a>
    <a href="/cuenta/nick"{if $active == 'nick'} class="active"{/if}>Nombre de usuario</a>
    <a href="/cuenta/avatar"{if $active == 'avatar'} class="active"{/if}>Avatar y portada</a>
</nav>
