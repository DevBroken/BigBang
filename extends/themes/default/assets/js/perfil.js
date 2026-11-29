import { $ } from '/assets/js/dev.bundle.js';
import { Toast } from '/assets/js/plugins/toast.js';

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

function errorBox(form) {
    return form.find('.profile-modal-error');
}

function showError(form, message) {
    errorBox(form).text(message).removeAttr('hidden').show();
}

function clearError(form) {
    errorBox(form).attr('hidden', 'hidden').hide();
}

$.ready(function () {
    const followBtn = $('#profile-follow-btn');
    const blockBtn = $('#profile-block-btn');
    const messageModal = $('#message-modal');
    const reportModal = $('#report-modal');

    function openModal(modal) {
        modal.removeAttr('hidden');
        modal.show();
    }

    function closeModal(modal) {
        modal.hide();
        modal.attr('hidden', 'hidden');
    }

    function actionRequest(url, payload, onSuccess) {
        const fd = $.form({ _token: csrfToken(), ...payload });
        $.ajax({
            url: url,
            method: 'POST',
            data: fd,
            success: function (res) {
                if (res.success) {
                    onSuccess(res);
                } else {
                    Toast(res.error || 'No se pudo completar la acción', {
                        type: 'error',
                        position: 'bottom-left',
                        duration: 4000,
                    });
                }
            }
        });
    }

    followBtn.click(function () {
        const username = followBtn.data('username');
        const btn = $(this);
        btn.attr('disabled', 'disabled');
        actionRequest('/perfil/' + username + '/follow', {}, function (res) {
            const active = res.following === true;
            btn.toggleClass('is-active', active);
            btn.find('span').text(active ? 'Siguiendo' : 'Seguir');
            btn.find('i').attr('class', 'icon-user-' + (active ? 'check' : 'plus'));
            Toast(active ? 'Ahora sigues a ' + username : 'Dejaste de seguir a ' + username, {
                position: 'bottom-left',
                duration: 3500,
            });
        });
        btn.removeAttr('disabled');
    });

    blockBtn.click(function () {
        const username = blockBtn.data('username');
        const btn = $(this);
        btn.attr('disabled', 'disabled');
        actionRequest('/perfil/' + username + '/block', {}, function (res) {
            const active = res.blocked === true;
            btn.toggleClass('is-active', active);
            btn.find('span').text(active ? 'Desbloquear' : 'Bloquear');
            Toast(active ? 'Usuario bloqueado' : 'Usuario desbloqueado', {
                position: 'bottom-left',
                duration: 3500,
            });
        });
        btn.removeAttr('disabled');
    });

    $('#profile-message-btn').click(function () {
        openModal(messageModal);
        const node = messageModal.find('textarea').nodes[0];
        if (node) node.focus();
    });

    $('#profile-report-btn').click(function () {
        openModal(reportModal);
    });

    $(document).on('click', '.profile-modal-cancel', function () {
        const modal = $(this).closest('.profile-modal');
        closeModal(modal);
    });

    $('#message-form').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const username = form.data('username');
        const body = form.find('textarea').val().trim();
        if (body.length < 5) {
            showError(form, 'El mensaje debe tener al menos 5 caracteres');
            return;
        }
        clearError(form);

        actionRequest('/perfil/' + username + '/message', { body: body }, function () {
            form.find('textarea').val('');
            closeModal(messageModal);
            Toast('Mensaje enviado', { type: 'success', position: 'bottom-left', duration: 3500 });
        });
    });

    $('#report-form').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const username = form.data('username');
        const payload = {
            reason: form.find('select[name="reason"]').val(),
            description: form.find('textarea[name="description"]').val().trim(),
        };
        clearError(form);

        actionRequest('/perfil/' + username + '/report', payload, function () {
            closeModal(reportModal);
            Toast('Reporte enviado. Gracias por avisar.', {
                type: 'success',
                position: 'bottom-left',
                duration: 4000,
            });
        });
    });
});
