{extends file="layout/base-layout.tpl"}
{block name=json_ld}{strip}
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Article",
    "headline": "{$post->title}",
    "description": "{$post->excerpt|default:$post->getExcerpt()|truncate:200}",
    "author": {
        "@type": "Person",
        "name": "{$post->authorName}"
    },
    "datePublished": "{$post->getPublishedDate('Y-m-d')}",
    "image": "{$post->cover}"
}
</script>
{/strip}{/block}

{block name=content}
<div class="container container-lg">
    <div class="two-col">
        <div class="two-col-main">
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
                    {$post->body}
                </div>

                {if $post->tags}
                    <div class="post-view__tags">
                        {foreach split($post->tags, ',') as $tag}
                            <a href="/posts/tag/{$tag|trim}" class="post-view__tag">{$tag|trim}</a>
                        {/foreach}
                    </div>
                {/if}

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
        </div>

        <aside class="two-col-side post-side">
            {if $authorData}
                <div class="widget widget--author">
                    <div class="widget__body">
                        <div class="widget__author">
                            <div class="widget__author-avatar-wrap">
                                <picture>
                                    <source srcset="{$authorData.avatar_url}" type="image/webp">
                                    <img src="{$authorData.avatar_fallback}" alt="{$authorData.username|escape:'html'}" class="widget__author-avatar" loading="lazy">
                                </picture>
                                {if $authorData.is_online}<span class="widget__author-online" title="En línea"></span>{/if}
                            </div>
                            <div class="widget__author-info">
                                <a href="/perfil/{$authorData.username|escape:'url'}" class="widget__author-name">{$authorData.username|escape:'html'}</a>
                                <span class="widget__author-role">{$authorData.role_label|escape:'html'}{if $authorData.rank_name} · {$authorData.rank_name|escape:'html'}{/if}</span>
                            </div>
                        </div>
                        <div class="widget__author-stats">
                            <div><strong>{$authorData.posts_count|abbr}</strong><span>Posts</span></div>
                            <div><strong>{$authorData.followers|abbr}</strong><span>Seguidores</span></div>
                            <div><strong>{$authorData.points|abbr}</strong><span>Puntos</span></div>
                        </div>
                        <a href="/perfil/{$authorData.username|escape:'url'}" class="widget__author-link">Ver perfil →</a>
                    </div>
                </div>
            {/if}

            <div class="widget widget--poststats">
                <div class="widget__header"><h3 class="widget__title">Este post</h3></div>
                <div class="widget__body">
                    <div class="widget__stats-grid">
                        <div><i class="icon-eye"></i><strong>{$post->viewsCount|abbr}</strong><span>Visitas</span></div>
                        <div><i class="icon-star"></i><strong>{$post->points|abbr}</strong><span>Puntos</span></div>
                        <div><i class="icon-message-circle"></i><strong>{$post->commentsCount|abbr}</strong><span>Comentarios</span></div>
                        <div><i class="icon-heart"></i><strong>{$post->favoritesCount|abbr}</strong><span>Favoritos</span></div>
                        <div><i class="icon-users"></i><strong>{$postFollowers|abbr}</strong><span>Seguidores</span></div>
                        <div><i class="icon-calendar"></i><strong>{$post->getPublishedDate()}</strong><span>Publicado</span></div>
                    </div>
                </div>
            </div>

            {if $authorPosts|count > 0}
                <div class="widget widget--authorposts">
                    <div class="widget__header"><h3 class="widget__title">Más de {$authorData.username|default:$post->authorName|escape:'html'}</h3></div>
                    <div class="widget__body">
                        {foreach $authorPosts as $mine}
                            <a href="/posts/{$mine->slug}" class="widget__mini-post">
                                <span class="widget__mini-icon"><i class="icon-file-text"></i></span>
                                <span class="widget__mini-title">{$mine->title|truncate:52}</span>
                                <span class="widget__mini-count">{$mine->points|abbr}</span>
                            </a>
                        {/foreach}
                    </div>
                </div>
            {/if}

            {if $relatedPosts|count > 0}
                <div class="widget widget--related">
                    <div class="widget__header">
                        <h3 class="widget__title">Posts Relacionados</h3>
                    </div>
                    <div class="widget__body">
                        {foreach $relatedPosts as $related}
                            <a href="/posts/{$related->slug}" class="widget__related-post">
                                {if $related->cover}
                                    <img src="{$related->cover}" alt="{$related->title}" class="widget__related-cover" loading="lazy">
                                {/if}
                                <div class="widget__related-info">
                                    <span class="widget__related-title">{$related->title|truncate:60}</span>
                                    <span class="widget__related-meta">{$related->viewsCount|abbr} vistas · {$related->points|abbr} pts</span>
                                </div>
                            </a>
                        {/foreach}
                    </div>
                </div>
            {/if}

            {if $topTags|count > 0}
                <div class="widget widget--tags">
                    <div class="widget__header">
                        <h3 class="widget__title">Tags populares</h3>
                    </div>
                    <div class="widget__body">
                        <div class="widget__tags">
                            {foreach $topTags as $tag}
                                <a href="/posts/tag/{$tag|escape:'url'}" class="widget__tag">{$tag|escape:'html'}</a>
                            {/foreach}
                        </div>
                    </div>
                </div>
            {/if}

            {* Widgets configurados para la zona Posts en /admin/mods *}
            {include file="components/widget-zone.tpl"}
        </aside>
    </div>

    <div class="mt-4">
        <a href="/posts" class="btn btn-ghost">
            <i class="icon-arrow-left"></i>
            Volver a posts
        </a>
    </div>

    <section class="comments-section mt-4" id="comments">
        <h2 class="section-title flex items-center gap-2 text-xl font-semibold m-0 py-2">
            <i class="icon-message-circle"></i>
            Comentarios (<span class="comment-count">{$post->commentsCount}</span>)
        </h2>

        {if $isLoggedIn}
            <form id="comment-form" class="comment-form" data-post-id="{$post->id}">
                <input type="hidden" name="_token" value="{$csrf}">
                <textarea id="comment-body" name="body" class="form-textarea" placeholder="Escribe un comentario..." required></textarea>
                <div id="comment-error" class="alert alert-error" style="display: none;"></div>
                <button type="button" id="comment-submit" class="btn btn-primary mt-2">
                    <i class="icon-send"></i> Comentar
                </button>
            </form>
        {else}
            <div class="alert alert-info">
                <a href="/login" class="btn btn-primary btn-sm">Iniciar sesión</a> para comentar.
            </div>
        {/if}

        {if !empty($comments)}
            <ul id="comments-list" class="comments-list">
                {foreach $comments as $comment}
                    {include "components/comment-item.tpl" comment=$comment isLoggedIn=$isLoggedIn csrf=$csrf}
                {/foreach}
            </ul>

            <div class="comments-pagination mt-4 text-center">
                {if $hasPrevComments}
                    <a href="/posts/load-comments"
                       class="btn btn-outline load-comments-btn"
                       data-post-id="{$post->id}"
                       data-cursor="{$prevCursor}"
                       data-direction="prev">
                        <i class="icon-arrow-up"></i>
                        Comentarios más nuevos
                    </a>
                {/if}

                {if $hasMoreComments}
                    <a href="/posts/load-comments"
                       class="btn btn-outline load-comments-btn"
                       data-post-id="{$post->id}"
                       data-cursor="{$nextCursor}"
                       data-direction="next">
                        <i class="icon-arrow-down"></i>
                        Cargar más comentarios
                    </a>
                {/if}
            </div>
        {else}
            <div id="no-comments" class="alert alert-secondary text-center">
                No hay comentarios todavía. Sé el primero en comentar.
            </div>
        {/if}
    </section>
</div>
{/block}