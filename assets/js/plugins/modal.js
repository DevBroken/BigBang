/**
 * $ Modal Plugin
 * Beautiful modals with CSS animations
 * @requires dev.bundle.js
 */
import { $ } from '../dev.bundle.js';

let modalStack = [];
let backdrop = null;

function createBackdrop() {
    backdrop = document.createElement('div');
    backdrop.className = 'dev-modal-backdrop';
    document.body.appendChild(backdrop);
    return backdrop;
}

function getBackdrop() {
    if (!backdrop || !document.body.contains(backdrop)) {
        backdrop = createBackdrop();
    }
    return backdrop;
}

function lockBodyScroll() {
    document.body.style.overflow = 'hidden';
    modalStack.push(true);
}

function unlockBodyScroll() {
    modalStack.pop();
    if (modalStack.length === 0) {
        document.body.style.overflow = '';
    }
}

function closeModal(modal, onClose) {
    const bd = getBackdrop();
    modal.classList.remove('dev-modal-open');
    modal.classList.add('dev-modal-closing');

    setTimeout(function() {
        modal.style.display = 'none';
        modal.classList.remove('dev-modal-closing');
        unlockBodyScroll();
        if (typeof onClose === 'function') onClose();
        cleanupIfEmpty();
    }, 200);
}

function cleanupIfEmpty() {
    if (modalStack.length === 0 && backdrop) {
        backdrop.remove();
        backdrop = null;
    }
}

$.modal = function(options) {
    const config = $.extend({
        title: '',
        content: '',
        confirmText: 'Confirmar',
        cancelText: 'Cancelar',
        confirmClass: 'btn btn-primary',
        danger: false,
        showConfirm: false,
        showCancel: true,
        closeOnBackdrop: true,
        closeOnEsc: true,
        onClose: function() {},
        onConfirm: function() {},
        onCancel: function() {},
        size: 'md'
    }, options);

    const modal = document.createElement('div');
    modal.className = 'dev-modal dev-modal-' + config.size;
    modal.style.display = 'none';
    modal.innerHTML =
        '<div class="dev-modal-dialog">' +
            '<div class="dev-modal-header">' +
                (config.title ? '<h3 class="dev-modal-title">' + config.title + '</h3>' : '') +
                '<button class="dev-modal-close" aria-label="Cerrar">&times;</button>' +
            '</div>' +
            '<div class="dev-modal-body">' + config.content + '</div>' +
            '<div class="dev-modal-footer">' +
                (config.showCancel ? '<button class="btn btn-secondary dev-modal-cancel">' + config.cancelText + '</button>' : '') +
                (config.showConfirm ? '<button class="' + (config.danger ? 'btn btn-danger' : config.confirmClass) + ' dev-modal-confirm">' + config.confirmText + '</button>' : '') +
            '</div>' +
        '</div>';

    document.body.appendChild(modal);

    const bd = getBackdrop();
    bd.style.display = 'block';
    modal.style.display = 'flex';

    requestAnimationFrame(function() {
        modal.classList.add('dev-modal-open');
    });

    lockBodyScroll();

    const closeBtn = modal.querySelector('.dev-modal-close');
    const cancelBtn = modal.querySelector('.dev-modal-cancel');
    const confirmBtn = modal.querySelector('.dev-modal-confirm');

    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            closeModal(modal, config.onClose);
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            closeModal(modal, config.onCancel);
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            closeModal(modal, config.onConfirm);
        });
    }

    if (config.closeOnBackdrop) {
        bd.addEventListener('click', function() {
            closeModal(modal, config.onClose);
        });
    }

    if (config.closeOnEsc) {
        const escHandler = function(e) {
            if (e.key === 'Escape' && modalStack.length > 0) {
                closeModal(modal, config.onClose);
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);
    }

    return modal;
};

$.fn.modal = function(options) {
    const el = this.nodes[0];
    if (!el) return this;

    const content = el.innerHTML;
    const title = el.getAttribute('data-title') || '';

    $.modal($.extend({
        title: title,
        content: content
    }, options || {}));

    return this;
};

function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
}

/**
 * Aviso (antes alert()). Devuelve una Promise que se resuelve al cerrar.
 */
$.modal.alert = function(message, title, options) {
    return new Promise(function(resolve) {
        $.modal($.extend({
            title: title || 'Aviso',
            content: '<p>' + escapeHtml(message) + '</p>',
            showConfirm: true,
            confirmText: 'Aceptar',
            showCancel: false,
            size: 'sm',
            onConfirm: function() { resolve(true); },
            onClose: function() { resolve(false); }
        }, options || {}));
    });
};

/**
 * Confirmación ( antes confirm()). Devuelve Promise<boolean>.
 */
$.modal.confirm = function(message, title, options) {
    return new Promise(function(resolve) {
        $.modal($.extend({
            title: title || 'Confirmar',
            content: '<p>' + escapeHtml(message) + '</p>',
            showConfirm: true,
            confirmText: 'Confirmar',
            showCancel: true,
            size: 'sm',
            onConfirm: function() { resolve(true); },
            onCancel: function() { resolve(false); },
            onClose: function() { resolve(false); }
        }, options || {}));
    });
};

window.BBModal = {
    alert: $.modal.alert,
    confirm: $.modal.confirm
};

/**
 * Reemplaza los confirm() inline: data-confirm en forms, botones y links.
 */
document.addEventListener('submit', function(e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-confirm')) return;
    if (form.dataset.bbConfirmed === '1') return;

    e.preventDefault();
    window.BBModal.confirm(form.dataset.confirm, form.dataset.confirmTitle || 'Confirmar', {
        danger: form.dataset.confirmDanger === '1',
        confirmText: form.dataset.confirmText || 'Confirmar'
    }).then(function(ok) {
        if (!ok) return;
        form.dataset.bbConfirmed = '1';
        form.submit();
        setTimeout(function() { delete form.dataset.bbConfirmed; }, 0);
    });
}, true);

document.addEventListener('click', function(e) {
    var el = e.target.closest('[data-confirm]');
    if (!el || el.tagName === 'FORM' || el.dataset.bbConfirmed === '1') return;
    if (el.closest('form[data-confirm]')) return;

    e.preventDefault();
    window.BBModal.confirm(el.dataset.confirm, el.dataset.confirmTitle || 'Confirmar', {
        danger: el.dataset.confirmDanger === '1',
        confirmText: el.dataset.confirmText || 'Confirmar'
    }).then(function(ok) {
        if (!ok) return;
        el.dataset.bbConfirmed = '1';
        var form = el.closest('form');
        if (form) {
            form.submit();
        } else if (el.tagName === 'A' && el.href) {
            window.location.href = el.href;
        } else {
            el.click();
        }
        setTimeout(function() { delete el.dataset.bbConfirmed; }, 0);
    });
}, true);

export { $ };
