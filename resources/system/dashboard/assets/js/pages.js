import { $ as Dev } from '/assets/js/dev.bundle.js';
import { Toast } from '/assets/js/plugins/toast.js';

(function() {
    'use strict';

    function init() {
        handleUninstall();
        handleActivate();
        handleDeactivate();
        handleInstallForm();
    }

    function handleUninstall() {
        Dev('[data-action="uninstall"]').on('click', async function(e) {
            e.preventDefault();
            var form = this.closest('form');
            var slug = this.dataset.slug || '';

            if (!await window.BBModal.confirm('¿Desinstalar la página "' + slug + '"?', 'Desinstalar página')) {
                return;
            }

            form.submit();
        });
    }

    function handleActivate() {
        Dev('[data-action="activate"]').on('click', function(e) {
            e.preventDefault();
            var form = this.closest('form');
            form.submit();
        });
    }

    function handleDeactivate() {
        Dev('[data-action="deactivate"]').on('click', async function(e) {
            e.preventDefault();
            var form = this.closest('form');

            if (!await window.BBModal.confirm('¿Desactivar esta página?', 'Desactivar página')) {
                return;
            }

            form.submit();
        });
    }

    function handleInstallForm() {
        var installForm = Dev('#install-form');
        if (!installForm.length) return;

        installForm.on('submit', function(e) {
            console.log(e)
            var fileInput = this.querySelector('input[name="zip_file"]');
            var slugInput = this.querySelector('input[name="slug"]');

            if (fileInput && fileInput.files.length > 0) {
                var file = fileInput.files[0];
                if (file.type !== 'application/zip' && file.type !== 'application/x-zip-compressed') {
                    e.preventDefault();
                    Toast.error('El archivo debe ser un ZIP válido.');
                    return;
                }
            }

            if (slugInput && slugInput.value.trim() === '' && (!fileInput || fileInput.files.length === 0)) {
                e.preventDefault();
                Toast.warning('Debes subir un archivo ZIP o ingresar un slug.');
                return;
            }
        });
    }

    window.PagesAdmin = {
        showSuccess: function(msg) { Toast.success(msg); },
        showError: function(msg) { Toast.error(msg); }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
