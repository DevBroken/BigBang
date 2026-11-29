import { $ } from '/assets/js/dev.bundle.js';

export function init() {
    // Menú móvil: abrir/cerrar el panel lateral
    const toggle = document.querySelector('.navbar-toggle');
    const nav = document.querySelector('.navbar-nav');
    const backdrop = document.querySelector('.navbar-backdrop');

    if (toggle && nav && backdrop) {
        const setMenu = (open) => {
            nav.classList.toggle('active', open);
            backdrop.hidden = false;
            backdrop.classList.toggle('active', open);
            document.body.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
            const icon = toggle.querySelector('i');
            if (icon) icon.className = open ? 'icon-x' : 'icon-menu';
        };

        toggle.addEventListener('click', () => {
            setMenu(!nav.classList.contains('active'));
        });

        backdrop.addEventListener('click', () => setMenu(false));

        // Cerrar al navegar o con Escape
        nav.querySelectorAll('.navbar-link, .dropdown-link').forEach((link) => {
            link.addEventListener('click', () => setMenu(false));
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && nav.classList.contains('active')) setMenu(false);
        });

        // Al volver a escritorio, dejar todo cerrado
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768 && nav.classList.contains('active')) setMenu(false);
        });
    }

    // Close dropdowns on click outside
    $(document).click(function (e) {
        $('.navbar-dropdown.is-open').each(function () {
            if (!this.contains(e.target)) {
                $(this).removeClass('is-open');
            }
        });
    });

    // Toggle dropdown on click
    $('.navbar-dropdown > .navbar-icon-btn, .navbar-dropdown > .navbar-user').click(function (e) {
        e.preventDefault();
        e.stopPropagation();
        const dd = $(this).closest('.navbar-dropdown');
        const wasOpen = dd.hasClass('is-open');

        $('.navbar-dropdown.is-open').removeClass('is-open');

        if (!wasOpen) {
            dd.addClass('is-open');
        }
    });

    // Button click ripple
    $('.btn').click(function (e) {
        const ripple = document.createElement('span');
        ripple.className = 'btn-ripple';
        const rect = this.getBoundingClientRect();
        ripple.style.left = (e.clientX - rect.left) + 'px';
        ripple.style.top = (e.clientY - rect.top) + 'px';
        this.appendChild(ripple);
        $(ripple).on('animationend', function () {
            $(this).remove();
        });
    });
}

// Auto-init on load
if (document.readyState === 'loading') {
    $.ready(init);
} else {
    init();
}
