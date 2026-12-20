{assign var='shoutId' value=$item.sourceId|default:$item.id}
<div class="profile-shout-actions" data-shout-id="{$shoutId}" data-shout-username="{$shoutUsername}">
    <div class="profile-shout-action-row">
        <button type="button" class="profile-shout-action{if $item.reactedByViewer} is-reacted{/if}"
                data-shout-action="reaction"
                aria-pressed="{if $item.reactedByViewer}true{else}false{/if}"
                title="Reaccionar" aria-label="Reaccionar a este shout">
            <i class="icon-heart" aria-hidden="true"></i>
            <span class="profile-shout-reaction-count">{$item.reactionsCount|default:0}</span>
        </button>
        <button type="button" class="profile-shout-action" data-shout-action="comment"
                aria-expanded="false" title="Comentarios" aria-label="Ver comentarios de este shout">
            <i class="icon-message-circle" aria-hidden="true"></i>
            <span class="profile-shout-comment-count">{$item.commentsCount|default:0}</span>
        </button>
        <button type="button" class="profile-shout-action" data-shout-action="share"
                title="Compartir" aria-label="Compartir este shout">
            <i class="icon-share-2" aria-hidden="true"></i>
            <span>Compartir</span>
        </button>
        <button type="button" class="profile-shout-action" data-shout-action="report"
                aria-expanded="false" title="Denunciar" aria-label="Denunciar este shout">
            <i class="icon-flag" aria-hidden="true"></i>
            <span>Denunciar</span>
        </button>
        {if $item.isHidden}
            <span class="profile-shout-hidden-badge"><i class="icon-eye-off" aria-hidden="true"></i> Oculto</span>
        {/if}
        <span class="profile-shout-action-spacer"></span>
        {if $item.canEdit}
            <button type="button" class="profile-shout-action" data-shout-action="edit"
                    aria-expanded="false" title="Editar" aria-label="Editar este shout">
                <i class="icon-pencil" aria-hidden="true"></i>
            </button>
        {/if}
        {if $item.canDelete}
            <button type="button" class="profile-shout-action" data-shout-action="delete"
                    title="Borrar" aria-label="Borrar este shout">
                <i class="icon-trash-2" aria-hidden="true"></i>
            </button>
        {/if}
        {if $item.canModerate}
            <button type="button" class="profile-shout-action" data-shout-action="hide"
                    title="{if $item.isHidden}Mostrar{else}Ocultar{/if}"
                    aria-label="{if $item.isHidden}Mostrar{else}Ocultar{/if} este shout">
                <i class="{if $item.isHidden}icon-eye{else}icon-eye-off{/if}" aria-hidden="true"></i>
            </button>
        {/if}
    </div>

    <form class="profile-shout-edit-form profile-shout-panel" hidden>
        <label class="sr-only" for="shout-edit-body-{$shoutId}">Editar shout</label>
        <textarea id="shout-edit-body-{$shoutId}" rows="2" maxlength="280">{$item.body|escape:'html'}</textarea>
        <span class="profile-shout-panel-hint">Los adjuntos no cambian al editar.</span>
        <button type="button" class="btn btn-secondary btn-sm" data-shout-action="edit-cancel">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
    </form>

    <div class="profile-shout-comments" hidden>
        <ul class="profile-shout-comments-list"></ul>
        <p class="profile-shout-comments-empty">Todavía no hay comentarios.</p>
        {if !empty($user)}
            <form class="profile-shout-comment-form">
                <label class="sr-only" for="shout-comment-body-{$shoutId}">Escribí un comentario</label>
                <textarea id="shout-comment-body-{$shoutId}" rows="1" maxlength="1000" required
                          placeholder="Escribí un comentario…"></textarea>
                <button type="submit" aria-label="Comentar">
                    <i class="icon-send" aria-hidden="true"></i>
                </button>
            </form>
        {else}
            <p class="profile-shout-comments-login"><a href="/login">Iniciá sesión</a> para comentar.</p>
        {/if}
    </div>
</div>
