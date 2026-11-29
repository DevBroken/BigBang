{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="two-col">
    <div class="two-col-main">
        <div class="flex items-center justify-between mb-4">
            <h1>Posts</h1>
            {if $isLoggedIn}
                <a href="/posts/create" class="btn btn-primary">Crear Post</a>
            {/if}
        </div>

        {if !empty($sticky)}
        <div class="mb-4">
            <h2 class="mb-3 text-secondary text-sm font-semibold">Destacados</h2>
            <div class="grid grid-1 gap-3">
                {foreach $sticky as $post}
                    {include "components/card-sticky-post.tpl" post=$post}
                {/foreach}
            </div>
        </div>
        {/if}

        {if !empty($posts)}
        <h2 class="mb-3 text-secondary text-sm font-semibold">Todos los Posts</h2>
        <div class="grid grid-2 gap-3">
            {foreach $posts as $post}
                {include "components/card-last-post.tpl" post=$post}
            {/foreach}
        </div>

        <div class="posts-pagination mt-4 text-center">
            {if $hasPrev}
                <a href="/posts?prev_cursor={$prevCursor}&direction=prev" class="btn btn-outline">
                    <i class="icon-arrow-left"></i>
                    Posts más nuevos
                </a>
            {/if}

            {if $hasMore}
                <a href="/posts?next_cursor={$nextCursor}&direction=next" class="btn btn-outline">
                    Cargar más posts
                    <i class="icon-arrow-right"></i>
                </a>
            {/if}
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
    </div>

    <aside class="two-col-side">
        {include file="components/widget-zone.tpl"}
    </aside>
</div>
{/block}
