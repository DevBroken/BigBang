import { $ } from '/assets/js/dev.bundle.js';

/**
 * Notificaciones: marcar leídas, eliminar y paginación.
 * Se expone en window porque los manejadores onclick del markup lo buscan ahí.
 */

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

function request(url, method, data, onSuccess) {
    return $.ajax({
        url: url,
        method: method,
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        data: data ? new URLSearchParams(data).toString() : null,
        success: onSuccess
    });
}

function itemNode(id) {
    return $('.notif-item[data-id="' + id + '"]');
}

function badgeNode() {
    return $('#notification-count');
}

function updateBadge(delta) {
    const badge = badgeNode();
    if (badge.length === 0) {
        return;
    }

    const current = parseInt(badge.text(), 10) || 0;
    const next = Math.max(0, current + delta);
    badge.text(next > 99 ? '99+' : next);
    badge.prop('hidden', next <= 0);
}

window.Notifications = {
    updateBadge: updateBadge,

    markRead: function(id) {
        request('/notifications/read', 'POST', { _token: csrfToken(), id: id }, function(data) {
            if (data.ok) {
                itemNode(id).removeClass('unread');
                updateBadge(-1);
            }
        });
    },

    markAllRead: function() {
        request('/notifications/read-all', 'POST', { _token: csrfToken() }, function(data) {
            if (data.ok) {
                $('.notif-item.unread').removeClass('unread');
                badgeNode().prop('hidden', true);
            }
        });
    },

    remove: function(id) {
        request('/notifications/' + id, 'DELETE', { _token: csrfToken() }, function(data) {
            if (data.ok) {
                const item = itemNode(id);
                if (item.length) {
                    item.css({ opacity: '0', transform: 'translateX(20px)' });
                    setTimeout(function() { item.remove(); }, 200);
                }
            }
        });
    },

    loadMore: function(cursor) {
        const button = $('#notif-load-more-btn');
        if (button.length) {
            button.text('Cargando...');
        }

        $.ajax({
            url: '/notifications/api?cursor=' + encodeURIComponent(cursor),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(data) {
                const html = data.items.map(function(n) {
                    const fromUser = n.from_user
                        ? `<span class="notif-item-user">${n.from_user}</span> `
                        : '';

                    return `<div class="notif-item${n.is_read ? '' : ' unread'}" data-id="${n.id}">
                        <div class="notif-item-icon ${n.color}"><i class="${n.icon}"></i></div>
                        <div class="notif-item-body">
                            <a href="${n.url}" class="notif-item-link">
                                ${fromUser}
                                <span class="notif-item-text">${n.text}</span>
                            </a>
                            <span class="notif-item-date">${n.date_text}</span>
                        </div>
                        <div class="notif-item-actions">
                            <button class="notif-btn-read" onclick="Notifications.markRead(${n.id})" title="Marcar como leído"><i class="icon-check"></i></button>
                            <button class="notif-btn-delete" onclick="Notifications.remove(${n.id})" title="Eliminar"><i class="icon-trash-2"></i></button>
                        </div>
                    </div>`;
                }).join('');

                $('#notif-list').append(html);

                if (data.next_cursor) {
                    button.text('Cargar más notificaciones');
                    button.attr('onclick', 'Notifications.loadMore(' + JSON.stringify(String(data.next_cursor)) + ')');
                } else {
                    button.parent().remove();
                }
            }
        });
    }
};
