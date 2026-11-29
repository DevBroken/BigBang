import { $ } from '/assets/js/dev.bundle.js';

(function() {
    'use strict';
    function init() {
        const toggle = $('[data-sidebar-toggle]');
        const sidebar = $('.admin-sidebar');
        const backdrop = $('[data-sidebar-backdrop]');

        if (!toggle.length || !sidebar.length || !backdrop.length) return;

        function close() {
            sidebar.removeClass('is-open');
            backdrop.removeClass('is-open').attr({ hidden: true });
            toggle.attr('aria-expanded', 'false');
        }
        function open() {
            sidebar.addClass('is-open');
            backdrop.attr({ hidden: false });
            requestAnimationFrame(function() { backdrop.addClass('is-open'); });
            toggle.attr('aria-expanded', 'true');
        }

        toggle.on('click', function() {
            if (sidebar.hasClass('is-open')) { close(); } else { open(); }
        });
        backdrop.on('click', close);
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.hasClass('is-open')) {
                close();
                if (toggle.nodes[0]) toggle.nodes[0].focus();
            }
        });

        if (window.matchMedia && window.matchMedia('(min-width: 769px)').matches) {
            sidebar.removeClass('is-open');
            backdrop.attr({ hidden: true });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();