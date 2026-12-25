{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Panel de Administración</h1>
</div>

<div class="admin-stats">
    <div class="stat-card" data-variant="info">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-users"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.total_users|default:0}</span>
            <span class="stat-label">Usuarios</span>
        </div>
    </div>

    <div class="stat-card" data-variant="success">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-user-check"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.active_users|default:0}</span>
            <span class="stat-label">Activos</span>
        </div>
    </div>

    <div class="stat-card" data-variant="danger">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-user-x"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.banned_users|default:0}</span>
            <span class="stat-label">Baneados</span>
        </div>
    </div>

    <div class="stat-card" data-variant="info">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-file-text"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.total_posts|default:0}</span>
            <span class="stat-label">Posts</span>
        </div>
    </div>

    <div class="stat-card" data-variant="warning">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-folder"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.total_categories|default:0}</span>
            <span class="stat-label">Categorías</span>
        </div>
    </div>

    <div class="stat-card" data-variant="success">
        <div class="stat-card__top">
            <span class="stat-card__icon" aria-hidden="true"><i class="icon-image"></i></span>
        </div>
        <div class="stat-info">
            <span class="stat-value">{$stats.total_photos|default:0}</span>
            <span class="stat-label">Fotos</span>
        </div>
    </div>
</div>

<div class="admin-grid">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Últimos Usuarios</h3>
            <a href="/admin/users" class="btn btn-ghost btn-sm">Ver todos</a>
        </div>
        <div class="admin-card-body">
            {if $recentUsers}
                {foreach $recentUsers as $u}
                <div class="admin-list-item">
                    <div class="admin-list-info">
                        <a href="/perfil/{$u.username}">{$u.username}</a>
                        <span class="text-secondary">{$u.email}</span>
                    </div>
                    <span class="badge badge-{$u.role}">{$u.role}</span>
                </div>
                {/foreach}
            {else}
                <p class="admin-empty">No hay usuarios registrados.</p>
            {/if}
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Últimos Posts</h3>
            <a href="/admin/posts" class="btn btn-ghost btn-sm">Ver todos</a>
        </div>
        <div class="admin-card-body">
            {if $recentPosts}
                {foreach $recentPosts as $p}
                <div class="admin-list-item">
                    <div class="admin-list-info">
                        <a href="/posts/{$p->slug}">{$p->title}</a>
                        <span class="text-secondary">por {$p->authorName|default:'Anónimo'}</span>
                    </div>
                    <span class="badge badge-{$p->status}">{$p->status}</span>
                </div>
                {/foreach}
            {else}
                <p class="admin-empty">No hay posts publicados.</p>
            {/if}
        </div>
    </div>
</div>
{/block}
