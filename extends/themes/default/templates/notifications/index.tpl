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

        {* Notification list *}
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
                        <span class="notif-item-date">{$n->getCreatedAtDate()}</span>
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

<script>
const Notifications = {
    csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',

    markRead: function(id) {
        fetch('/notifications/read', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: '_token=' + encodeURIComponent(this.csrf) + '&id=' + id
        }).then(r => r.json()).then(data => {
            if (data.ok) {
                const item = document.querySelector('.notif-item[data-id="' + id + '"]');
                if (item) item.classList.remove('unread');
                this.updateBadge(-1);
            }
        });
    },

    markAllRead: function() {
        fetch('/notifications/read-all', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: '_token=' + encodeURIComponent(this.csrf)
        }).then(r => r.json()).then(data => {
            if (data.ok) {
                document.querySelectorAll('.notif-item.unread').forEach(item => item.classList.remove('unread'));
                document.getElementById('notification-count').hidden = true;
            }
        });
    },

    remove: function(id) {
        fetch('/notifications/' + id, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: '_token=' + encodeURIComponent(this.csrf)
        }).then(r => r.json()).then(data => {
            if (data.ok) {
                const item = document.querySelector('.notif-item[data-id="' + id + '"]');
                if (item) {
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(20px)';
                    setTimeout(() => item.remove(), 200);
                }
            }
        });
    },

    loadMore: function(cursor) {
        const btn = document.getElementById('notif-load-more-btn');
        if (btn) btn.textContent = 'Cargando...';

        fetch('/notifications/api?cursor=' + encodeURIComponent(cursor), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(data => {
            const list = document.getElementById('notif-list');
            data.items.forEach(n => {
                const html = '<div class="notif-item' + (n.is_read ? '' : ' unread') + '" data-id="' + n.id + '">' +
                    '<div class="notif-item-icon ' + n.color + '"><i class="' + n.icon + '"></i></div>' +
                    '<div class="notif-item-body">' +
                    '<a href="' + n.url + '" class="notif-item-link">' +
                    (n.from_user ? '<span class="notif-item-user">' + n.from_user + '</span> ' : '') +
                    '<span class="notif-item-text">' + n.text + '</span>' +
                    '</a>' +
                    '<span class="notif-item-date">' + n.date_text + '</span>' +
                    '</div>' +
                    '<div class="notif-item-actions">' +
                    '<button class="notif-btn-read" onclick="Notifications.markRead(' + n.id + ')" title="Marcar como leído"><i class="icon-check"></i></button>' +
                    '<button class="notif-btn-delete" onclick="Notifications.remove(' + n.id + ')" title="Eliminar"><i class="icon-trash-2"></i></button>' +
                    '</div></div>';
                list.insertAdjacentHTML('beforeend', html);
            });

            if (data.next_cursor) {
                btn.textContent = 'Cargar más notificaciones';
                btn.onclick = function() { Notifications.loadMore(data.next_cursor); };
            } else {
                btn.parentElement.remove();
            }
        });
    },

    updateBadge: function(delta) {
        const badge = document.getElementById('notification-count');
        if (!badge) return;
        const current = parseInt(badge.textContent) || 0;
        const next = Math.max(0, current + delta);
        badge.textContent = next > 99 ? '99+' : next;
        badge.hidden = next <= 0;
    }
};
</script>
{/block}
