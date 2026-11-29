{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="account-page">
    <h1>Configuración de cuenta</h1>

    {include file="cuenta/nav.tpl" active="settings"}

    <div class="account-content">
        <div class="account-card">
            <h2>Información general</h2>
            <dl class="info-list">
                <dt>Nombre de usuario</dt>
                <dd>{$user->username}</dd>
                <dt>Email</dt>
                <dd>{$user->email}</dd>
                <dt>Rol</dt>
                <dd>{$user->role}</dd>
                <dt>Miembro desde</dt>
                <dd>{$user->createdAt|date_format:"%d/%m/%Y"}</dd>
            </dl>
        </div>

        {if !empty($config.avatar)}
        <div class="account-card">
            <h2>Avatar actual</h2>
            <picture>
                <source srcset="/uploads/avatars/{$config.avatar}-120.webp" type="image/webp">
                <img src="/uploads/avatars/{$config.avatar}-120.png" alt="Avatar" class="avatar-preview">
            </picture>
        </div>
        {/if}

        {if !empty($config.cover)}
        <div class="account-card">
            <h2>Portada actual</h2>
            <picture>
                <source srcset="/uploads/covers/{$config.cover}.webp" type="image/webp">
                <img src="/uploads/covers/{$config.cover}.png" alt="Portada" class="cover-preview">
            </picture>
        </div>
        {/if}
    </div>
</div>
{/block}
