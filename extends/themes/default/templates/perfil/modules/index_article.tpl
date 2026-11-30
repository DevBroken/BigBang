<aside class="profile-sidebar">
    <section class="side-card" aria-labelledby="side-followers-title">
        <h2 class="side-title" id="side-followers-title">
            <i class="icon-users" aria-hidden="true"></i> Seguidores
        </h2>
        {if !empty($followers)}
            <ul class="side-avatars">
                {foreach from=$followers item=f}
                    {include file="perfil/modules/_article_follow_user.tpl"}
                {/foreach}
            </ul>
        {else}
            <p class="side-empty">Todavía no tiene seguidores.</p>
        {/if}
    </section>

    <section class="side-card" aria-labelledby="side-following-title">
        <h2 class="side-title" id="side-following-title">
            <i class="icon-user-plus" aria-hidden="true"></i> Siguiendo
        </h2>
        {if !empty($following)}
            <ul class="side-avatars">
                {foreach from=$following item=f}
                    {include file="perfil/modules/_article_follow_user.tpl"}
                {/foreach}
            </ul>
        {else}
            <p class="side-empty">Todavía no sigue a nadie.</p>
        {/if}
    </section>

    <section class="side-card" aria-labelledby="side-comments-title">
        <h2 class="side-title" id="side-comments-title">
            <i class="icon-message-circle" aria-hidden="true"></i> Últimos comentarios
        </h2>
        {if !empty($comments)}
            <ul class="side-comments">
                {foreach from=$comments item=comment}
                    <li class="side-comment">
                        <p class="side-comment-body">{$comment->body|truncate:110}</p>
                        <div class="side-comment-meta">
                            <a href="/posts/{$comment->postSlug}" class="side-comment-post">{$comment->postTitle|truncate:40}</a>
                            <span class="side-comment-time">{$comment->time_ago}</span>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <p class="side-empty">Todavía no ha comentado en ningún post.</p>
        {/if}
    </section>

    {* Widgets configurados para la zona Perfil en /admin/mods *}
    {include file="components/widget-zone.tpl"}
</aside>