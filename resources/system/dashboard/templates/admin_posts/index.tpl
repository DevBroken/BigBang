{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Moderación de Posts</h1>
</div>

<div class="admin-toolbar">
    <form method="GET" action="/admin/posts" class="admin-search">
        <input type="text" name="search" value="{$search|default:''}" placeholder="Buscar post..." class="form-control">
        <select name="status" class="form-select">
            <option value="">Todos</option>
            <option value="published"{if $status|default:'' == 'published'} selected{/if}>Publicados</option>
            <option value="draft"{if $status|default:'' == 'draft'} selected{/if}>Borradores</option>
            <option value="hidden"{if $status|default:'' == 'hidden'} selected{/if}>Ocultos</option>
        </select>
        <button type="submit" class="btn btn-primary">Buscar</button>
    </form>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Autor</th>
                <th>Estado</th>
                <th>Fijado</th>
                <th>Cerrado</th>
                <th>Fecha</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $posts}
                {foreach $posts as $p}
                <tr{if $p.status == 'hidden'} class="is-hidden"{/if} data-post-id="{$p.id}">
                    <td>{$p.id}</td>
                    <td>
                        <a href="/posts/{$p.slug}">{$p.title|truncate:50}</a>
                    </td>
                    <td>{$p.authorName|default:'Anónimo'}</td>
                    <td>
                        <select class="form-select form-select-sm status-select" data-post-id="{$p.id}" data-csrf="{$csrf}">
                            <option value="published"{if $p.status == 'published'} selected{/if}>Publicado</option>
                            <option value="draft"{if $p.status == 'draft'} selected{/if}>Borrador</option>
                            <option value="hidden"{if $p.status == 'hidden'} selected{/if}>Oculto</option>
                            <option value="deleted"{if $p.status == 'deleted'} selected{/if}>Eliminado</option>
                        </select>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-ghost btn-sticky" data-post-id="{$p.id}" data-csrf="{$csrf}" title="{if $p.isSticky}Desfijar{else}Fijar{/if}">
                            <i class="icon-pin{if !$p.isSticky}-off{/if}"></i>
                        </button>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-ghost btn-locked" data-post-id="{$p.id}" data-csrf="{$csrf}" title="{if $p.isLocked}Desbloquear{else}Bloquear{/if}">
                            <i class="icon-{if $p.isLocked}lock{else}unlock{/if}"></i>
                        </button>
                    </td>
                    <td>{$p.createdAt|date_format:'%d/%m/%Y'}</td>
                    <td class="admin-actions">
                        <a href="/posts/{$p.slug}" class="btn btn-sm btn-ghost" title="Ver" target="_blank">
                            <i class="icon-eye"></i>
                        </a>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="8" class="text-center text-secondary">No se encontraron posts.</td></tr>
            {/if}
        </tbody>
    </table>
</div>

{if $next_cursor}
<div class="admin-pagination">
    <a href="?cursor={$next_cursor}&status={$status|default:''}&search={$search|default:''}" class="btn btn-ghost">Cargar más</a>
</div>
{/if}

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.status-select').forEach(function(select) {
        select.addEventListener('change', function() {
            var postId = this.dataset.postId;
            var status = this.value;
            this.closest('tr').classList.toggle('is-hidden', status === 'hidden');
            var csrf = this.dataset.csrf;
            fetch('/admin/posts/status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + postId + '&status=' + status + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (!d.ok) showAdminMessage('Error al cambiar estado');
            });
        });
    });

    document.querySelectorAll('.btn-sticky').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var postId = this.dataset.postId;
            var csrf = this.dataset.csrf;
            fetch('/admin/posts/sticky', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + postId + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.ok) location.reload();
            });
        });
    });

    document.querySelectorAll('.btn-locked').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var postId = this.dataset.postId;
            var csrf = this.dataset.csrf;
            fetch('/admin/posts/locked', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + postId + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.ok) location.reload();
            });
        });
    });
});
</script>
{/block}
