import { $ } from '/assets/js/dev.bundle.js';
import { Toast } from './plugins/toast.js';
import './plugins/modal.js';

$.ready(function () {
    const csrf = $('input[name="_token"]').val() || '';

    // 2FA Setup
    $('#two-fa-start-btn').on('click', function () {
        $.ajax({
            url: '/settings/2fa/enable',
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            data: '_token=' + encodeURIComponent(csrf),
            success: function (data) {
                if (data.error) {
                    Toast.error(data.error);
                    return;
                }
                $('#two-fa-qr-image').attr('src',
                    'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' +
                    encodeURIComponent(data.qr_url)
                );
                $('#two-fa-secret').text(data.secret);
                $('#two-fa-backup-codes').html(
                    data.backup_codes.map(c =>
                        '<span class="settings-two-fa-code">' + c + '</span>'
                    ).join('')
                );
                $('#two-fa-initial').hide();
                $('#two-fa-setup').show();
            },
            error: function () {
                Toast.error('Error al conectar con el servidor');
            },
        });
    });

    // 2FA Verify
    $('#verify-two-fa-form').on('submit', function (e) {
        e.preventDefault();
        const code = $('#verify-code').val().trim();
        const errorEl = $('#verify-two-fa-error');

        $.ajax({
            url: '/settings/2fa/verify',
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            data: '_token=' + encodeURIComponent(csrf) + '&code=' + encodeURIComponent(code),
            success: function (data) {
                if (data.error) {
                    errorEl.text(data.error).show().addClass('alert alert-error');
                    return;
                }
                Toast.success('Autenticación de dos factores activada');
                setTimeout(() => location.reload(), 800);
            },
            error: function () {
                errorEl.text('Error al verificar').show().addClass('alert alert-error');
            },
        });
    });

    // 2FA Disable
    $('#disable-two-fa-form').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        const errorEl = $('#disable-two-fa-error');

        $.ajax({
            url: '/settings/2fa/disable',
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            data: new URLSearchParams(formData).toString(),
            success: function (data) {
                if (data.error) {
                    errorEl.text(data.error).show().addClass('alert alert-error');
                    return;
                }
                Toast.success('Autenticación de dos factores desactivada');
                setTimeout(() => location.reload(), 800);
            },
            error: function () {
                errorEl.text('Error al desactivar').show().addClass('alert alert-error');
            },
        });
    });

    // Copy backup codes
    $('#copy-backup-codes').on('click', function () {
        const codes = $('#two-fa-backup-codes .settings-two-fa-code');
        const text = codes.nodes.map(el => el.textContent).join('\n');
        navigator.clipboard.writeText(text).then(
            () => Toast.success('Códigos copiados'),
            () => Toast.error('No se pudieron copiar los códigos')
        );
    });

    // Theme selector
    $('#theme-selector').on('click', function (e) {
        const option = $(e.target).closest('.settings-theme-option');
        if (!option.length) return;

        const theme = option.data('theme');

        $('#theme-selector').find('.settings-theme-option').removeClass('active');
        option.addClass('active');
        option.find('input[type="radio"]').prop('checked', true);

        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('bigbang-theme', theme);

        $.ajax({
            url: '/settings/theme',
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            data: '_token=' + encodeURIComponent(csrf) + '&theme=' + encodeURIComponent(theme),
        });
    });

    // Dynamic social links
    const $socialList = $('#social-links-list');
    const $addSocial = $('#add-social-link');

    if ($socialList.length && $addSocial.length) {
        $addSocial.on('click', function () {
            if ($socialList.find('.settings-social-row').length >= 20) {
                Toast.warning('Máximo 20 redes sociales');
                return;
            }
            const template = document.getElementById('social-link-template');
            const list = document.getElementById('social-links-list');
            if (!template || !list) return;
            list.appendChild(template.content.cloneNode(true));
        });

        $socialList.on('click', '.settings-social-remove', function () {
            $(this).closest('.settings-social-row').remove();
        });
    }

    // ─── Avatar / Cover upload with manual crop ───────────

    const IMAGE_SPECS = {
        avatar: {
            url: '/settings/avatar',
            field: 'avatar',
            inputId: '#avatar-input-settings',
            aspectRatio: 1,
            successMessage: 'Avatar actualizado',
            errorMessage: 'Error al subir avatar',
            title: 'Recortar avatar',
            output: { width: 512, height: 512 },
            isExact: img => img.naturalWidth === img.naturalHeight,
        },
        cover: {
            url: '/settings/cover',
            field: 'cover',
            inputId: '#cover-input',
            aspectRatio: 4,
            successMessage: 'Portada actualizada',
            errorMessage: 'Error al subir portada',
            title: 'Recortar portada',
            output: { width: 1200, height: 300 },
            isExact: img => img.naturalWidth === 1200 && img.naturalHeight === 300,
        },
    };

    function uploadImage(kind, file, filename) {
        const spec = IMAGE_SPECS[kind];
        const formData = new FormData();
        formData.append(spec.field, file, filename || file.name || (kind + '.png'));
        formData.append('_token', csrf);

        $.ajax({
            url: spec.url,
            method: 'POST',
            data: formData,
            success: function (data) {
                if (data && data.success) {
                    Toast.success(spec.successMessage);
                    setTimeout(() => location.reload(), 800);
                } else {
                    Toast.error((data && data.error) || spec.errorMessage);
                }
            },
            error: function (xhr) {
                let message = spec.errorMessage;
                try {
                    const data = typeof xhr.responseJSON === 'object' && xhr.responseJSON !== null
                        ? xhr.responseJSON
                        : JSON.parse(xhr.responseText);
                    if (data && data.error) message = data.error;
                } catch (e) { /* respuesta no JSON (p. ej. error del servidor) */ }
                Toast.error(message);
            },
        });
    }

    function openCropModal(kind, file) {
        const spec = IMAGE_SPECS[kind];
        const objectUrl = URL.createObjectURL(file);
        let cropper = null;
        let cleanedUp = false;

        const cleanup = () => {
            if (cleanedUp) return;
            cleanedUp = true;
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            URL.revokeObjectURL(objectUrl);
        };

        const modal = $.modal({
            title: spec.title,
            size: 'lg',
            content:
                '<div class="crop-image-wrap"><img id="crop-image" alt="Imagen a recortar"></div>' +
                '<small class="settings-row-help">Arrastra y ajusta el área. ' +
                (kind === 'avatar'
                    ? 'El avatar se recortará en formato cuadrado.'
                    : 'La portada se recortará a 1200×300px.') +
                '</small>',
            confirmText: 'Guardar',
            cancelText: 'Cancelar',
            showConfirm: true,
            showCancel: true,
            onConfirm: function () {
                if (!cropper) {
                    cleanup();
                    Toast.error('No se pudo preparar el recorte');
                    return;
                }
                const canvas = cropper.getCroppedCanvas({
                    width: spec.output.width,
                    height: spec.output.height,
                    imageSmoothingQuality: 'high',
                });
                const currentCropper = cropper;
                cropper = null;
                currentCropper.destroy();
                if (!canvas) {
                    cleanup();
                    Toast.error('No se pudo recortar la imagen');
                    return;
                }
                canvas.toBlob(function (blob) {
                    const currentObjectUrl = objectUrl;
                    cleanedUp = true;
                    URL.revokeObjectURL(currentObjectUrl);
                    if (!blob) {
                        Toast.error('No se pudo procesar la imagen');
                        return;
                    }
                    uploadImage(kind, blob, kind + '.png');
                }, 'image/png');
            },
            onCancel: cleanup,
            onClose: cleanup,
        });

        const img = modal.querySelector('#crop-image');
        if (!img) {
            cleanup();
            Toast.error('No se pudo abrir el editor de recorte');
            const closeBtn = modal.querySelector('.dev-modal-close');
            if (closeBtn) closeBtn.click();
            return;
        }

        img.addEventListener('load', function () {
            if (typeof window.Cropper === 'undefined') {
                cleanup();
                Toast.error('El editor de recorte no está disponible');
                const closeBtn = modal.querySelector('.dev-modal-close');
                if (closeBtn) closeBtn.click();
                return;
            }
            cropper = new window.Cropper(img, {
                aspectRatio: spec.aspectRatio,
                viewMode: 1,
                autoCropArea: 1,
                background: false,
                movable: true,
                cropBoxMovable: true,
                cropBoxResizable: true,
                zoomable: true,
                zoomOnWheel: true,
            });
        });

        img.src = objectUrl;
    }

    function bindImageInput(kind) {
        const spec = IMAGE_SPECS[kind];
        $(spec.inputId).on('change', function () {
            const file = this.files && this.files[0];
            this.value = '';
            if (!file) return;

            const objectUrl = URL.createObjectURL(file);
            const img = new Image();

            img.onload = () => {
                URL.revokeObjectURL(objectUrl);
                if (spec.isExact(img)) {
                    uploadImage(kind, file);
                } else {
                    openCropModal(kind, file);
                }
            };
            img.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                Toast.error('No se pudo leer la imagen');
            };

            img.src = objectUrl;
        });
    }

    bindImageInput('avatar');
    bindImageInput('cover');
});
