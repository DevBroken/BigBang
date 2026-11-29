import { $ } from '/assets/js/dev.bundle.js';
import { Toast } from '/assets/js/plugins/toast.js';

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

$.ready(function () {
    const form = $('#comment-form');
    const body = $('#comment-body');
    const error = $('#comment-error');
    const submit = $('#comment-submit');
    const list = $('#comments-list');
    const noComments = $('#no-comments');
    const postId = form.data('post-id');

    function updateCount(count) {
        if (count !== undefined) {
            $('.comment-count').text(count);
        }
    }

    function addComment(html, parentId) {
        if (parentId > 0) {
            let replies = $('#replies-' + parentId);
            if (!replies.length) {
                const parentLi = $('#comment-' + parentId);
                const existing = parentLi.find('.comment-replies').first();
                if (existing.length) {
                    // Ya hay respuestas renderizadas por el servidor: reutilizar
                    // esa lista en vez de crear una segunda.
                    existing.attr('id', 'replies-' + parentId);
                    replies = $('#replies-' + parentId);
                } else {
                    const holder = $('<ul class="comment-replies" id="replies-' + parentId + '"></ul>');
                    const replyForm = $('#reply-form-' + parentId);
                    if (replyForm.length) {
                        replyForm.before(holder);
                    } else {
                        parentLi.append(holder);
                    }
                    // insertContent() CLONA el nodo, así que la colección
                    // original queda fuera del DOM. Volver a buscar el ya
                    // insertado; si no, el append siguiente no se ve.
                    replies = $('#replies-' + parentId);
                }
            }
            replies.append(html);
            const added = replies.find('li').last();
            if (added.length) added.addClass('comment--reply');
        } else if (list.length) {
            list.prepend(html);
        } else {
            form.after('<ul id="comments-list" class="comments-list"></ul>');
            $('#comments-list').prepend(html);
        }
        if (noComments.length) noComments.hide();
    }

    // --- Comentario principal ---
    submit.click(function () {
        const text = body.val().trim();

        if (text.length < 10) {
            error.text('El comentario debe tener al menos 10 caracteres').show();
            return;
        }

        error.hide();
        submit.prop('disabled', true).html('<i class="icon-loader"></i> Enviando...');

        const fd = $.form({
            _token: form.find('input[name="_token"]').val(),
            body: text
        });

        $.ajax({
            url: '/posts/' + postId + '/comments',
            method: 'POST',
            data: fd,
            success: function (res) {
                if (res.success) {
                    addComment(res.html, 0);
                    updateCount(res.comments_count);
                    body.val('');
                    error.hide();
                    Toast.success('Comentario publicado', { position: 'bottom-left', duration: 3500 });
                } else {
                    error.text(res.error || 'Error al enviar').show();
                }
            },
            complete: function () {
                submit.prop('disabled', false).html('<i class="icon-send"></i> Comentar');
            }
        });
    });

    // --- Responder a un comentario ---
    $(document).on('click', '.comment-reply-btn', function () {
        const id = $(this).data('id');
        const replyForm = $('#reply-form-' + id);
        if (!replyForm.length) return;
        replyForm.removeAttr('hidden');
        replyForm.show();
        const textareaNode = replyForm.find('textarea').nodes[0];
        if (textareaNode) textareaNode.focus();
    });

    $(document).on('click', '.comment-reply-cancel', function () {
        const replyForm = $(this).closest('.comment-reply-form');
        replyForm.hide();
        replyForm.find('textarea').val('');
    });

    $(document).on('submit', '.comment-reply-form', function (e) {
        e.preventDefault();
        const replyForm = $(this);
        const parentId = replyForm.data('parent-id');
        const textarea = replyForm.find('textarea');
        const text = textarea.val().trim();
        const err = replyForm.find('.comment-reply-error');

        if (text.length < 10) {
            err.text('La respuesta debe tener al menos 10 caracteres').removeAttr('hidden').show();
            return;
        }
        err.attr('hidden', 'hidden').hide();

        const fd = $.form({
            _token: replyForm.find('input[name="_token"]').val(),
            body: text,
            parent_id: parentId
        });

        replyForm.find('button[type="submit"]').prop('disabled', true);

        $.ajax({
            url: '/posts/' + postId + '/comments',
            method: 'POST',
            data: fd,
            success: function (res) {
                if (res.success) {
                    addComment(res.html, parentId);
                    updateCount(res.comments_count);
                    textarea.val('');
                    replyForm.hide();
                    Toast.success('Respuesta publicada', { position: 'bottom-left', duration: 3500 });
                } else {
                    err.text(res.error || 'Error al responder').removeAttr('hidden').show();
                }
            },
            complete: function () {
                replyForm.find('button[type="submit"]').prop('disabled', false);
            }
        });
    });

    // --- Votos de comentarios ---
    $(document).on('click', '.comment-vote', function () {
        const btn = $(this);
        const id = btn.data('id');
        const points = btn.data('points');

        btn.prop('disabled', true);
        const fd = $.form({ _token: csrfToken(), points: points });

        $.ajax({
            url: '/posts/comments/' + id + '/vote',
            method: 'POST',
            data: fd,
            success: function (res) {
                if (res.success) {
                    $('#comment-points-' + id).text(res.points);
                }
            },
            complete: function () {
                btn.prop('disabled', false);
            }
        });
    });

    // --- Reacciones del post: favoritos y puntos ---
    $(document).on('click', '.post-view__favorite, .post-view__vote', function () {
        const btn = $(this);
        const action = btn.data('action');
        const postId = $('.post-view__reactions').data('post-id');
        if (!postId) return;

        const isFavorite = action === 'favorite';
        const url = '/posts/' + postId + (isFavorite ? '/favorite' : '/vote');
        const payload = { _token: csrfToken() };
        if (!isFavorite) payload.points = Number(btn.data('points')) || 0;

        btn.attr('disabled', 'disabled');
        const fd = $.form(payload);

        $.ajax({
            url: url,
            method: 'POST',
            data: fd,
            success: function (res) {
                if (!res.success) return;

                if (isFavorite) {
                    $('#post-favorites-' + postId).text(res.count);
                    btn.toggleClass('is-active', res.favorite);
                    btn.attr('aria-pressed', res.favorite ? 'true' : 'false');
                    btn.attr('title', res.favorite ? 'Quitar de favoritos' : 'Añadir a favoritos');
                    Toast.success(res.favorite ? 'Guardado en favoritos' : 'Quitado de favoritos', {
                        position: 'bottom-left',
                        duration: 3500,
                    });
                } else {
                    $('#post-points-' + postId).text(res.points);
                    const active = Number(res.my_vote) > 0;
                    btn.toggleClass('is-active', active);
                    btn.attr('aria-pressed', active ? 'true' : 'false');
                    btn.data('points', active ? 0 : 1);
                    btn.attr('title', active ? 'Quitar voto' : 'Puntos');
                    if (active) {
                        Toast.success('Voto registrado', { position: 'bottom-left', duration: 3500 });
                    } else {
                        Toast('Voto eliminado', { position: 'bottom-left', duration: 3500 });
                    }
                }
            },
            complete: function () {
                btn.removeAttr('disabled');
            }
        });
    });

    // --- Paginación de comentarios ---
    $(document).on('click', '.load-comments-btn', function (e) {
        e.preventDefault();
        const btn = $(this);
        const section = btn.closest('.comments-section');
        const listEl = section.find('.comments-list');
        const pagination = section.find('.comments-pagination');
        const direction = btn.data('direction') || 'next';

        btn.prop('disabled', true).text('Cargando...');

        $.get('/posts/load-comments?post_id=' + btn.data('post-id') + '&cursor=' + btn.data('cursor') + '&direction=' + direction, function (res) {
            if (res.success) {
                if (direction === 'prev') {
                    listEl.prepend(res.html);
                } else {
                    listEl.append(res.html);
                }

                pagination.empty();

                if (res.has_prev && res.prev_cursor) {
                    pagination.append(
                        '<a href="#" class="btn btn-outline load-comments-btn" ' +
                        'data-post-id="' + btn.data('post-id') + '" ' +
                        'data-cursor="' + res.prev_cursor + '" ' +
                        'data-direction="prev"><i class="icon-arrow-up"></i> Comentarios mas nuevos</a>'
                    );
                }

                if (res.has_more && res.next_cursor) {
                    pagination.append(
                        '<a href="#" class="btn btn-outline load-comments-btn" ' +
                        'data-post-id="' + btn.data('post-id') + '" ' +
                        'data-cursor="' + res.next_cursor + '" ' +
                        'data-direction="next"><i class="icon-arrow-down"></i> Cargar mas comentarios</a>'
                    );
                }
            } else {
                btn.prop('disabled', false).text('Error al cargar');
            }
            btn.prop('disabled', false);
        });
    });
});
