<article class="card card-hover post-card flex gap-3">
    <div class="card-body p-2">
        <div class="post-meta flex items-center justify-between">
            <span class="badge badge-primary">Destacado</span>
            <span class="text-secondary text-xs">{$post->getCreatedAtDate('d/m/Y')}</span>
        </div>
        <h3 class="post-title mb-2">
            <a href="/posts/{$post->slug}" class="text-text text-lg leading-tight font-semibold transition-fast">{$post->title}</a>
        </h3>
        <p class="post-excerpt text-sm text-secondary mb-3">{$post->getExcerpt()}</p>
    </div>
</article>