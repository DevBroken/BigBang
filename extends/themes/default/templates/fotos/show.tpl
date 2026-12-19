{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="photos-page">
    <nav class="photos-back" aria-label="Navegación de fotos">
        <a href="/fotos" class="btn btn-ghost"><i class="icon-arrow-left"></i> Todas las fotos</a>
    </nav>

    <div class="photo-detail">
        <figure class="photo-detail-frame" style="aspect-ratio:{$aspect}">
            <img src="{$url}" alt="{$photo.title|escape:'html'}" width="1200" height="900">
        </figure>

        <aside class="photo-detail-panel" aria-label="Detalles de la foto">
            <h1 class="photo-detail-title">{$photo.title|escape:'html'}</h1>

            {if $photo.author_name}
                <p class="photo-detail-author">
                    <span class="photo-avatar"><img src="{$photo.author_avatar_url|default:'/assets/images/brand/Logo-64.webp'}" alt="{$photo.author_name|escape:'html'}" loading="lazy" onerror="this.onerror=null;this.src='{$photo.author_avatar_fallback|default:'/assets/images/brand/Logo-64.png'}'"></span>
                    <span>Subida por <strong>{$photo.author_name|escape:'html'}</strong></span>
                </p>
            {/if}

            {if $photo.description}
                <div class="photo-detail-description">{$photo.description|escape:'html'|nl2br nofilter}</div>
            {/if}

            <dl class="photo-detail-stats">
                <div>
                    <dt>Favoritos</dt>
                    <dd>{$photo.favorites_count}</dd>
                </div>
                {if $photo.width && $photo.height}
                <div>
                    <dt>Resolución</dt>
                    <dd>{$photo.width} × {$photo.height}</dd>
                </div>
                {/if}
            </dl>

            <div class="photo-detail-actions">
                {if $isLoggedIn}
                <form method="POST" action="/fotos/{$photo.id}/favorito">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit" class="btn {if $isFavorite}btn-danger{else}btn-secondary{/if}" aria-pressed="{if $isFavorite}true{else}false{/if}">
                        <i class="icon-heart" aria-hidden="true"></i>
                        {if $isFavorite}Quitar de favoritos{else}Guardar en favoritos{/if}
                    </button>
                </form>
                {/if}

                {if $isOwner}
                <form method="POST" action="/fotos/{$photo.id}/eliminar" data-confirm="¿Borrar esta foto? No se puede deshacer." data-confirm-danger="1">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit" class="btn btn-ghost photo-delete"><i class="icon-trash-2" aria-hidden="true"></i> Borrar</button>
                </form>
                {/if}
            </div>
        </aside>
    </div>
</div>
{/block}
