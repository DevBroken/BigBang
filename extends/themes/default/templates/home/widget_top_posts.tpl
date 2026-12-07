{* Top Posts Widget *}
<div class="card widget">
    <div class="card-header widget-header">
        <h3 class="card-title"><i class="icon-flame" aria-hidden="true"></i> Top Posts</h3>
        <select class="form-select form-select-sm wmax-fit-content" data-widget="top-posts" aria-label="Filtrar posts por tiempo">
            <option value="day">Hoy</option>
            <option value="week">Semana</option>
            <option value="month">Mes</option>
            <option value="all">Siempre</option>
        </select>
    </div>
    <div class="card-body" id="top-posts-list">
        {if !empty($top_posts)}
            <ul class="widget-list">
                {foreach $top_posts as $post}
                    <li class="widget-item">
                        <span class="widget-rank">{$post@iteration}</span>
                        <div>
                            <a href="/posts/{$post['slug']}" class="widget-link">{$post['title']}</a>
                            <span class="widget-meta"><i class="icon-star" aria-hidden="true"></i> {$post['points']}</span>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <div class="alert alert-sm alert-warning justify-center">No hay posts todavía</div>
        {/if}
    </div>
</div>
