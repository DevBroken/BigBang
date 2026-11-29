<article class="card card-hover post-item">
    <div class="card-body p-0">
        <div class="post-meta flex items-center justify-between gap-2">
            {if $post->categoryName}
                {include "components/badge-category.tpl" text=$post->categoryName color=$post->categoryColor}
            {/if}
            <span class="text-secondary text-xs">{$post->getCreatedAtDate('d/m/Y')}</span>
        </div>
        <h3 class="post-title mb-2">
            <a href="/posts/{$post->slug}" class="text-text text-lg leading-tight font-semibold transition-fast">{$post->title}</a>
        </h3>
        <p class="post-excerpt text-sm text-secondary mb-3">{$post->getExcerpt()}</p>
        <div class="post-stats flex gap-3">
            <span class="stat text-sm text-secondary"><i class="icon-eye"></i> {$post->viewsCount|abbr}</span>
            <span class="stat text-sm text-secondary"><i class="icon-message-circle"></i> {$post->commentsCount|abbr}</span>
            <span class="stat text-sm text-secondary"><i class="icon-star"></i> {$post->points|abbr}</span>
        </div>
    </div>
</article>