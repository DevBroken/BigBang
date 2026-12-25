/**
 * BigBang — Galería de fotos (detalle).
 * La denuncia se abre con el modal genérico del framework ($.modal,
 * estilos .dev-modal de dev.plugins.css) a partir del <template> de la
 * página; el botón Cancelar lleva la clase dev-modal-cancel, que es la
 * que el propio componente enlaza para cerrar.
 */
import { $ } from '/assets/js/dev.bundle.js';
import '/assets/js/plugins/modal.js';

const abrirDenuncia = () => {
    const template = document.getElementById('photo-report-template');
    if (!template) return;

    const modal = $.modal({
        title: 'Denunciar foto',
        content: template.innerHTML,
        showConfirm: false,
        showCancel: false,
        size: 'sm',
    });

    const reason = modal.querySelector('#photo-report-reason');
    if (reason) reason.focus();
};

document.querySelectorAll('[data-photo-report-open]').forEach((button) => {
    button.addEventListener('click', abrirDenuncia);
});
