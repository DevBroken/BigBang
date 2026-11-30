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
