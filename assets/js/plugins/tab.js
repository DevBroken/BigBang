/**
 * $ Tab Plugin
 * Tab system with CSS animations
 * @requires dev.bundle.js
 */
import { $ } from '../dev.bundle.js';

$.fn.tab = function(options) {
    const config = $.extend({
        activeClass: 'active',
        animation: 'fade',
        duration: 300
    }, options);

    this.each(function(index, container) {
        const triggers = container.querySelectorAll('[data-tab]');
        const panels = container.querySelectorAll('.dev-tab-panel');

        if (triggers.length === 0) return;

        function showTab(targetId) {
            triggers.forEach(function(t) {
                if (t.getAttribute('data-tab') === targetId) {
                    t.classList.add(config.activeClass);
                } else {
                    t.classList.remove(config.activeClass);
                }
            });

            panels.forEach(function(panel) {
                const panelId = panel.getAttribute('data-panel');

                if (panelId === targetId) {
                    panel.style.display = 'block';
                    panel.classList.add('dev-tab-entering');
                    setTimeout(function() {
                        panel.classList.add(config.activeClass);
                        panel.classList.remove('dev-tab-entering');
                    }, 10);
                } else {
                    panel.classList.add('dev-tab-leaving');
                    panel.classList.remove(config.activeClass);
                    setTimeout(function() {
                        panel.style.display = 'none';
                        panel.classList.remove('dev-tab-leaving');
                    }, config.duration);
                }
            });
        }

        triggers.forEach(function(trigger) {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-tab');
                showTab(targetId);
            });
        });

        const initial = container.querySelector('.' + config.activeClass + '[data-tab]');
        if (initial) {
            showTab(initial.getAttribute('data-tab'));
        } else if (triggers.length > 0) {
            showTab(triggers[0].getAttribute('data-tab'));
        }
    });

    return this;
};

export { $ };
