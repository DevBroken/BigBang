{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="photos-page">
    <header class="photos-head">
        <div class="photos-head-copy">
            <h1>{$title|default:'Fotos'}</h1>
            <p class="photos-subtitle">{$items|@count} foto{if $items|@count != 1}s{/if} en esta vista</p>
        </div>
        {if $isLoggedIn}
            <a href="/fotos/subir" class="btn btn-primary"><i class="icon-camera"></i> Subir foto</a>
        {/if}
    </header>

    <nav class="settings-tabs photos-tabs" aria-label="Secciones de fotos">
        <a href="/fotos" class="settings-tab{if $mode|default:'all' == 'all'} active{/if}" aria-current="{if $mode|default:'all' == 'all'}page{else}false{/if}">Todas</a>
        {if $isLoggedIn}
            <a href="/fotos/mias" class="settings-tab{if $mode|default:'' == 'mine'} active{/if}" aria-current="{if $mode|default:'' == 'mine'}page{else}false{/if}">Mis fotos</a>
            <a href="/fotos/favoritos" class="settings-tab{if $mode|default:'' == 'favorites'} active{/if}" aria-current="{if $mode|default:'' == 'favorites'}page{else}false{/if}">Favoritos</a>
        {/if}
    </nav>

    {if $created|default:false}
        <div class="alert alert-success" role="status">
            <div class="alert-content"><p class="alert-message">La foto ya está en tu galería.</p></div>
        </div>
    {/if}

    {if $items|@count > 0}
        <div class="photo-grid">
            {foreach $items as $item}
            <article class="photo-card">
                <a href="/fotos/{$item.photo.id}" class="photo-card-image" style="aspect-ratio:{$item.aspect}">
                    <img src="{$item.url}" alt="{$item.photo.title|escape:'html'}" loading="lazy" width="1200" height="900">
                    <span class="photo-card-scrim" aria-hidden="true"></span>
                </a>

                {if $isLoggedIn}
                <form method="POST" action="/fotos/{$item.photo.id}/favorito" class="photo-fav-form">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit"
                            class="photo-fav{if $item.is_favorite} is-active{/if}"
                            aria-pressed="{if $item.is_favorite}true{else}false{/if}"
                            title="{if $item.is_favorite}Quitar de favoritos{else}Guardar en favoritos{/if}">
                        <i class="icon-heart" aria-hidden="true"></i>
                        <span class="sr-only">{if $item.is_favorite}Quitar de favoritos{else}Guardar en favoritos{/if}</span>
                    </button>
                </form>
                {/if}

                <div class="photo-card-body">
                    <a href="/fotos/{$item.photo.id}" class="photo-card-title">{$item.photo.title|escape:'html'}</a>
                    <div class="photo-card-meta">
                        <span class="photo-author">{if $item.photo.author_name}{$item.photo.author_name|escape:'html'}{else}Anónimo{/if}</span>
                        <span class="photo-count"><i class="icon-star" aria-hidden="true"></i> {$item.photo.votes_count}</span>
                        <span class="photo-count"><i class="icon-message-circle" aria-hidden="true"></i> {$item.photo.comments_count}</span>
                        <span class="photo-count"><i class="icon-heart" aria-hidden="true"></i> {$item.photo.favorites_count}</span>
                    </div>
                </div>
            </article>
            {/foreach}
        </div>
    {else}
        <div class="photo-empty">
            <div class="photo-empty-art" aria-hidden="true">
                <span class="photo-empty-frame photo-empty-frame-back"></span>
                <span class="photo-empty-frame photo-empty-frame-front"></span>
                <span class="photo-empty-sun"></span>
            </div>
            <h2>Acá empieza tu galería</h2>
            <p>
                {if $mode|default:'all' == 'favorites'}
                    Guardá fotos con el corazón y aparecerán en esta vista.
                {elseif $mode|default:'all' == 'mine'}
                    Todavía no subiste ninguna imagen. Tu primera foto puede ser cualquier recuerdo.
                {else}
                    Nadie subió fotos todavía. Podés ser la primera persona en hacerlo.
                {/if}
            </p>
            {if $isLoggedIn && $mode|default:'' != 'favorites'}
                <a href="/fotos/subir" class="btn btn-primary"><i class="icon-camera"></i> Subir la primera foto</a>
            {/if}
        </div>
    {/if}
</div>
{/block}
