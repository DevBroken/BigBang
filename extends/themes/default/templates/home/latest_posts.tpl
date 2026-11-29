{* Latest Posts Section *}
<section class="section mb-3">
    <div class="section-header border-b border-secondary flex items-center justify-between mb-2">
        <h2 class="section-title flex items-center gap-2 text-xl font-semibold m-0 py-2">
            <i class="icon-file-text text-lg"></i>
            Últimos Posts
        </h2>
        <a href="/posts" class="btn btn-ghost btn-sm">Ver todos</a>
    </div>

    {if !empty($latest_posts)}
        <div class="posts-list flex flex-col gap-3">
            {foreach $latest_posts as $post}
                {include "components/card-last-post.tpl" post=$post}
            {/foreach}
        </div>
    {else}
        <div class="card">
            <div class="card-body text-center">
                <span class="text-secondary block my-3">No hay posts publicados todavía.</span>
                {if $isLoggedIn}
                    <a href="/posts/create" class="btn btn-primary">Sé el primero en publicar</a>
                {/if}
            </div>
        </div>
    {/if}
</section>
