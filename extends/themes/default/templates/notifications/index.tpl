{extends file="layout/base-layout.tpl"}

{block name=head_extra}
    {styles files=["notifications.css"]}
{/block}

{block name=content}
<div class="notifications-page">
    <div class="container-sm">
        {* Header *}
        <div class="notif-header">
            <div class="notif-header-left">
                <h1>Mis Notificaciones</h1>
                <span class="notif-stats">
                    {$stats.unread} no leídas de {$stats.total}
                </span>
            </div>
            <div class="notif-header-right">
                {if $stats.unread > 0}
                <button class="btn btn-ghost btn-sm" onclick="Notifications.markAllRead()">
                    <i class="icon-check-check"></i>
                    Marcar todo leído
                </button>
                {/if}
            </div>
        </div>

        {* Filters *}
        {include file="notifications/index_filters.tpl"}

        {* Notification list *}
        {include file="notifications/index_list.tpl"}

        {* Load more *}
        {if $next_cursor}
        <div class="notif-load-more">
            <button class="btn btn-ghost" id="notif-load-more-btn" onclick="Notifications.loadMore('{$next_cursor}')">
                Cargar más notificaciones
            </button>
        </div>
        {/if}
    </div>
</div>

    {* JS en extends/themes/default/assets/js/notifications.js *}
{/block}
