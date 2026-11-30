{if $isLoggedIn && !$isOwnProfile && $canMessage}
    <div class="profile-actions">
        <button type="button" class="btn btn-primary btn-sm profile-action" id="profile-message-btn">
            <i class="icon-mail" aria-hidden="true"></i> Enviar mensaje
        </button>
        <button type="button" class="btn btn-secondary btn-sm profile-action profile-follow {if $isFollowing}is-active{/if}" id="profile-follow-btn" data-username="{$profile.username|escape:'html'}">
            <i class="icon-user-{if $isFollowing}check{else}plus{/if}" aria-hidden="true"></i>
            <span>{if $isFollowing}Siguiendo{else}Seguir{/if}</span>
        </button>
        <button type="button" class="btn btn-ghost btn-sm profile-action profile-block {if $isBlocked}is-active{/if}" id="profile-block-btn" data-username="{$profile.username|escape:'html'}">
            <i class="icon-ban" aria-hidden="true"></i>
            <span>{if $isBlocked}Desbloquear{else}Bloquear{/if}</span>
        </button>
        <button type="button" class="btn btn-ghost btn-sm profile-action" id="profile-report-btn">
            <i class="icon-flag" aria-hidden="true"></i> Denunciar
        </button>
    </div>
{/if}