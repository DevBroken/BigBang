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