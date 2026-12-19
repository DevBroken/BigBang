{* Latest Comments Widget *}
<div class="card widget">
    <div class="card-header widget-header">
        <h3 class="card-title"><i class="icon-message-circle" aria-hidden="true"></i> Últimos Comentarios</h3>
    </div>
    <div class="card-body">
        {if !empty($latest_comments)}
            <ul class="widget-list">
                {foreach $latest_comments as $comment}
                    <li class="widget-item">
                        <div class="widget-avatar">
                            <div class="avatar avatar-sm">
                                <img src="{$comment->avatarUrl}" alt="{$comment->username|escape:'html'}" loading="lazy" onerror="this.onerror=null;this.src='{$comment->avatarFallback}'">
                            </div>
                        </div>
                        <div>
                            <a href="/posts/{$comment->postSlug}#comment-{$comment->id}" class="widget-link">{$comment->username}</a>
                            <span class="widget-meta">{$comment->time_ago}</span>
                            <p class="widget-comment-text">{$comment->body|truncate:60}</p>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <div class="alert alert-sm alert-warning justify-center">No hay comentarios todavía</div>
        {/if}
    </div>
</div>
