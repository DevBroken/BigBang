import { $ } from '/assets/js/dev.bundle.js';

(function() {
    'use strict';

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function openDetails(btn) {
        const name = btn.data('name') || '';
        const version = btn.data('version') || '';
        const type = btn.data('type') || '';
        const summary = btn.data('summary') || '';
        const changelog = btn.data('changelog') || '';
        const reqPhp = btn.data('requires-php') || '';

        let requires = '';
        if (reqPhp) {
            requires += `<span class="market-requires">PHP ${escapeHtml(reqPhp)}+</span>`;
        }
        if (!requires) {
            requires = '<span class="text-xs text-secondary">Sin requisitos específicos</span>';
        }

        const content = `
            <div class="market-detail-meta">
                <span class="badge badge-secondary">${escapeHtml(type)}</span>
                <span class="market-version">v${escapeHtml(version)}</span>
            </div>
            <div class="market-detail-requires">${requires}</div>
            <p class="text-secondary mt-3 mb-0">${escapeHtml(summary)}</p>
            <h3 class="market-detail-heading">Cambios</h3>
            <div class="market-detail-changelog text-secondary text-sm">${escapeHtml(changelog || 'Sin cambios registrados.')}</div>
        `;

        // $.modal viene de plugins/modal.js (ya cargado en el layout del dashboard).
        $.modal({
            title: name,
            content: content,
            size: 'md',
            showConfirm: false,
            showCancel: true,
            cancelText: 'Cerrar'
        });
    }

    function init() {
        $(document).on('click', '.market-info-btn', function(e) {
            e.preventDefault();
            openDetails($(this));
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
