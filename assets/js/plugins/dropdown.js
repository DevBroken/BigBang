/**
 * $ Dropdown Plugin
 * Toggle dropdowns with CSS animations
 * @requires dev.bundle.js
 */
import { $ } from '../dev.bundle.js';

let activeDropdown = null;
let activeTrigger = null;

function closeActiveDropdown() {
    if (!activeDropdown) return;

    const dd = activeDropdown;
    activeDropdown = null;
    activeTrigger = null;

    dd.classList.remove('dev-dropdown-open');
    dd.classList.add('dev-dropdown-closing');

    setTimeout(function() {
        dd.style.display = 'none';
        dd.classList.remove('dev-dropdown-closing');
    }, 200);

    document.removeEventListener('click', outsideClick);
}

function outsideClick(e) {
    if (activeDropdown && !activeDropdown.contains(e.target) && activeTrigger && !activeTrigger.contains(e.target)) {
        closeActiveDropdown();
    }
}

const Dropdown = function(options) {
    const config = $.extend({
        trigger: 'click',
        closeOnClickOutside: true,
        closeOnClickInside: true,
        animation: true,
        selector: '[data-dropdown]'
    }, options);

    this.each(function(index, triggerEl) {
        const trigger = triggerEl;
        const target = trigger.nextElementSibling ||
                      document.querySelector(trigger.getAttribute('data-target') ||
                      trigger.getAttribute('data-dropdown') ||
                      trigger.getAttribute('href'));

        if (!target || !target.classList.contains('dev-dropdown')) return;

        const dropdown = target;

        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (dropdown.classList.contains('dev-dropdown-open')) {
                closeActiveDropdown();
                return;
            }

            if (activeDropdown && activeDropdown !== dropdown) {
                closeActiveDropdown();
            }

            activeDropdown = dropdown;
            activeTrigger = trigger;

            dropdown.style.display = 'block';
            dropdown.style.opacity = '0';

            requestAnimationFrame(function() {
                dropdown.classList.add('dev-dropdown-open');
            });

            if (config.closeOnClickOutside) {
                setTimeout(function() {
                    document.addEventListener('click', outsideClick);
                }, 0);
            }
        });

        if (config.closeOnClickInside) {
            dropdown.addEventListener('click', function(e) {
                if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') {
                    closeActiveDropdown();
                }
            });
        }
    });

    return this;
};

$.dropdown = {
    close: closeActiveDropdown
};

export default Dropdown;
