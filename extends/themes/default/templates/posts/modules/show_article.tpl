<article class="post-view">
    {if $post->cover}
        <div class="post-view__cover">
            <img src="{$post->cover}" alt="{$post->title}" class="post-view__cover-img">
        </div>
    {/if}

    <div class="post-view__header">
        {if $post->categoryName}
            <a href="/posts?category={$post->categoryId}" class="post-view__category">{$post->categoryName}</a>
        {/if}

        <h1 class="post-view__title">{$post->title}</h1>

        {if $post->excerpt}
            <p class="post-view__excerpt">{$post->excerpt}</p>
        {/if}

        <div class="post-view__meta">
            <span class="post-view__date">Publicado el {$post->getPublishedDate()}</span>

            {if $isLoggedIn && $user && $user.id == $post->userId}
                <div class="post-view__actions">
                    <a href="/posts/{$post->id}/edit" class="btn btn-ghost btn-sm">
                        <i class="icon-pencil"></i>
                    </a>
                    <form method="POST" action="/posts/{$post->id}" style="display:inline;">
                        <input type="hidden" name="_token" value="{$csrf}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-ghost btn-sm btn-danger" data-confirm="Eliminar este post?">
                            <i class="icon-trash-2"></i>
                        </button>
                    </form>
                </div>
            {/if}
        </div>
    </div>

    <div class="post-view__content">
        {$post->body|markdown nofilter}
    </div>

    <div class="post-view__reactions" data-post-id="{$post->id}">
        {if $isLoggedIn}
            <button type="button" class="post-view__reaction post-view__favorite {if $isFavorite}is-active{/if}" data-action="favorite" title="Añadir/quitar de favoritos" aria-pressed="{if $isFavorite}true{else}false{/if}">
                <i class="icon-heart"></i>
                <span class="post-view__reaction-count" id="post-favorites-{$post->id}">{$post->favoritesCount|abbr}</span>
            </button>
            <button type="button" class="post-view__reaction post-view__vote {if $myVote > 0}is-active{/if}" data-action="vote" data-points="{if $myVote > 0}0{else}1{/if}" title="Puntos" aria-pressed="{if $myVote > 0}true{else}false{/if}">
                <i class="icon-star"></i>
                <span class="post-view__reaction-count" id="post-points-{$post->id}">{$post->points|abbr}</span>
            </button>
        {else}
            <a href="/login" class="post-view__reaction" title="Inicia sesión para guardar">
                <i class="icon-heart"></i>
                <span class="post-view__reaction-count">{$post->favoritesCount|abbr}</span>
            </a>
            <a href="/login" class="post-view__reaction" title="Inicia sesión para votar">
                <i class="icon-star"></i>
                <span class="post-view__reaction-count">{$post->points|abbr}</span>
            </a>
        {/if}
        <a href="#comments" class="post-view__reaction" title="Ver comentarios">
            <i class="icon-message-circle"></i>
            <span class="post-view__reaction-count" id="post-comments-{$post->id}">{$post->commentsCount|abbr}</span>
        </a>
        <div class="post-view__reaction post-view__reaction--views" title="Visitas">
            <i class="icon-eye"></i>
            <span class="post-view__reaction-count">{$post->viewsCount|abbr}</span>
        </div>
    </div>
</article>