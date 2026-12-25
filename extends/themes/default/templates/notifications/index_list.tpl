<div class="notif-list" id="notif-list">
    {if empty($notifications)}
        <div class="notif-empty">
            <i class="icon-bell-off"></i>
            <p>No tienes notificaciones{if $active_type neq ''} de este tipo{/if}</p>
        </div>
    {else}
        {foreach $notifications as $n}
        <div class="notif-item{if !$n->isRead} unread{/if}" data-id="{$n->id}">
            <div class="notif-item-icon {$n->getColorClass()}">
                <i class="{$n->getIconClass()}"></i>
            </div>
            <div class="notif-item-body">
                <a href="{$n->getUrl()}" class="notif-item-link">
                    {* getText() ya incluye el nombre del actor: no volver a imprimirlo. *}
                    <span class="notif-item-text">{$n->getText()}</span>
                </a>
                <span class="notif-item-date">{$n->createdAt|humandate}</span>
            </div>
            <div class="notif-item-actions">
                <button class="notif-btn-read" onclick="Notifications.markRead({$n->id})" title="Marcar como leído">
                    <i class="icon-check"></i>
                </button>
                <button class="notif-btn-delete" onclick="Notifications.remove({$n->id})" title="Eliminar">
                    <i class="icon-trash-2"></i>
                </button>
            </div>
        </div>
        {/foreach}
    {/if}
</div>