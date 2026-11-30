<div class="notif-filters">
    <a href="/notifications" class="notif-filter{if $active_type eq ''} active{/if}">Todas</a>
    <a href="/notifications?type=post" class="notif-filter{if $active_type eq 'post'} active{/if}">
        <i class="icon-file-text"></i> Posts
    </a>
    <a href="/notifications?type=photo" class="notif-filter{if $active_type eq 'photo'} active{/if}">
        <i class="icon-camera"></i> Fotos
    </a>
    <a href="/notifications?type=user_followed" class="notif-filter{if $active_type eq 'user_followed'} active{/if}">
        <i class="icon-user-plus"></i> Seguidores
    </a>
    <a href="/notifications?type=wall" class="notif-filter{if $active_type eq 'wall'} active{/if}">
        <i class="icon-message-square"></i> Muro
    </a>
    <a href="/notifications?type=medal" class="notif-filter{if $active_type eq 'medal'} active{/if}">
        <i class="icon-award"></i> Medallas
    </a>
    <a href="/notifications?type=system" class="notif-filter{if $active_type eq 'system'} active{/if}">
        <i class="icon-bell"></i> Sistema
    </a>
</div>