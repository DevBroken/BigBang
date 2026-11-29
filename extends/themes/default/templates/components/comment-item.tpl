{assign var='isNested' value=$nested|default:false}
{assign var='canInteract' value=$isLoggedIn|default:false}
{assign var='roleLabel' value=$comment->role|default:''|capitalize}
{if $comment->role == 'admin'}{assign var='roleLabel' value='Administrador'}
{elseif $comment->role == 'mod'}{assign var='roleLabel' value='Moderador'}
{elseif $comment->role == 'vip'}{assign var='roleLabel' value='VIP'}
{elseif $comment->role == 'user'}{assign var='roleLabel' value='Usuario'}{/if}

<li class="comment {if $isNested}comment--reply{/if}" id="comment-{$comment->id}" data-comment-id="{$comment->id}">
    <div class="comment-votes">
        {if $canInteract}
            <button type="button" class="comment-vote" data-id="{$comment->id}" data-points="1" title="Votar a favor" aria-label="Votar a favor">
                <i class="icon-chevron-up" aria-hidden="true"></i>
            </button>
        {/if}
        <span class="comment-points" id="comment-points-{$comment->id}">{$comment->points|abbr}</span>
        {if $canInteract}
            <button type="button" class="comment-vote" data-id="{$comment->id}" data-points="-1" title="Votar en contra" aria-label="Votar en contra">
                <i class="icon-chevron-down" aria-hidden="true"></i>
            </button>
        {/if}
    </div>

    <div class="comment-avatar">
        <img src="{$comment->avatarUrl}" alt="" loading="lazy" onerror="this.src='{$comment->avatarFallback}'">
    </div>

    <div class="comment-content">
        <div class="comment-header">
            <a href="/perfil/{$comment->username}" class="comment-author">{$comment->username}</a>
            {if $comment->rankName}<span class="comment-rank">{$comment->rankName}</span>{/if}
            {if $roleLabel}<span class="comment-role comment-role--{$comment->role|default:'user'}">{$roleLabel}</span>{/if}
            <span class="comment-time">{$comment->time_ago}</span>
        </div>

        <p class="comment-body">{$comment->body|escape:'html'|nl2br nofilter}</p>

        {if !$isNested && $canInteract}
            <button type="button" class="comment-reply-btn" data-id="{$comment->id}">
                <i class="icon-reply" aria-hidden="true"></i> Responder
            </button>
        {/if}

        {if count($comment->children) > 0}
            <ul class="comment-replies">
                {foreach $comment->children as $child}
                    {include "components/comment-item.tpl" comment=$child nested=true isLoggedIn=$canInteract csrf=$csrf|default:''}
                {/foreach}
            </ul>
        {/if}

        {if $canInteract}
            <form class="comment-reply-form" id="reply-form-{$comment->id}" data-parent-id="{$comment->id}" hidden>
                <input type="hidden" name="_token" value="{$csrf|default:''}">
                <textarea name="body" class="form-textarea" rows="3" placeholder="Responder a {$comment->username}..." required></textarea>
                <div class="comment-reply-error alert alert-error" hidden></div>
                <div class="comment-reply-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Responder</button>
                    <button type="button" class="btn btn-ghost btn-sm comment-reply-cancel">Cancelar</button>
                </div>
            </form>
        {/if}
    </div>
</li>
