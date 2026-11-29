/**
 * $ Toast Plugin
 * Lightweight notifications with CSS animations
 * @requires dev.bundle.js
 */
import { $ } from '../dev.bundle.js';

let container = null;

function getContainer(position) {
    const className = 'dev-toast-container';
    let selector = '.' + className + '[data-position="' + position + '"]';
    let existing = document.querySelector(selector);
    if (existing) return existing;

    container = document.createElement('div');
    container.className = className;
    container.setAttribute('data-position', position);
    document.body.appendChild(container);
    return container;
}

const Toast = function(message, options) {
    const config = $.extend({
        type: 'info',
        duration: 3000,
        position: 'top-right',
        dismissible: true,
        onClose: function() {}
    }, options);

    const container = getContainer(config.position);
    const icons = {
        success: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%233fb950" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
        error: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%23f85149" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
        warning: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%23d29922" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
        info: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%2358a6ff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
    };

    const toast = document.createElement('div');
    toast.className = 'dev-toast dev-toast-' + config.type;
    toast.innerHTML =
        '<span class="dev-toast-icon">' + (icons[config.type] || icons.info) + '</span>' +
        '<span class="dev-toast-message">' + message + '</span>' +
        (config.dismissible ? '<button class="dev-toast-close" aria-label="Cerrar">&times;</button>' : '');

    container.appendChild(toast);

    requestAnimationFrame(function() {
        toast.classList.add('dev-toast-visible');
    });

    let timeout;
    const dismiss = function() {
        if (timeout) clearTimeout(timeout);
        toast.classList.remove('dev-toast-visible');
        toast.classList.add('dev-toast-hiding');
        setTimeout(function() {
            toast.remove();
            config.onClose();
        }, 300);
    };

    if (config.dismissible) {
        const closeBtn = toast.querySelector('.dev-toast-close');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);
    }

    if (config.duration > 0) {
        timeout = setTimeout(dismiss, config.duration);
    }

    toast.dismiss = dismiss;
    return toast;
};

Toast.success = function(message, options) {
    return Toast(message, $.extend({ type: 'success' }, options || {}));
};

Toast.error = function(message, options) {
    return Toast(message, $.extend({ type: 'error', duration: 5000 }, options || {}));
};

Toast.warning = function(message, options) {
    return Toast(message, $.extend({ type: 'warning' }, options || {}));
};

Toast.info = function(message, options) {
    return Toast(message, $.extend({ type: 'info' }, options || {}));
};

export { Toast };
