<div class="profile-main">
    <section class="profile-posts" aria-labelledby="profile-posts-title">
        <h2 class="section-title" id="profile-posts-title">Últimos posts</h2>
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
            <a href="/perfil/{$profile.username}/posts" class="btn btn-secondary">Ver todos los posts</a>
        {else}
            <p class="empty-state">Este usuario aún no ha publicado nada.</p>
        {/if}
    </section>
</div>