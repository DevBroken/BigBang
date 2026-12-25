import { $ } from '/assets/js/dev.bundle.js';
import { Toast } from '/assets/js/plugins/toast.js';

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

function showError(form, message) {
    form.find('.messages-compose-error').text(message).removeAttr('hidden').show();
}

function clearError(form) {
    form.find('.messages-compose-error').attr('hidden', 'hidden').hide();
}

// Formatea un timestamp Unix en la zona horaria del navegador (dd/mm/yy hh:mm hs).
function formatLocalTime(ts) {
    const d = new Date(Number(ts) * 1000);
    if (isNaN(d.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + String(d.getFullYear()).slice(-2)
        + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ' hs';
}

function appendBubble(thread, item, meId) {
    if (thread.find('[data-message-id="' + item.id + '"]').length) return;
    const own = Number(item.user_id) === Number(meId);
    const bubble = $('<div class="message-bubble"></div>');
    if (own) bubble.addClass('is-own');
    bubble.attr('data-message-id', String(item.id));

    const meta = $('<div class="message-bubble-meta"></div>');
    meta.append($('<strong></strong>').text(own ? 'Tú' : item.sender));
    if (item.role === 'admin' || item.role === 'mod') {
        meta.append($('<span class="messages-tag messages-tag--staff"></span>').text('Staff'));
    }
    meta.append($('<span></span>').text(item.ts ? formatLocalTime(item.ts) : item.time));
    bubble.append(meta);
    bubble.append($('<p></p>').text(item.body));
    thread.append(bubble);
    const node = thread.nodes[0];
    node.scrollTop = node.scrollHeight;
}

$.ready(function () {
    // Las horas renderizadas por el servidor vienen en su zona: se reescriben
    // en la del navegador (el timestamp Unix guardado no depende de zona).
    document.querySelectorAll('.local-time[data-ts]').forEach(function (el) {
        const formatted = formatLocalTime(el.getAttribute('data-ts'));
        if (formatted) el.textContent = formatted;
    });

    const compose = $('#messages-compose');
    const thread = $('#messages-thread');
    const newForm = $('#compose-new-form');
    const draftEditor = $('#draft-editor');

    // --- Enviar en la conversación abierta ---
    compose.on('submit', function (e) {
        e.preventDefault();
        const textarea = compose.find('textarea');
        const body = textarea.val().trim();
        if (body === '') return;
        clearError(compose);

        $.ajax({
            url: '/mensajes/' + compose.data('id') + '/send',
            method: 'POST',
            data: $.form({ _token: csrfToken(), body: body }),
            success: function (res) {
                if (!res.success) {
                    showError(compose, res.error || 'No se pudo enviar');
                    return;
                }
                textarea.val('');
                Toast.success('Mensaje enviado', { position: 'bottom-left', duration: 3500 });
            }
        });
    });

    // --- Guardar borrador desde el compose ---
    $(document).on('click', '#compose-save-draft', function () {
        const source = newForm.length && !newForm.attr('hidden') ? newForm : compose;
        const body = source.find('textarea[name="body"]').val().trim();
        if (body === '') return;
        $.ajax({
            url: '/mensajes/draft',
            method: 'POST',
            data: $.form({
                _token: csrfToken(),
                body: body,
                conversation_id: compose.length ? compose.data('id') : 0,
                recipient: source.find('input[name="recipient"]').length
                    ? source.find('input[name="recipient"]').val() : '',
            }),
            success: function (res) {
                if (res.success) Toast.success('Borrador guardado', { position: 'bottom-left', duration: 3000 });
            }
        });
    });

    // --- Redactar nuevo mensaje ---
    newForm.on('submit', function (e) {
        e.preventDefault();
        const recipient = newForm.find('input[name="recipient"]').val().trim();
        const body = newForm.find('textarea[name="body"]').val().trim();
        if (recipient === '' || body === '') return;
        clearError(newForm);

        $.ajax({
            url: '/mensajes/send-new',
            method: 'POST',
            data: $.form({ _token: csrfToken(), recipient: recipient, body: body }),
            success: function (res) {
                if (!res.success) {
                    showError(newForm, res.error || 'No se pudo enviar');
                    return;
                }
                window.location.href = '/mensajes/' + res.conversation_id;
            }
        });
    });

    // --- Borradores: abrir, enviar, eliminar ---
    $(document).on('click', '.draft-open', function (e) {
        e.preventDefault();
        const link = $(this);
        draftEditor.removeAttr('hidden').show();
        $('#draft-empty').hide();
        draftEditor.find('input[name="draft_id"]').val(link.data('id'));
        draftEditor.find('textarea').val(link.data('body'));
        $('#draft-recipient').text('Para: ' + link.find('strong').text());
    });

    draftEditor.on('submit', function (e) {
        e.preventDefault();
        const id = draftEditor.find('input[name="draft_id"]').val();
        const body = draftEditor.find('textarea').val().trim();
        if (body === '') return;
        clearError(draftEditor);
        $.ajax({
            url: '/mensajes/draft/' + id + '/send',
            method: 'POST',
            data: $.form({ _token: csrfToken(), body: body }),
            success: function (res) {
                if (!res.success) {
                    showError(draftEditor, res.error || 'No se pudo enviar');
                    return;
                }
                window.location.href = '/mensajes/' + res.conversation_id;
            }
        });
    });

    $(document).on('click', '#draft-delete', function () {
        const id = draftEditor.find('input[name="draft_id"]').val();
        $.ajax({
            url: '/mensajes/draft/' + id + '/delete',
            method: 'POST',
            data: $.form({ _token: csrfToken() }),
            success: function () { window.location.reload(); }
        });
    });

    // --- Polling del hilo: los mensajes nuevos aparecen sin recargar ---
    if (thread.length) {
        const conversationId = thread.data('conversation');
        const meId = thread.data('me') || '0';
        let afterId = 0;
        const last = thread.find('[data-message-id]').last();
        if (last.length) afterId = parseInt(last.attr('data-message-id'), 10) || 0;

        let polling = false;
        function pollNow() {
            if (polling || !conversationId) return;
            polling = true;
            $.ajax({
                url: '/api/messages/thread?c=' + conversationId + '&after_id=' + afterId,
                method: 'GET',
                success: function (data) {
                    if (data && data.success && Array.isArray(data.items)) {
                        data.items.forEach(function (item) {
                            appendBubble(thread, item, meId);
                            afterId = Math.max(afterId, Number(item.id) || 0);
                        });
                    }
                },
                error: function () {},
                complete: function () { polling = false; },
            });
        }

        setInterval(function () {
            // En segundo plano no se pollea; al volver se dispara al instante (abajo).
            if (!document.hidden) pollNow();
        }, 15000);

        // Al volver a la pestaña/ventana, los mensajes que llegaron mientras
        // estaba oculta entran en el acto (mismo criterio que notificaciones).
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) pollNow();
        });
        window.addEventListener('focus', pollNow);
    }
});
