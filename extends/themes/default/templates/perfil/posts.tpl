{extends file="layout/base-layout.tpl"}

{block name=title}
    <title>{$title}</title>
{/block}

{block name=content}
<div class="profile-page">
    <div class="profile-header-mini">
        <picture>
            <source srcset="{$profile.avatarFallback}" type="image/png">
            <img src="{$profile.avatarUrl}" alt="{$profile.username}" class="avatar-img">
        </picture>
        <h1>Posts de {$profile.username}</h1>
        <a href="/perfil/{$profile.username}" class="btn btn-sm">Volver al perfil</a>
    </div>

    <div class="two-col">
    <div class="two-col-main">
    <div class="profile-posts">
        {if !empty($posts)}
            <div class="posts-list">
                {foreach from=$posts item=post}
                    <article class="post-card">
                        <h3><a href="/posts/{$post->slug}">{$post->title}</a></h3>
                        {if $post->excerpt}
                            <p class="post-excerpt">{$post->excerpt}</p>
                        {/if}
                        <div class="post-meta">
                            <span>{$post->createdAt|date_format:"%d/%m/%Y"}</span>
                            <span>{$post->points} puntos</span>
                            <span>{$post->commentsCount} comentarios</span>
                        </div>
                    </article>
                {/foreach}
            </div>

            {if $page > 1}
                <a href="?page={$page - 1}" class="btn btn-secondary">Anterior</a>
            {/if}
            <a href="?page={$page + 1}" class="btn btn-secondary">Siguiente</a>
        {else}
            <p class="empty-state">Este usuario aún no ha publicado nada.</p>
        {/if}
    </div>
    </div>

    <aside class="two-col-side">
        {include file="components/widget-zone.tpl"}
    </aside>
    </div>
</div>
{/block}
