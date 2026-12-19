import { $ } from '/assets/js/dev.bundle.js';

$.ready(function () {
    $('[data-widget="top-posts"]').change(function () {
        const period = $(this).val();
        const container = $('#top-posts-list');

        $.get(`/api/top/posts?period=${period}&limit=5`, function (data) {
            if (data.items.length === 0) {
                container.html('<div class="alert alert-sm alert-warning justify-center">No hay posts todavía</div>');
                return;
            }

            let html = `<ul class="widget-list">`;
            data.items.forEach(function (post, i) {
                html += `
                    <li class="widget-item">
                        <span class="widget-rank">${i + 1}</span>
                        <div>
                            <a href="/posts/${post.slug}" class="widget-link">${post.title}</a>
                            <span class="widget-meta"><i class="icon-star" aria-hidden="true"></i> ${post.points}</span>
                        </div>
                    </li>`;
            });
            html += `</ul>`;
            container.html(html);
        });
    });

    $('[data-widget="top-users"]').change(function () {
        const period = $(this).val();
        const container = $('#top-users-list');

        $.get(`/api/top/users?period=${period}&limit=5`, function (data) {
            if (data.items.length === 0) {
                container.html('<div class="alert alert-sm alert-warning justify-center">No hay usuarios todavía</div>');
                return;
            }

            let html = `<ul class="widget-list">`;
            data.items.forEach(function (user, i) {
                const avatarUrl = user.avatarUrl || '/assets/images/brand/Logo-64.webp';
                const avatarFallback = user.avatarFallback || '/assets/images/brand/Logo-64.png';
                html += `
                    <li class="widget-item">
                        <span class="widget-rank">${i + 1}</span>
                        <div class="widget-avatar">
                            <div class="avatar avatar-sm"><img src="${avatarUrl}" alt="" loading="lazy" onerror="this.onerror=null;this.src='${avatarFallback}'"></div>
                        </div>
                        <div>
                            <a href="/perfil/${user.username}" class="widget-link">${user.username}</a>
                            <span class="widget-meta">${user.points} pts</span>
                        </div>
                    </li>`;
            });
            html += `</ul>`;
            container.html(html);
        });
    });
});
