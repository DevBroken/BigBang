/**
 * Notificaciones en vivo: SSE rápido + polling de reconciliación.
 *
 * Usa dev.bundle.js (mini-jQuery) para DOM/AJAX. EventSource y los timers no
 * tienen equivalente en el bundle y se mantienen nativos.
 */
import { $ } from '../dev.bundle.js';
import { Toast } from './toast.js';

const state = {
    afterId: 0,
    afterTime: 0,
    seen: new Set(),
    source: null,
    pollTimer: null,
    seeded: false,
    seedFailures: 0,
};

const POLL_MS = 60000;
const TOAST_MS = 45000; // entre 45 y 50 s como máximo
const LATEST_URL = '/api/notifications/latest';
const STREAM_URL = '/api/notifications/stream';
const RECENT_URL = '/api/notifications/recent';
const MESSAGE_COUNT_URL = '/api/messages/count';
const MESSAGE_RECENT_URL = '/api/messages/recent';
const MESSAGE_READ_URL = '/api/messages/read-all';

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function toastType(type) {
    if (/comment|message|reply/.test(type)) return 'info';
    if (/like|favorit|follow|points|medal/.test(type)) return 'success';
    if (/warning|unfollow|system/.test(type)) return 'warning';
    return 'info';
}

function safeUrl(url) {
    return typeof url === 'string' && url.startsWith('/') && !url.startsWith('//') ? url : '/notifications';
}

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

/** GET con dev.bundle, resuelto como Promise para poder await. */
function getJson(url) {
    return new Promise(function (resolve) {
        const xhr = $.ajax({
            url: url,
            method: 'GET',
            success: function (data) { resolve(data || null); },
            error: function () { resolve(null); },
        });
        // $.ajax rechaza su promise interna en respuestas no-2xx. El error ya
        // se maneja arriba; evitar un "Uncaught (in promise)" en la consola.
        if (xhr && typeof xhr.catch === 'function') xhr.catch(function () {});
    });
}

function postForm(url, data) {
    return new Promise(function (resolve) {
        const xhr = $.ajax({
            url: url,
            method: 'POST',
            data: $.form(data),
            success: function (res) { resolve(res || null); },
            error: function () { resolve(null); },
        });
        if (xhr && typeof xhr.catch === 'function') xhr.catch(function () {});
    });
}

function advance(item) {
    const id = Number(item.id) || 0;
    const time = Number(item.created_at) || 0;
    if (id > state.afterId) state.afterId = id;
    if (time > state.afterTime) state.afterTime = time;
}

function show(item) {
    if (!item || typeof item !== 'object') return;
    const key = item.id + ':' + (item.count || 1) + ':' + item.created_at;
    if (state.seen.has(key)) return;
    state.seen.add(key);
    if (state.seen.size > 200) state.seen = new Set([...state.seen].slice(-100));
    advance(item);

    const text = escapeHtml(item.text);
    const time = item.time ? '<span class="dev-toast-notif-time">' + escapeHtml(item.time) + '</span>' : '';
    const link = item.url
        ? '<a class="dev-toast-notif-link" href="' + escapeHtml(safeUrl(item.url)) + '">Ver</a>'
        : '';

    const toast = Toast('<span>' + text + '</span> ' + time + ' ' + link, {
        type: toastType(item.type),
        duration: TOAST_MS,
        position: 'bottom-left',
    });
    $(toast).addClass('dev-toast-notif');

    if (item.read === false) bumpBadge(1);
    prependRecent(item);
}

function badgeValue() {
    const raw = ($('#notification-count').text() || '').replace('+', '');
    const n = parseInt(raw, 10);
    return Number.isFinite(n) ? n : 0;
}

function setBadge(count) {
    const badge = $('#notification-count');
    if (!badge.length) return;
    const n = Math.max(0, Number(count) || 0);
    badge.text(n > 99 ? '99+' : String(n));
    badge.prop('hidden', n === 0);
}

function bumpBadge(delta) {
    setBadge(badgeValue() + delta);
}

function notificationNode(item) {
    const link = $('<a class="navbar-dropdown-notification"></a>');
    if (!item.read) link.addClass('unread');
    link.attr('href', safeUrl(item.url));

    const icon = $('<span class="navbar-dropdown-notif-icon icon"></span>');
    icon.addClass(String(item.icon || 'icon-bell'));
    icon.attr('aria-hidden', 'true');

    const content = $('<span class="navbar-dropdown-notification-content"></span>');
    const text = $('<span class="navbar-dropdown-notification-text"></span>');
    text.text(String(item.text || ''));
    const time = $('<span class="navbar-dropdown-notification-time"></span>');
    time.text(String(item.time || ''));
    content.append(text).append(time);
    link.append(icon).append(content);
    return link;
}

function trimList(list) {
    while (list.children().length > 10) {
        list.children().last().remove();
    }
}

function prependRecent(item) {
    const list = $('#notification-list');
    if (!list.length) return;
    list.find('.navbar-dropdown-empty').remove();
    list.prepend(notificationNode(item));
    trimList(list);
}

function renderRecent(items) {
    const list = $('#notification-list');
    if (!list.length) return;
    list.empty();
    if (!Array.isArray(items) || items.length === 0) {
        list.append('<div class="navbar-dropdown-empty">No tienes notificaciones</div>');
        return;
    }
    items.slice(0, 10).forEach(function (item) {
        list.append(notificationNode(item));
    });
}

function setMessageBadge(count) {
    const badge = $('#message-count');
    if (!badge.length) return;
    const n = Math.max(0, Number(count) || 0);
    badge.text(n > 99 ? '99+' : String(n));
    badge.prop('hidden', n === 0);
}

function renderRecentMessages(items) {
    const list = $('#message-list');
    if (!list.length) return;
    list.empty();
    if (!Array.isArray(items) || items.length === 0) {
        list.append('<div class="navbar-dropdown-empty">No tienes mensajes</div>');
        return;
    }
    items.slice(0, 10).forEach(function (item) {
        const link = $('<a class="navbar-dropdown-message"></a>');
        if (item.unread) link.addClass('unread');
        link.attr('href', safeUrl(item.url));
        const icon = $('<span class="navbar-dropdown-notif-icon icon icon-mail"></span>');
        icon.attr('aria-hidden', 'true');
        const content = $('<span class="navbar-dropdown-message-content"></span>');
        const sender = $('<span class="navbar-dropdown-message-text"></span>');
        const text = String(item.text || '');
        sender.text(String(item.sender || '') + ': ' + (text.length > 80 ? text.slice(0, 80) + '…' : text));
        const time = $('<span class="navbar-dropdown-message-time"></span>');
        time.text(String(item.time || ''));
        content.append(sender).append(time);
        link.append(icon).append(content);
        list.append(link);
    });
}

async function loadMessages() {
    const count = await getJson(MESSAGE_COUNT_URL);
    if (count && typeof count.messages === 'number') setMessageBadge(count.messages);
    const recent = await getJson(MESSAGE_RECENT_URL);
    if (recent && Array.isArray(recent.messages)) renderRecentMessages(recent.messages);
}

async function seed() {
    const data = await getJson(LATEST_URL + '?seed=1');
    if (!data || data.seeded !== true) return false;
    state.afterId = Number(data.latest_id) || 0;
    state.afterTime = Number(data.latest_time) || 0;
    setBadge(data.count);
    state.seeded = true;
    const recent = await getJson(RECENT_URL);
    if (recent && Array.isArray(recent.notifications)) renderRecent(recent.notifications);
    await loadMessages();
    return true;
}

async function poll() {
    if (document.hidden) return;
    const data = await getJson(
        LATEST_URL + '?after_id=' + state.afterId + '&after_time=' + state.afterTime
    );
    if (!data || !Array.isArray(data.items)) return;
    data.items.forEach(show);
    if (typeof data.count === 'number') setBadge(data.count);
    await loadMessages();
}

async function markAllMessagesRead() {
    const res = await postForm(MESSAGE_READ_URL, { _token: csrfToken() });
    if (!res || !res.success) return;
    setMessageBadge(0);
    $('#message-list .navbar-dropdown-message').removeClass('unread');
    Toast.success('Mensajes marcados como leídos', { position: 'bottom-left', duration: 3000 });
}

async function markAllRead() {
    const res = await postForm('/api/notifications/read-all', { _token: csrfToken() });
    if (!res || !res.success) return;
    setBadge(0);
    $('#notification-list .navbar-dropdown-notification').removeClass('unread');
    // Volver a sembrar el cursor y la lista: evita que un poll posterior
    // vuelva a mostrar como nuevas notificaciones ya leídas.
    await seed();
    Toast.success('Notificaciones marcadas como leídas', { position: 'bottom-left', duration: 3000 });
}

function connect() {
    if (document.hidden || typeof EventSource === 'undefined' || !state.seeded) return;
    if (state.source && state.source.readyState !== EventSource.CLOSED) return;

    const url = STREAM_URL + '?after_id=' + state.afterId + '&after_time=' + state.afterTime;
    const source = new EventSource(url);
    state.source = source;

    source.addEventListener('notification', function (event) {
        try {
            show(JSON.parse(event.data));
        } catch (e) {
            /* el polling recuperará el evento */
        }
    });
    source.addEventListener('resync', function () {
        source.close();
        state.source = null;
        poll();
    });
    source.addEventListener('heartbeat', function () {});
    source.onerror = function () {
        // No cerrar: EventSource reintenta solo con Last-Event-ID.
    };
}

function onVisibility() {
    if (document.hidden) {
        if (state.source) {
            state.source.close();
            state.source = null;
        }
        return;
    }
    poll();
    connect();
}

async function start() {
    if (state.seeded) return;
    const ok = await seed();
    if (!ok) {
        state.seedFailures += 1;
        if (state.seedFailures <= 3) setTimeout(start, POLL_MS);
        return;
    }
    state.pollTimer = setInterval(poll, POLL_MS);
    $(document).on('visibilitychange', onVisibility);

    const markButton = $('#mark-all-read');
    if (markButton.length) markButton.on('click', markAllRead);
    const markMessagesButton = $('#mark-all-messages-read');
    if (markMessagesButton.length) markMessagesButton.on('click', markAllMessagesRead);

    connect();
}

$.ready(start);

export { start, poll, connect, show, markAllRead };
