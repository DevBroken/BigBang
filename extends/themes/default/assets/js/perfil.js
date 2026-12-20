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

    // --- Contadores de las píldoras ----------------------------------
    // Si el conteo era 0 la píldora no trae badge en el HTML: hay que
    // crearlo, si no el primer shout no «cuenta» hasta recargar.
    function ensureBadge(link) {
        let badge = link.querySelector('.profile-feed-filter-count');
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'profile-feed-filter-count';
            link.appendChild(badge);
        }
        return badge;
    }

    function setPillCount(selector, count) {
        const link = document.querySelector(selector);
        if (!link || typeof count !== 'number') return;
        ensureBadge(link).textContent = String(count);
    }

    function bumpPill(link) {
        if (!link) return;
        const badge = ensureBadge(link);
        const n = parseInt(badge.textContent, 10);
        badge.textContent = String((Number.isNaN(n) ? 0 : n) + 1);
    }

    function applyCounts(counts) {
        if (counts) {
            setPillCount('.profile-feed-filter', counts.todos);
            setPillCount('a[href*="tipo=shouts"]', counts.shouts);
        } else {
            bumpPill(document.querySelector('.profile-feed-filter'));
            bumpPill(document.querySelector('a[href*="tipo=shouts"]'));
        }
    }

    // --- Texto con hashtags y URLs convertidos en enlaces (sin innerHTML)
    function appendLinkified(parent, text) {
        const re = /(https?:\/\/[^\s]+|#[\p{L}\p{N}_]+)/gu;
        let last = 0;
        let m;
        while ((m = re.exec(text)) !== null) {
            const token = m[0];
            const isTag = token.charAt(0) === '#';
            let value = token;
            let suffix = '';
            if (!isTag) {
                while (value.length > 0 && /[.,;:!?]$/.test(value)) {
                    suffix = value.slice(-1) + suffix;
                    value = value.slice(0, -1);
                }
                if (value.endsWith(')') && !value.includes('(')) {
                    suffix = ')' + suffix;
                    value = value.slice(0, -1);
                }
            }

            if (m.index > last) parent.appendChild(document.createTextNode(text.slice(last, m.index)));

            const a = document.createElement('a');
            if (isTag) {
                a.href = '/hashtag/' + encodeURIComponent(value.slice(1));
                a.className = 'profile-shout-hashtag';
            } else {
                a.href = value;
                a.target = '_blank';
                a.rel = 'noopener noreferrer nofollow';
            }
            a.textContent = value;
            parent.appendChild(a);

            if (suffix) parent.appendChild(document.createTextNode(suffix));
            last = m.index + token.length;
        }
        if (last < text.length) parent.appendChild(document.createTextNode(text.slice(last)));
    }

    const shoutForm = $('#shout-form');
    if (shoutForm.nodes[0]) {
        const username = shoutForm.data('username');
        const shoutTextarea = shoutForm.find('textarea').nodes[0];
        const shoutCount = $('#shout-count').nodes[0];
        const shoutSubmit = $('#shout-submit').nodes[0];
        const previewsBox = document.getElementById('shout-previews');
        const fileInput = document.getElementById('shout-file-input');
        const SHOUT_MAX = 280;
        const MAX_IMAGES = 4;
        /** Adjuntos elegidos, todavía no publicados: [{type, url}] */
        const attachments = [];

        function updateShoutCount() {
            if (shoutCount) shoutCount.textContent = String(SHOUT_MAX - shoutTextarea.value.length);
        }
        shoutTextarea.addEventListener('input', updateShoutCount);
        updateShoutCount();

        function hostOf(url) {
            try {
                return new URL(url).host;
            } catch (e) {
                return url;
            }
        }

        function makeLinkCard(att) {
            const a = document.createElement('a');
            a.className = 'profile-shout-linkcard';
            a.href = att.url;
            a.target = '_blank';
            a.rel = 'noopener noreferrer nofollow';

            const icon = document.createElement('i');
            icon.className = att.type === 'video' ? 'icon-play-circle' : 'icon-link';
            icon.setAttribute('aria-hidden', 'true');

            const textSpan = document.createElement('span');
            textSpan.className = 'profile-shout-linkcard-text';
            const title = document.createElement('strong');
            title.textContent = att.type === 'video' ? 'Ver video' : (att.host || hostOf(att.url));
            const sub = document.createElement('span');
            sub.textContent = att.type === 'video' ? (att.host || hostOf(att.url)) : att.url;
            textSpan.append(title, sub);

            const ext = document.createElement('i');
            ext.className = 'icon-external-link';
            ext.setAttribute('aria-hidden', 'true');

            a.append(icon, textSpan, ext);
            return a;
        }

        function appendAttachments(bodyEl, list) {
            if (!list || !list.length) return;
            const wrap = document.createElement('div');
            wrap.className = 'profile-shout-attachments';

            list.forEach(function (att) {
                if (att.type === 'image') {
                    const a = document.createElement('a');
                    a.className = 'profile-shout-image';
                    a.href = att.url;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    const img = document.createElement('img');
                    img.src = att.url;
                    img.alt = 'Imagen del shout';
                    img.loading = 'lazy';
                    a.appendChild(img);
                    wrap.appendChild(a);
                } else if (att.type === 'video' && att.embedUrl) {
                    const box = document.createElement('div');
                    box.className = 'profile-shout-video';
                    const frame = document.createElement('iframe');
                    frame.src = att.embedUrl;
                    frame.title = 'Video del shout';
                    frame.loading = 'lazy';
                    frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture';
                    frame.allowFullscreen = true;
                    box.appendChild(frame);
                    wrap.appendChild(box);
                } else if (att.type === 'video' || att.type === 'link') {
                    wrap.appendChild(makeLinkCard(att));
                }
            });

            if (wrap.childNodes.length) bodyEl.appendChild(wrap);
        }

        // --- Previews y estado de adjuntos del composer --------------------
        function renderPreviews() {
            if (!previewsBox) return;
            previewsBox.textContent = '';

            attachments.forEach(function (att, index) {
                const chip = document.createElement('div');
                chip.className = 'profile-shout-preview ' + (att.type === 'image' ? 'is-image' : 'is-chip');

                if (att.type === 'image') {
                    const img = document.createElement('img');
                    img.src = att.url;
                    img.alt = '';
                    chip.appendChild(img);
                } else {
                    const icon = document.createElement('i');
                    icon.className = att.type === 'video' ? 'icon-play-circle' : 'icon-link';
                    icon.setAttribute('aria-hidden', 'true');
                    const label = document.createElement('span');
                    label.textContent = hostOf(att.url);
                    chip.append(icon, label);
                }

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'profile-shout-preview-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', 'Quitar adjunto');
                remove.addEventListener('click', function () {
                    attachments.splice(index, 1);
                    renderPreviews();
                });
                chip.appendChild(remove);
                previewsBox.appendChild(chip);
            });
        }

        function addAttachment(type, url) {
            url = url.trim();
            if (!url) return false;

            if (type === 'image') {
                if (attachments.filter(function (a) { return a.type === 'image'; }).length >= MAX_IMAGES) {
                    Toast('Puedes adjuntar como máximo ' + MAX_IMAGES + ' imágenes', {
                        type: 'error', position: 'bottom-left', duration: 4000,
                    });
                    return false;
                }
                if (attachments.some(function (a) { return a.type === 'image' && a.url === url; })) return false;
            } else {
                // Enlace y video: solo uno de cada tipo; el nuevo reemplaza al anterior.
                const existing = attachments.findIndex(function (a) { return a.type === type; });
                if (existing >= 0) attachments.splice(existing, 1);
            }

            attachments.push({ type: type, url: url });
            renderPreviews();
            return true;
        }

        function validHttpUrl(value) {
            try {
                const u = new URL(value);
                return u.protocol === 'http:' || u.protocol === 'https:';
            } catch (e) {
                return false;
            }
        }

        // --- Paneles de enlace / imagen / video ----------------------------
        const panels = {
            link: { tool: document.getElementById('shout-toggle-link'), panel: document.getElementById('shout-link-panel') },
            image: { tool: document.getElementById('shout-toggle-image'), panel: document.getElementById('shout-image-panel') },
            video: { tool: document.getElementById('shout-toggle-video'), panel: document.getElementById('shout-video-panel') },
        };

        function closeAllPanels() {
            Object.keys(panels).forEach(function (key) {
                if (panels[key].panel) panels[key].panel.setAttribute('hidden', 'hidden');
                if (panels[key].tool) panels[key].tool.setAttribute('aria-expanded', 'false');
            });
        }

        Object.keys(panels).forEach(function (key) {
            const entry = panels[key];
            if (!entry.tool || !entry.panel) return;
            entry.tool.addEventListener('click', function () {
                const wasHidden = entry.panel.hasAttribute('hidden');
                closeAllPanels();
                if (wasHidden) {
                    entry.panel.removeAttribute('hidden');
                    entry.tool.setAttribute('aria-expanded', 'true');
                    const input = entry.panel.querySelector('input[type="url"]');
                    if (input) input.focus();
                }
            });
        });

        function addUrlAttachment(type, inputEl) {
            if (!inputEl) return;
            const value = inputEl.value.trim();
            if (!value) return;
            if (!validHttpUrl(value)) {
                Toast('Pegá una URL http(s) válida', { type: 'error', position: 'bottom-left', duration: 4000 });
                inputEl.focus();
                return;
            }
            if (addAttachment(type, value)) {
                inputEl.value = '';
                closeAllPanels();
            }
        }

        const linkUrlInput = document.getElementById('shout-link-url');
        const imageUrlInput = document.getElementById('shout-image-url');
        const videoUrlInput = document.getElementById('shout-video-url');

        const linkAdd = document.getElementById('shout-link-add');
        if (linkAdd) linkAdd.addEventListener('click', function () { addUrlAttachment('link', linkUrlInput); });
        const videoAdd = document.getElementById('shout-video-add');
        if (videoAdd) videoAdd.addEventListener('click', function () { addUrlAttachment('video', videoUrlInput); });
        const imageAdd = document.getElementById('shout-image-add');
        if (imageAdd) {
            imageAdd.addEventListener('click', function () {
                if (!imageUrlInput) return;
                const value = imageUrlInput.value.trim();
                if (!value) return;
                if (!validHttpUrl(value)) {
                    Toast('Pegá una URL http(s) válida', { type: 'error', position: 'bottom-left', duration: 4000 });
                    imageUrlInput.focus();
                    return;
                }
                if (addAttachment('image', value)) {
                    imageUrlInput.value = '';
                    closeAllPanels();
                }
            });
        }

        // Enter dentro de un panel adjunta, no envía el shout.
        [linkUrlInput, imageUrlInput, videoUrlInput].forEach(function (input, i) {
            if (!input) return;
            input.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                [linkAdd, imageAdd, videoAdd][i]?.click();
            });
        });

        // --- Subida de imágenes desde la PC --------------------------------
        function uploadImageFile(file) {
            return new Promise(function (resolve, reject) {
                $.ajax({
                    url: '/perfil/' + username + '/shout-image',
                    method: 'POST',
                    data: $.form({ _token: csrfToken(), image: file }),
                    success: function (res) {
                        if (res && res.success && res.url) {
                            resolve(res.url);
                        } else {
                            reject(new Error((res && res.error) || 'No se pudo subir la imagen.'));
                        }
                    },
                    error: function (xhr) {
                        let msg = 'No se pudo subir la imagen.';
                        try {
                            const r = JSON.parse(xhr.responseText);
                            if (r && r.error) msg = r.error;
                        } catch (e) { /* se usa el mensaje genérico */ }
                        reject(new Error(msg));
                    },
                });
            });
        }

        const imagePick = document.getElementById('shout-image-pick');
        if (imagePick && fileInput) {
            imagePick.addEventListener('click', function () { fileInput.click(); });
            fileInput.addEventListener('change', async function () {
                const files = Array.from(fileInput.files || []);
                fileInput.value = '';
                for (const file of files) {
                    try {
                        const url = await uploadImageFile(file);
                        addAttachment('image', url);
                    } catch (err) {
                        Toast(err.message || 'No se pudo subir la imagen.', {
                            type: 'error', position: 'bottom-left', duration: 4500,
                        });
                    }
                }
            });
        }

        // Barra de acciones para el shout recién publicado (espejo de
        // shout_actions.tpl; las páginas la cubren por delegación).
        function buildShoutActions(shout) {
            function makeButton(action, iconClass, label, countClass) {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'profile-shout-action';
                b.dataset.shoutAction = action;
                b.title = label;
                b.setAttribute('aria-label', label);
                const icon = document.createElement('i');
                icon.className = iconClass;
                icon.setAttribute('aria-hidden', 'true');
                b.appendChild(icon);
                if (action === 'share' || action === 'report') {
                    const span = document.createElement('span');
                    span.textContent = label;
                    b.appendChild(span);
                }
                if (countClass) {
                    const span = document.createElement('span');
                    span.className = countClass;
                    span.textContent = '0';
                    b.appendChild(span);
                }
                return b;
            }

            const wrap = document.createElement('div');
            wrap.className = 'profile-shout-actions';
            wrap.dataset.shoutId = String(shout.id);
            wrap.dataset.shoutUsername = username;

            const row = document.createElement('div');
            row.className = 'profile-shout-action-row';
            const reactionBtn = makeButton('reaction', 'icon-heart', 'Reaccionar', 'profile-shout-reaction-count');
            reactionBtn.setAttribute('aria-pressed', 'false');
            const commentBtn = makeButton('comment', 'icon-message-circle', 'Comentarios', 'profile-shout-comment-count');
            commentBtn.setAttribute('aria-expanded', 'false');
            const spacer = document.createElement('span');
            spacer.className = 'profile-shout-action-spacer';
            row.append(
                reactionBtn,
                commentBtn,
                makeButton('share', 'icon-share-2', 'Compartir'),
                makeButton('report', 'icon-flag', 'Denunciar'),
                spacer
            );
            // Permisos granulares del rol (el servidor igual los exige al guardar).
            const activitySection = document.querySelector('.profile-activity');
            const sectionData = activitySection ? activitySection.dataset : {};
            if (sectionData.canEditOwnShout !== '0') {
                row.appendChild(makeButton('edit', 'icon-pencil', 'Editar'));
            }
            if (sectionData.canDeleteOwnShout !== '0') {
                row.appendChild(makeButton('delete', 'icon-trash-2', 'Borrar'));
            }
            wrap.appendChild(row);

            const editForm = document.createElement('form');
            editForm.className = 'profile-shout-edit-form profile-shout-panel';
            editForm.setAttribute('hidden', 'hidden');
            const editTextarea = document.createElement('textarea');
            editTextarea.rows = 2;
            editTextarea.maxLength = SHOUT_MAX;
            editTextarea.value = shout.body || '';
            const editHint = document.createElement('span');
            editHint.className = 'profile-shout-panel-hint';
            editHint.textContent = 'Los adjuntos no cambian al editar.';
            const editCancel = document.createElement('button');
            editCancel.type = 'button';
            editCancel.className = 'btn btn-secondary btn-sm';
            editCancel.dataset.shoutAction = 'edit-cancel';
            editCancel.textContent = 'Cancelar';
            const editSave = document.createElement('button');
            editSave.type = 'submit';
            editSave.className = 'btn btn-primary btn-sm';
            editSave.textContent = 'Guardar';
            editForm.append(editTextarea, editHint, editCancel, editSave);
            wrap.appendChild(editForm);

            const commentsBox = document.createElement('div');
            commentsBox.className = 'profile-shout-comments';
            commentsBox.setAttribute('hidden', 'hidden');
            const commentsList = document.createElement('ul');
            commentsList.className = 'profile-shout-comments-list';
            const commentsEmpty = document.createElement('p');
            commentsEmpty.className = 'profile-shout-comments-empty';
            commentsEmpty.textContent = 'Todavía no hay comentarios.';
            const commentForm = document.createElement('form');
            commentForm.className = 'profile-shout-comment-form';
            const commentTextarea = document.createElement('textarea');
            commentTextarea.rows = 1;
            commentTextarea.maxLength = 1000;
            commentTextarea.required = true;
            commentTextarea.placeholder = 'Escribí un comentario…';
            const commentSubmit = document.createElement('button');
            commentSubmit.type = 'submit';
            commentSubmit.setAttribute('aria-label', 'Comentar');
            const sendIcon = document.createElement('i');
            sendIcon.className = 'icon-send';
            sendIcon.setAttribute('aria-hidden', 'true');
            commentSubmit.appendChild(sendIcon);
            commentForm.append(commentTextarea, commentSubmit);
            commentsBox.append(commentsList, commentsEmpty, commentForm);
            wrap.appendChild(commentsBox);

            return wrap;
        }

        // Tarjeta del shout original citado por un compartido recién creado.
        function buildSharedCard(shared) {
            const box = document.createElement('div');
            box.className = 'profile-shout-shared';

            const head = document.createElement('p');
            head.className = 'profile-shout-shared-head';
            const icon = document.createElement('i');
            icon.className = 'icon-share-2';
            icon.setAttribute('aria-hidden', 'true');
            const label = document.createElement('span');
            label.textContent = 'Compartió el shout de ';
            const author = document.createElement('a');
            author.href = shared.profileUrl;
            author.textContent = shared.username;
            head.append(icon, label, author);
            box.appendChild(head);

            if (shared.body) {
                const excerpt = document.createElement('p');
                excerpt.className = 'profile-timeline-excerpt';
                appendLinkified(excerpt, shared.body);
                box.appendChild(excerpt);
            }
            appendAttachments(box, shared.attachments);

            const link = document.createElement('a');
            link.className = 'profile-shout-shared-link';
            link.href = shared.profileUrl + '#shout-' + shared.id;
            link.textContent = 'Ver original';
            box.appendChild(link);

            return box;
        }

        // Un compartido publicado desde otro perfil se inserta acá sin recargar.
        document.addEventListener('bb:prepend-shout', function (e) {
            if (e.detail && e.detail.shout) prependShout(e.detail.shout, e.detail.counts);
        });

        function prependShout(shout, counts) {
            let timeline = document.querySelector('.profile-timeline');
            if (!timeline) {
                // Sin actividad previa hay un estado vacío: se reemplaza por la timeline.
                timeline = document.createElement('div');
                timeline.className = 'profile-timeline';
                const empty = document.querySelector('.profile-activity .empty-state');
                if (empty) {
                    empty.replaceWith(timeline);
                } else {
                    document.querySelector('.profile-activity').appendChild(timeline);
                }
            }

            const item = document.createElement('li');
            item.className = 'profile-timeline-item profile-timeline-item--shout';
            item.id = 'shout-' + shout.id;

            const icon = document.createElement('span');
            icon.className = 'profile-timeline-icon profile-timeline-icon--shout';
            icon.setAttribute('aria-hidden', 'true');
            const iconGlyph = document.createElement('i');
            iconGlyph.className = 'icon-megaphone';
            icon.appendChild(iconGlyph);

            const body = document.createElement('div');
            body.className = 'profile-timeline-body';

            const text = document.createElement('p');
            text.className = 'profile-timeline-text';
            const activitySection = document.querySelector('.profile-activity');
            const isOwnSection = !activitySection || activitySection.dataset.ownProfile !== '0';
            text.textContent = isOwnSection ? 'Publicó un shout ' : 'Escribió en este muro ';
            const time = document.createElement('span');
            time.className = 'profile-timeline-time';
            time.textContent = '· ahora mismo';
            text.appendChild(time);

            body.appendChild(text);

            if (shout.body) {
                const excerpt = document.createElement('p');
                excerpt.className = 'profile-timeline-excerpt';
                appendLinkified(excerpt, shout.body);
                body.appendChild(excerpt);
            }
            appendAttachments(body, shout.attachments);
            if (shout.shared) body.appendChild(buildSharedCard(shout.shared));
            body.appendChild(buildShoutActions(shout));

            item.append(icon, body);

            const firstDay = timeline.querySelector('.profile-timeline-day');
            if (firstDay && firstDay.textContent.trim() === 'Hoy' && firstDay.nextElementSibling) {
                firstDay.nextElementSibling.prepend(item);
            } else {
                const day = document.createElement('p');
                day.className = 'profile-timeline-day';
                day.textContent = 'Hoy';
                const list = document.createElement('ul');
                list.className = 'profile-timeline-list';
                list.appendChild(item);
                timeline.prepend(day, list);
            }

            applyCounts(counts);
        }

        shoutForm.on('submit', function (e) {
            e.preventDefault();
            const body = shoutTextarea.value.trim();

            if (!body && attachments.length === 0) {
                Toast('Escribe algo o adjunta una imagen, un enlace o un video', {
                    type: 'error',
                    position: 'bottom-left',
                    duration: 4000,
                });
                shoutTextarea.focus();
                return;
            }
            if (body.length > SHOUT_MAX) {
                Toast('El shout debe tener como máximo ' + SHOUT_MAX + ' caracteres', {
                    type: 'error',
                    position: 'bottom-left',
                    duration: 4000,
                });
                return;
            }

            if (shoutSubmit) shoutSubmit.setAttribute('disabled', 'disabled');
            actionRequest('/perfil/' + username + '/shout', {
                body: body,
                attachments: JSON.stringify(attachments),
            }, function (res) {
                if (shoutSubmit) shoutSubmit.removeAttribute('disabled');
                shoutTextarea.value = '';
                attachments.length = 0;
                renderPreviews();
                closeAllPanels();
                updateShoutCount();
                Toast('Shout publicado', { type: 'success', position: 'bottom-left', duration: 3500 });

                const tipo = new URLSearchParams(window.location.search).get('tipo');
                if (res.shout && (!tipo || tipo === 'shouts' || tipo === 'todos')) {
                    prependShout(res.shout, res.counts);
                } else {
                    window.location.href = '/perfil/' + username + '?tipo=shouts#shout-' + res.shout.id;
                }
            });
            // Red de seguridad: si el POST falla, el helper ya mostró el error
            // pero el botón quedaría deshabilitado sin callback de error.
            setTimeout(function () {
                if (shoutSubmit) shoutSubmit.removeAttribute('disabled');
            }, 4000);
        });
    }

    // --- Acciones de los shouts: reaccionar, comentar, compartir, denunciar,
    // editar, borrar y ocultar/mostrar (feed del perfil y página de hashtag).
    function shoutLoggedIn() {
        return document.querySelector('[data-logged-in="1"]') !== null;
    }

    function requireShoutLogin() {
        if (shoutLoggedIn()) return true;
        window.location.href = '/login';
        return false;
    }

    function adjustPillCounts(delta) {
        if (delta === 0) return;
        [document.querySelector('.profile-feed-filter'),
         document.querySelector('a[href*="tipo=shouts"]')].forEach(function (link) {
            if (!link) return;
            const badge = ensureBadge(link);
            const n = parseInt(badge.textContent, 10);
            badge.textContent = String(Math.max(0, (Number.isNaN(n) ? 0 : n) + delta));
        });
    }

    function openShareModal(wrap) {
        const modal = document.getElementById('shout-share-modal');
        if (!modal) return;
        const username = wrap.dataset.shoutUsername;
        const id = wrap.dataset.shoutId;
        modal.dataset.shoutId = id;
        modal.dataset.shareUrl = window.location.origin + '/perfil/' + username + '#shout-' + id;

        const preview = document.getElementById('shout-share-preview');
        if (preview) {
            preview.textContent = '';
            const head = document.createElement('p');
            head.className = 'profile-shout-share-preview-head';
            const author = document.createElement('a');
            author.href = '/perfil/' + username;
            author.textContent = username;
            head.appendChild(author);
            preview.appendChild(head);

            const itemEl = wrap.closest('li');
            const sourceExcerpt = itemEl ? itemEl.querySelector('.profile-timeline-excerpt') : null;
            if (sourceExcerpt) {
                const p = document.createElement('p');
                p.className = 'profile-timeline-excerpt';
                sourceExcerpt.childNodes.forEach(function (n) { p.appendChild(n.cloneNode(true)); });
                preview.appendChild(p);
            }
            const img = itemEl ? itemEl.querySelector('.profile-shout-attachments img') : null;
            if (img) {
                const im = document.createElement('img');
                im.src = img.src;
                im.alt = '';
                im.className = 'profile-shout-share-preview-img';
                preview.appendChild(im);
            }
        }

        const ta = document.getElementById('shout-share-body');
        if (ta) ta.value = '';

        openModal($('#shout-share-modal'));
        if (ta) ta.focus();
    }

    async function copyShareUrl() {
        const modal = document.getElementById('shout-share-modal');
        const url = modal ? modal.dataset.shareUrl : '';
        if (!url) return;
        let copied = false;

        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(url);
                copied = true;
            } catch (e) { /* fallback: textarea temporal */ }
        }
        if (!copied) {
            const ta = document.createElement('textarea');
            ta.value = url;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                copied = document.execCommand('copy');
            } catch (e) { /* sin portapapeles usable */ }
            ta.remove();
        }

        Toast(copied ? 'Enlace copiado' : 'No se pudo copiar el enlace', {
            type: copied ? 'success' : 'error',
            position: 'bottom-left',
            duration: 3500,
        });
    }

    function publishShare() {
        const modal = document.getElementById('shout-share-modal');
        if (!modal) return;
        const sid = modal.dataset.shoutId;
        if (!sid) return;
        const ta = document.getElementById('shout-share-body');
        const body = ta ? ta.value.trim() : '';

        actionRequest('/shouts/' + sid + '/share', { body: body }, function (res) {
            closeModal($('#shout-share-modal'));
            Toast('Shout compartido en tu muro', {
                type: 'success', position: 'bottom-left', duration: 3500,
            });
            if (res.shout && document.getElementById('shout-form')) {
                // Estamos en el muro propio: se inserta al instante arriba.
                document.dispatchEvent(new CustomEvent('bb:prepend-shout', {
                    detail: { shout: res.shout, counts: res.counts },
                }));
            } else if (res.profileUrl && res.shout) {
                window.location.href = res.profileUrl + '#shout-' + res.shout.id;
            }
        });
    }
    function updateCommentsEmpty(box) {
        const list = box.querySelector('.profile-shout-comments-list');
        const empty = box.querySelector('.profile-shout-comments-empty');
        if (empty) empty.style.display = list && list.childNodes.length ? 'none' : '';
    }

    function shoutCommentNode(c) {
        const li = document.createElement('li');
        li.className = 'profile-shout-comment';

        const avatarLink = document.createElement('a');
        avatarLink.className = 'profile-shout-comment-avatar';
        avatarLink.href = c.profileUrl;
        const pic = document.createElement('picture');
        const source = document.createElement('source');
        source.srcset = c.avatarFallback;
        source.type = 'image/png';
        const img = document.createElement('img');
        img.src = c.avatarUrl;
        img.alt = '';
        pic.append(source, img);
        avatarLink.appendChild(pic);

        const bodyDiv = document.createElement('div');
        bodyDiv.className = 'profile-shout-comment-body';
        const meta = document.createElement('p');
        meta.className = 'profile-shout-comment-meta';
        const userLink = document.createElement('a');
        userLink.className = 'profile-shout-comment-user';
        userLink.href = c.profileUrl;
        userLink.textContent = c.username;
        const time = document.createElement('span');
        time.textContent = ' · ' + c.timeAgo;
        meta.append(userLink, time);
        const text = document.createElement('p');
        text.className = 'profile-shout-comment-text';
        appendLinkified(text, c.body);
        bodyDiv.append(meta, text);

        li.append(avatarLink, bodyDiv);
        return li;
    }

    function loadShoutComments(id, box) {
        const list = box.querySelector('.profile-shout-comments-list');
        $.ajax({
            url: '/shouts/' + id + '/comments',
            method: 'GET',
            success: function (res) {
                box.dataset.loaded = '1';
                list.textContent = '';
                (res.comments || []).forEach(function (c) {
                    list.appendChild(shoutCommentNode(c));
                });
                updateCommentsEmpty(box);
            },
            error: function () {
                box.setAttribute('hidden', 'hidden');
                Toast('No se pudieron cargar los comentarios', {
                    type: 'error', position: 'bottom-left', duration: 4000,
                });
            },
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        ['#shout-report-modal', '#shout-share-modal'].forEach(function (sel) {
            const modal = document.querySelector(sel);
            if (modal && !modal.hasAttribute('hidden')) closeModal($(modal));
        });
    });

    document.addEventListener('click', function (e) {
        if (!(e.target instanceof Element)) return;
        if (e.target.classList.contains('profile-modal')
            && (e.target.id === 'shout-report-modal' || e.target.id === 'shout-share-modal')) {
            closeModal($(e.target));
            return;
        }
        const btn = e.target.closest('[data-shout-action]');
        if (!btn) return;
        if (btn.dataset.shoutAction === 'share-copy') { copyShareUrl(); return; }
        if (btn.dataset.shoutAction === 'share-publish') { publishShare(); return; }

        const wrap = btn.closest('.profile-shout-actions');
        if (!wrap) return;

        const id = wrap.dataset.shoutId;
        const action = btn.dataset.shoutAction;
        const itemEl = wrap.closest('li');

        if (action === 'share') {
            openShareModal(wrap);
            return;
        }
        if (action === 'comment') {
            const box = wrap.querySelector('.profile-shout-comments');
            if (!box) return;
            const willOpen = box.hasAttribute('hidden');
            if (willOpen) {
                box.removeAttribute('hidden');
                btn.setAttribute('aria-expanded', 'true');
                if (!box.dataset.loaded) loadShoutComments(id, box);
                updateCommentsEmpty(box);
            } else {
                box.setAttribute('hidden', 'hidden');
                btn.setAttribute('aria-expanded', 'false');
            }
            return;
        }

        if (action === 'edit') {
            if (!requireShoutLogin()) return;
            const form = wrap.querySelector('.profile-shout-edit-form');
            if (!form) return;
            const willOpen = form.hasAttribute('hidden');
            form.toggleAttribute('hidden', !willOpen);
            btn.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) {
                const ta = form.querySelector('textarea');
                if (ta) ta.focus();
            }
            return;
        }

        if (action === 'edit-cancel') {
            const form = wrap.querySelector('.profile-shout-edit-form');
            if (form) form.setAttribute('hidden', 'hidden');
            return;
        }

        if (action === 'report') {
            if (!requireShoutLogin()) return;
            const modal = document.getElementById('shout-report-modal');
            if (!modal) {
                Toast('No se pudo abrir el formulario de denuncia', {
                    type: 'error', position: 'bottom-left', duration: 4000,
                });
                return;
            }
            const form = modal.querySelector('.profile-shout-report-form');
            if (form) {
                form.dataset.shoutId = id;
                form.reset();
            }
            openModal($('#shout-report-modal'));
            const sel = modal.querySelector('select[name="reason"]');
            if (sel) sel.focus();
            return;
        }
        if (action === 'reaction') {
            if (!requireShoutLogin()) return;
            btn.setAttribute('disabled', 'disabled');
            actionRequest('/shouts/' + id + '/reaction', {}, function (res) {
                btn.removeAttribute('disabled');
                btn.classList.toggle('is-reacted', res.reacted === true);
                btn.setAttribute('aria-pressed', String(res.reacted === true));
                const count = btn.querySelector('.profile-shout-reaction-count');
                if (count) count.textContent = String(res.count);
            });
            setTimeout(function () { btn.removeAttribute('disabled'); }, 4000);
            return;
        }

        if (action === 'delete') {
            if (!requireShoutLogin()) return;
            if (!window.confirm('¿Borrar este shout? Esta acción no se puede deshacer.')) return;
            const wasHidden = !!(itemEl && itemEl.classList.contains('is-hidden'));
            const ownSection = document.querySelector('[data-own-profile="1"]') !== null;
            actionRequest('/shouts/' + id + '/delete', {}, function () {
                if (itemEl) itemEl.remove();
                // Un oculto visto por terceros no estaba en los conteos.
                adjustPillCounts(wasHidden && !ownSection ? 0 : -1);
                Toast('Shout borrado', { type: 'success', position: 'bottom-left', duration: 3500 });
            });
            return;
        }

        if (action === 'hide') {
            if (!requireShoutLogin()) return;
            const willHide = !(itemEl && itemEl.classList.contains('is-hidden'));
            actionRequest('/shouts/' + id + '/hide', { hidden: willHide ? 1 : 0 }, function (res) {
                if (itemEl) {
                    // La acción de ocultar solo la ve staff: lleva también la clase translúcida.
                    itemEl.classList.toggle('is-hidden', res.hidden === true);
                    itemEl.classList.toggle('is-hidden-staff', res.hidden === true);
                }
                const row = wrap.querySelector('.profile-shout-action-row');
                let badge = wrap.querySelector('.profile-shout-hidden-badge');
                if (res.hidden && !badge && row) {
                    badge = document.createElement('span');
                    badge.className = 'profile-shout-hidden-badge';
                    const badgeIcon = document.createElement('i');
                    badgeIcon.className = 'icon-eye-off';
                    badgeIcon.setAttribute('aria-hidden', 'true');
                    badge.append(badgeIcon, document.createTextNode(' Oculto'));
                    const spacer = row.querySelector('.profile-shout-action-spacer');
                    if (spacer) spacer.before(badge);
                } else if (!res.hidden && badge) {
                    badge.remove();
                }
                const icon = btn.querySelector('i');
                if (icon) icon.className = res.hidden ? 'icon-eye' : 'icon-eye-off';
                const label = res.hidden ? 'Mostrar' : 'Ocultar';
                btn.title = label;
                btn.setAttribute('aria-label', label + ' este shout');
                Toast(res.hidden ? 'Shout oculto' : 'Shout visible', {
                    type: 'success', position: 'bottom-left', duration: 3500,
                });
            });
            return;
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;

        if (form.classList.contains('profile-shout-comment-form')) {
            e.preventDefault();
            if (!requireShoutLogin()) return;
            const wrap = form.closest('.profile-shout-actions');
            if (!wrap) return;
            const ta = form.querySelector('textarea');
            const body = ta ? ta.value.trim() : '';
            if (!body) return;
            actionRequest('/shouts/' + wrap.dataset.shoutId + '/comments', { body: body }, function (res) {
                if (ta) ta.value = '';
                const box = wrap.querySelector('.profile-shout-comments');
                if (box && res.comment) {
                    box.dataset.loaded = '1';
                    box.querySelector('.profile-shout-comments-list').appendChild(shoutCommentNode(res.comment));
                    updateCommentsEmpty(box);
                }
                const count = wrap.querySelector('.profile-shout-comment-count');
                if (count) {
                    const n = parseInt(count.textContent, 10);
                    count.textContent = String((Number.isNaN(n) ? 0 : n) + 1);
                }
            });
            return;
        }

        if (form.classList.contains('profile-shout-edit-form')) {
            e.preventDefault();
            if (!requireShoutLogin()) return;
            const wrap = form.closest('.profile-shout-actions');
            if (!wrap) return;
            const ta = form.querySelector('textarea');
            const body = ta ? ta.value.trim() : '';
            if (!body) {
                Toast('El shout no puede quedar vacío', {
                    type: 'error', position: 'bottom-left', duration: 4000,
                });
                return;
            }
            actionRequest('/shouts/' + wrap.dataset.shoutId + '/edit', { body: body }, function (res) {
                const li = wrap.closest('li');
                if (li) {
                    let excerpt = li.querySelector('.profile-timeline-excerpt');
                    if (!excerpt) {
                        excerpt = document.createElement('p');
                        excerpt.className = 'profile-timeline-excerpt';
                        const textP = li.querySelector('.profile-timeline-text');
                        if (textP) textP.after(excerpt);
                    }
                    excerpt.textContent = '';
                    appendLinkified(excerpt, res.body);
                }
                form.setAttribute('hidden', 'hidden');
                Toast('Shout actualizado', { type: 'success', position: 'bottom-left', duration: 3500 });
            });
            return;
        }

        if (form.classList.contains('profile-shout-report-form')) {
            e.preventDefault();
            if (!requireShoutLogin()) return;
            const sid = form.dataset.shoutId;
            if (!sid) {
                Toast('Abrí la denuncia desde el botón Denunciar del shout', {
                    type: 'error', position: 'bottom-left', duration: 4000,
                });
                return;
            }
            const reasonSel = form.querySelector('select[name="reason"]');
            const descInput = form.querySelector('input[name="description"]');
            actionRequest('/shouts/' + sid + '/report', {
                reason: reasonSel ? reasonSel.value : '',
                description: descInput ? descInput.value.trim() : '',
            }, function () {
                form.reset();
                closeModal($('#shout-report-modal'));
                Toast('Reporte enviado. Un moderador lo revisará.', {
                    type: 'success', position: 'bottom-left', duration: 4000,
                });
            });
        }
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
